<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('customers see their own recent tickets', function () {
    $customer = User::factory()->create();
    Ticket::factory()->count(2)->for($customer, 'requester')->create();
    Ticket::factory()->for($customer, 'requester')->status(TicketStatus::Closed)->create();
    Ticket::factory()->create(); // someone else's

    $this->actingAs($customer)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('role', 'customer')
            ->where('openCount', 2)
            ->has('myTickets.data', 3));
});

test('staff see support statistics', function () {
    $agent = User::factory()->agent()->create();
    Ticket::factory()->create();
    Ticket::factory()->overdue()->create(['assignee_id' => $agent->id]);
    Ticket::factory()->status(TicketStatus::Resolved)->create();

    $this->actingAs($agent)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('role', 'staff')
            ->where('stats.active', 2)
            ->where('stats.unassigned', 1)
            ->where('stats.overdue', 1)
            ->where('stats.mine', 1)
            ->where('stats.resolved_week', 1)
            ->has('attention.data', 2));
});
