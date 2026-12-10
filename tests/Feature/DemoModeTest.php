<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(fn () => config(['app.demo' => true]));

function demoUser(Role $role = Role::Customer): User
{
    return User::factory()->create(['email' => 'kunde@ticketdesk.test', 'role' => $role]);
}

test('demo accounts cannot change their password', function () {
    $user = demoUser();

    $this->actingAs($user)->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'neues-passwort-123',
        'password_confirmation' => 'neues-passwort-123',
    ])->assertRedirect();

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('demo accounts cannot change their e-mail or delete themselves', function () {
    $user = demoUser();

    $this->actingAs($user)->patch(route('profile.update'), ['name' => 'X', 'email' => 'neu@example.com']);
    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password']);

    expect($user->fresh())->not->toBeNull()
        ->and($user->fresh()->email)->toBe('kunde@ticketdesk.test');
});

test('demo accounts cannot enable two-factor authentication', function () {
    $user = demoUser();

    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('two-factor.enable'));

    expect($user->fresh()->two_factor_secret)->toBeNull();
});

test('the roles of demo accounts cannot be changed', function () {
    $agent = User::factory()->create(['email' => 'agent@ticketdesk.test', 'role' => Role::Agent]);

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.users.update', $agent), ['role' => 'customer']);

    expect($agent->fresh()->role)->toBe(Role::Agent);
});

test('demo accounts can still work with tickets', function () {
    $user = demoUser();

    $this->actingAs($user)->get(route('tickets.index'))->assertOk();
});

test('other accounts are not restricted', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Neuer Name', 'email' => $user->email]);

    expect($user->fresh()->name)->toBe('Neuer Name');
});

test('outside demo mode the demo e-mail domain is not special', function () {
    config(['app.demo' => false]);
    $user = demoUser();

    $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Neuer Name', 'email' => $user->email]);

    expect($user->fresh()->name)->toBe('Neuer Name');
});

test('new registrations are verified automatically in the demo', function () {
    $this->post(route('register.store'), [
        'name' => 'Test Person',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    expect(User::where('email', 'test@example.com')->sole()->hasVerifiedEmail())->toBeTrue();
});
