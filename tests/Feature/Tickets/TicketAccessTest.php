<?php

use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('customers only see their own tickets in the list', function () {
    $customer = User::factory()->create();
    $own = Ticket::factory()->for($customer, 'requester')->create();
    Ticket::factory()->create();

    $this->actingAs($customer)->get(route('tickets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('tickets/Index')
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $own->id));
});

test('staff see all tickets', function () {
    Ticket::factory()->count(3)->create();

    $this->actingAs(User::factory()->agent()->create())->get(route('tickets.index'))
        ->assertInertia(fn (Assert $page) => $page->has('tickets.data', 3));
});

test('customers cannot open tickets of other customers', function () {
    $ticket = Ticket::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('tickets.show', $ticket))
        ->assertForbidden();
});

test('internal notes and the audit trail are hidden from customers', function () {
    $customer = User::factory()->create();
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->for($customer, 'requester')->create();
    TicketMessage::factory()->for($ticket)->for($agent, 'author')->create(['body' => 'Öffentliche Antwort']);
    TicketMessage::factory()->for($ticket)->for($agent, 'author')->internal()->create(['body' => 'Geheime Notiz']);

    $this->actingAs($customer)->get(route('tickets.show', $ticket))
        ->assertInertia(fn (Assert $page) => $page
            ->component('tickets/Show')
            ->has('messages.data', 1)
            ->where('messages.data.0.body', 'Öffentliche Antwort')
            ->where('events', [])
            ->where('can.update', false)
            ->where('options', null));

    $this->actingAs($agent)->get(route('tickets.show', $ticket))
        ->assertInertia(fn (Assert $page) => $page
            ->has('messages.data', 2)
            ->has('events.data')
            ->where('can.update', true)
            ->where('can.addInternalNote', true));
});

test('customers cannot change status, priority or assignee', function () {
    $customer = User::factory()->create();
    $ticket = Ticket::factory()->for($customer, 'requester')->create();

    $this->actingAs($customer)
        ->patch(route('tickets.update', $ticket), ['status' => 'closed'])
        ->assertForbidden();

    expect($ticket->fresh()->status->value)->toBe('open');
});
