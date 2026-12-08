<?php

use App\Enums\RequestState;
use App\Models\ServiceRequest;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('a token is issued for valid credentials and refused for invalid ones', function () {
    $user = User::factory()->create(['email' => 'alex@example.com']);

    $this->postJson(route('api.tokens.store'), ['email' => 'alex@example.com', 'password' => 'password'])
        ->assertCreated()
        ->assertJsonStructure(['token', 'token_type']);

    $this->postJson(route('api.tokens.store'), ['email' => 'alex@example.com', 'password' => 'wrong'])
        ->assertUnauthorized();

    expect($user->tokens()->count())->toBe(1);
});

test('the issued token authenticates API requests', function () {
    User::factory()->create(['email' => 'alex@example.com']);
    $token = $this->postJson(route('api.tokens.store'), ['email' => 'alex@example.com', 'password' => 'password'])
        ->json('token');

    $this->withToken($token)->getJson(route('api.requests.index'))->assertOk();
});

test('unauthenticated API requests receive 401', function () {
    $this->getJson(route('api.requests.index'))->assertUnauthorized();
});

test('requesters only list their own requests', function () {
    $requester = User::factory()->create();
    $own = ServiceRequest::factory()->for($requester, 'requester')->create();
    ServiceRequest::factory()->create();

    Sanctum::actingAs($requester);

    $this->getJson(route('api.requests.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $own->id)
        ->assertJsonMissingPath('data.0.requester.email');
});

test('agents can filter the list by state', function () {
    ServiceRequest::factory()->create();
    $resolved = ServiceRequest::factory()->create(['state' => RequestState::Resolved]);

    Sanctum::actingAs(User::factory()->agent()->create());

    $this->getJson(route('api.requests.index', ['state' => 'resolved']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $resolved->id);
});

test('a requester can create a request and receives 201', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson(route('api.requests.store'), [
        'title' => 'Cannot print',
        'description' => 'The printer says offline.',
        'category' => 'hardware',
        'priority' => 'medium',
    ])
        ->assertCreated()
        ->assertJsonPath('data.state.value', 'new')
        ->assertJsonPath('data.number', 'REQ-000001')
        ->assertJsonCount(1, 'data.history');
});

test('invalid input returns 422 with field errors', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson(route('api.requests.store'), ['category' => 'printers'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'description', 'category', 'priority']);
});

test('agents cannot create requests', function () {
    Sanctum::actingAs(User::factory()->agent()->create());

    $this->postJson(route('api.requests.store'), [
        'title' => 'Test',
        'description' => 'Test',
        'category' => 'other',
        'priority' => 'low',
    ])->assertForbidden();
});

test('a requester cannot view another requester\'s request via the API', function () {
    $serviceRequest = ServiceRequest::factory()->create();

    Sanctum::actingAs(User::factory()->create());

    $this->getJson(route('api.requests.show', $serviceRequest))->assertForbidden();
});

test('a missing request returns 404', function () {
    Sanctum::actingAs(User::factory()->agent()->create());

    $this->getJson(route('api.requests.show', 999))->assertNotFound();
});

test('an agent can change the state via the API', function () {
    $agent = User::factory()->agent()->create();
    $serviceRequest = ServiceRequest::factory()->create();

    Sanctum::actingAs($agent);

    $this->postJson(route('api.requests.transition', $serviceRequest), ['state' => 'in_progress'])
        ->assertOk()
        ->assertJsonPath('data.state.value', 'in_progress')
        ->assertJsonPath('data.assigned_agent.id', $agent->id);
});

test('an invalid transition via the API returns 422 with a clear message', function () {
    $serviceRequest = ServiceRequest::factory()->create();

    Sanctum::actingAs(User::factory()->agent()->create());

    $this->postJson(route('api.requests.transition', $serviceRequest), ['state' => 'resolved', 'note' => 'Done'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.state.0', 'A request cannot move from New to Resolved.');

    expect($serviceRequest->fresh()->state)->toBe(RequestState::New);
});

test('a requester cannot perform agent transitions via the API', function () {
    $serviceRequest = ServiceRequest::factory()->create();

    Sanctum::actingAs($serviceRequest->requester);

    $this->postJson(route('api.requests.transition', $serviceRequest), ['state' => 'in_progress'])
        ->assertForbidden();
});

test('an agent can assign a request to themselves via the API', function () {
    $agent = User::factory()->agent()->create();
    $serviceRequest = ServiceRequest::factory()->create();

    Sanctum::actingAs($agent);

    $this->postJson(route('api.requests.assign', $serviceRequest))
        ->assertOk()
        ->assertJsonPath('data.assigned_agent.id', $agent->id);
});
