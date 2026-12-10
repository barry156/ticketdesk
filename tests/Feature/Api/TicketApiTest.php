<?php

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

beforeEach(fn () => Notification::fake());

test('the API requires a token', function () {
    $this->getJson('/api/tickets')->assertUnauthorized();
});

test('tokens need the matching ability', function () {
    Sanctum::actingAs(User::factory()->create(), ['tickets:read']);

    $this->getJson('/api/tickets')->assertOk();
    $this->postJson('/api/tickets', [])->assertForbidden();
});

test('customers list only their own tickets via the API', function () {
    $customer = User::factory()->create();
    $own = Ticket::factory()->for($customer, 'requester')->create();
    Ticket::factory()->create();
    Sanctum::actingAs($customer, ['tickets:read']);

    $this->getJson('/api/tickets')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.number', $own->number());
});

test('a ticket can be created, updated and answered via the API', function () {
    $agent = User::factory()->agent()->create();
    Sanctum::actingAs($agent, ['tickets:read', 'tickets:write']);

    $id = $this->postJson('/api/tickets', [
        'subject' => 'Monitoring meldet Ausfall',
        'description' => 'Der Healthcheck des Shops schlägt seit 5 Minuten fehl.',
        'priority' => 'urgent',
        'category_id' => Category::factory()->create()->id,
    ])->assertCreated()
        ->assertJsonPath('data.priority.value', 'urgent')
        ->json('data.id');

    $this->patchJson("/api/tickets/{$id}", ['status' => 'in_progress', 'assignee_id' => $agent->id])
        ->assertOk()
        ->assertJsonPath('data.status.value', 'in_progress')
        ->assertJsonPath('data.assignee.id', $agent->id);

    $this->postJson("/api/tickets/{$id}/replies", ['body' => 'Server neu gestartet.'])
        ->assertCreated()
        ->assertJsonPath('data.body', 'Server neu gestartet.');

    $this->getJson("/api/tickets/{$id}/messages")->assertOk()->assertJsonCount(1, 'data');
});

test('the API enforces the same authorization as the web app', function () {
    $customer = User::factory()->create();
    $foreign = Ticket::factory()->create();
    $own = Ticket::factory()->for($customer, 'requester')->create();
    Sanctum::actingAs($customer, ['tickets:read', 'tickets:write']);

    $this->getJson("/api/tickets/{$foreign->id}")->assertForbidden();
    $this->patchJson("/api/tickets/{$own->id}", ['status' => 'closed'])->assertForbidden();
    $this->postJson("/api/tickets/{$own->id}/replies", ['body' => 'Notiz', 'internal' => true])->assertForbidden();
});

test('validation errors are returned as JSON', function () {
    Sanctum::actingAs(User::factory()->create(), ['tickets:write']);

    $this->postJson('/api/tickets', ['subject' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['subject', 'description', 'category_id']);
});

test('users can create and revoke API tokens in the settings', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('api-tokens.store'), [
        'name' => 'CI-Skript',
        'abilities' => ['tickets:read'],
    ])->assertSessionHas('plainTextToken');

    $token = $user->tokens()->sole();
    expect($token->abilities)->toBe(['tickets:read']);

    $this->actingAs($user)->delete(route('api-tokens.destroy', $token->id));
    expect($user->tokens()->count())->toBe(0);
});

test('a user cannot revoke the token of someone else', function () {
    $owner = User::factory()->create();
    $token = $owner->createToken('x', ['tickets:read'])->accessToken;

    $this->actingAs(User::factory()->create())->delete(route('api-tokens.destroy', $token->id));

    expect($owner->tokens()->count())->toBe(1);
});
