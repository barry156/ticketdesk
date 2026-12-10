<?php

use App\Enums\TicketEventType;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketCreated;
use App\Notifications\TicketReplied;
use App\Notifications\TicketStatusChanged;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => Notification::fake());

test('a customer can create a ticket and the SLA deadline follows the priority', function () {
    $this->freezeSecond();
    $customer = User::factory()->create();
    $category = Category::factory()->create();

    $response = $this->actingAs($customer)->post(route('tickets.store'), [
        'subject' => 'Drucker druckt nicht',
        'description' => 'Seit heute Morgen kommen nur leere Seiten heraus.',
        'priority' => 'high',
        'category_id' => $category->id,
    ]);

    $ticket = Ticket::sole();
    $response->assertRedirect(route('tickets.show', $ticket));

    expect($ticket->requester->is($customer))->toBeTrue()
        ->and($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->due_at->equalTo(now()->addHours(8)))->toBeTrue()
        ->and($ticket->events()->first()->type)->toBe(TicketEventType::Created);

    Notification::assertSentTo($customer, TicketCreated::class);
});

test('customers cannot set the status or requester when creating a ticket', function () {
    $customer = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($customer)->post(route('tickets.store'), [
        'subject' => 'Bitte Zugang einrichten',
        'description' => 'Ich brauche Zugriff auf den Projektordner.',
        'priority' => 'normal',
        'category_id' => Category::factory()->create()->id,
        'status' => 'closed',
        'requester_id' => $other->id,
    ]);

    $ticket = Ticket::sole();
    expect($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->requester_id)->toBe($customer->id);
});

test('ticket creation is validated', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('tickets.store'), ['subject' => 'x', 'priority' => 'egal'])
        ->assertSessionHasErrors(['subject', 'description', 'priority', 'category_id']);
});

test('staff changes are recorded in the audit trail and notify the right people', function () {
    $admin = User::factory()->admin()->create();
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->create();

    $this->actingAs($admin)->patch(route('tickets.update', $ticket), [
        'status' => 'in_progress',
        'priority' => 'urgent',
        'assignee_id' => (string) $agent->id,
    ])->assertRedirect();

    $ticket->refresh();
    expect($ticket->status)->toBe(TicketStatus::InProgress)
        ->and($ticket->priority)->toBe(TicketPriority::Urgent)
        ->and($ticket->assignee_id)->toBe($agent->id)
        ->and($ticket->events()->pluck('type')->all())->toEqual([
            TicketEventType::StatusChanged,
            TicketEventType::PriorityChanged,
            TicketEventType::Assigned,
        ]);

    Notification::assertSentTo($ticket->requester, TicketStatusChanged::class);
    Notification::assertSentTo($agent, TicketAssigned::class);
});

test('changing the priority recalculates the deadline from the creation time', function () {
    $ticket = Ticket::factory()->create(['created_at' => now()->subHours(2)]);

    $this->actingAs(User::factory()->agent()->create())
        ->patch(route('tickets.update', $ticket), ['priority' => 'urgent']);

    expect($ticket->fresh()->due_at->equalTo($ticket->created_at->addHours(4)))->toBeTrue();
});

test('only staff can be assigned', function () {
    $ticket = Ticket::factory()->create();

    $this->actingAs(User::factory()->agent()->create())
        ->patch(route('tickets.update', $ticket), ['assignee_id' => User::factory()->create()->id])
        ->assertSessionHasErrors('assignee_id');
});

test('resolving sets resolved_at and reopening clears it', function () {
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->create();

    $this->actingAs($agent)->patch(route('tickets.update', $ticket), ['status' => 'resolved']);
    expect($ticket->fresh()->resolved_at)->not->toBeNull();

    $this->actingAs($agent)->patch(route('tickets.update', $ticket), ['status' => 'open']);
    expect($ticket->fresh()->resolved_at)->toBeNull();
});

test('the first public staff reply sets the first response time and notifies the customer', function () {
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->create(['assignee_id' => $agent->id]);

    $this->actingAs($agent)->post(route('tickets.replies.store', $ticket), [
        'body' => 'Wir kümmern uns darum.',
        'status' => 'waiting',
    ])->assertRedirect();

    $ticket->refresh();
    expect($ticket->first_responded_at)->not->toBeNull()
        ->and($ticket->status)->toBe(TicketStatus::Waiting);
    Notification::assertSentTo($ticket->requester, TicketReplied::class);
});

test('internal notes do not count as a response and notify nobody', function () {
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->create(['assignee_id' => $agent->id]);

    $this->actingAs($agent)->post(route('tickets.replies.store', $ticket), [
        'body' => 'Rückfrage beim Dienstleister läuft.',
        'internal' => '1',
    ]);

    expect($ticket->fresh()->first_responded_at)->toBeNull()
        ->and($ticket->messages()->sole()->internal)->toBeTrue();
    Notification::assertNothingSent();
});

test('customers cannot write internal notes', function () {
    $customer = User::factory()->create();
    $ticket = Ticket::factory()->for($customer, 'requester')->create();

    $this->actingAs($customer)
        ->post(route('tickets.replies.store', $ticket), ['body' => 'Hallo?', 'internal' => '1'])
        ->assertForbidden();

    expect($ticket->messages()->count())->toBe(0);
});

test('a customer reply reopens a waiting ticket and notifies the assignee', function () {
    $agent = User::factory()->agent()->create();
    $customer = User::factory()->create();
    $ticket = Ticket::factory()->for($customer, 'requester')->status(TicketStatus::Waiting)->create(['assignee_id' => $agent->id]);

    $this->actingAs($customer)->post(route('tickets.replies.store', $ticket), [
        'body' => 'Hier die gewünschten Infos.',
        'status' => 'closed', // ignored for customers
    ]);

    expect($ticket->fresh()->status)->toBe(TicketStatus::Open);
    Notification::assertSentTo($agent, TicketReplied::class);
});

test('customers cannot reply to closed tickets', function () {
    $customer = User::factory()->create();
    $ticket = Ticket::factory()->for($customer, 'requester')->status(TicketStatus::Closed)->create();

    $this->actingAs($customer)
        ->post(route('tickets.replies.store', $ticket), ['body' => 'Noch eine Frage'])
        ->assertForbidden();
});
