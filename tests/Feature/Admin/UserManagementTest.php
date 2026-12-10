<?php

use App\Enums\Role;
use App\Models\User;

test('only admins can open the user management', function () {
    $this->actingAs(User::factory()->agent()->create())->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.index'))->assertOk();
});

test('admins can change roles', function () {
    $user = User::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.users.update', $user), ['role' => 'agent'])
        ->assertRedirect();

    expect($user->fresh()->role)->toBe(Role::Agent);
});

test('admins cannot remove their own admin role', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->patch(route('admin.users.update', $admin), ['role' => 'customer']);

    expect($admin->fresh()->role)->toBe(Role::Admin);
});

test('the role cannot be set through registration or the profile', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('profile.update'), [
        'name' => 'Neuer Name',
        'email' => $user->email,
        'role' => 'admin',
    ]);

    expect($user->fresh()->role)->toBe(Role::Customer);
});
