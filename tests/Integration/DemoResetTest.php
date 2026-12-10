<?php

use App\Models\Ticket;
use App\Models\User;

beforeEach(fn () => config(['app.demo' => true]));

test('demo:reset restores the demo data', function () {
    Ticket::factory()->count(30)->create();

    $this->artisan('demo:reset')->assertSuccessful();

    expect(Ticket::count())->toBe(16)
        ->and(User::where('email', 'admin@ticketdesk.test')->exists())->toBeTrue();
});

test('demo:reset refuses to run outside demo mode', function () {
    config(['app.demo' => false]);

    $this->artisan('demo:reset')->assertFailed();
});
