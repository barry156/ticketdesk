<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function listIds(User $user, array $query): array
{
    $ids = [];
    test()->actingAs($user)->get(route('tickets.index', $query))
        ->assertInertia(function (Assert $page) use (&$ids) {
            $ids = collect($page->toArray()['props']['tickets']['data'])->pluck('id')->sort()->values()->all();
        });

    return $ids;
}

beforeEach(function () {
    $this->agent = User::factory()->agent()->create();
});

test('by default only active tickets are listed, most urgent first', function () {
    $normal = Ticket::factory()->create();
    $urgent = Ticket::factory()->priority(TicketPriority::Urgent)->create();
    Ticket::factory()->status(TicketStatus::Closed)->create();

    $this->actingAs($this->agent)->get(route('tickets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 2)
            ->where('tickets.data.0.id', $urgent->id)
            ->where('tickets.data.1.id', $normal->id));
});

test('it filters by status, priority, category and overdue', function () {
    $category = Category::factory()->create();
    $closed = Ticket::factory()->status(TicketStatus::Closed)->create();
    $high = Ticket::factory()->priority(TicketPriority::High)->create(['category_id' => $category->id]);
    $overdue = Ticket::factory()->overdue()->create();

    expect(listIds($this->agent, ['status' => 'closed']))->toBe([$closed->id])
        ->and(listIds($this->agent, ['priority' => 'high']))->toBe([$high->id])
        ->and(listIds($this->agent, ['category' => $category->id]))->toBe([$high->id])
        ->and(listIds($this->agent, ['status' => 'overdue']))->toBe([$overdue->id]);
});

test('it filters by assignee', function () {
    $mine = Ticket::factory()->create(['assignee_id' => $this->agent->id]);
    $unassigned = Ticket::factory()->create();

    expect(listIds($this->agent, ['assignee' => 'me']))->toBe([$mine->id])
        ->and(listIds($this->agent, ['assignee' => 'none']))->toBe([$unassigned->id]);
});

test('it searches by subject and by ticket number', function () {
    $vpn = Ticket::factory()->create(['subject' => 'VPN bricht ab']);
    $printer = Ticket::factory()->create(['subject' => 'Drucker defekt']);

    expect(listIds($this->agent, ['search' => 'vpn']))->toBe([$vpn->id])
        ->and(listIds($this->agent, ['search' => $printer->number()]))->toBe([$printer->id]);
});

test('LIKE wildcards in the search term are matched literally', function () {
    Ticket::factory()->create(['subject' => 'Etwas anderes']);
    $percent = Ticket::factory()->create(['subject' => '100% CPU-Last']);

    expect(listIds($this->agent, ['search' => '%']))->toBe([$percent->id]);
});

test('the list is paginated', function () {
    Ticket::factory()->count(20)->create();

    $this->actingAs($this->agent)->get(route('tickets.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 5)
            ->where('tickets.meta.total', 20));
});
