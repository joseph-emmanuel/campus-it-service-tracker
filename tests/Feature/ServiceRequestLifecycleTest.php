<?php

use App\Enums\RequestState;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\ServiceRequestLifecycle;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->lifecycle = app(ServiceRequestLifecycle::class);
    $this->agent = User::factory()->agent()->create();
});

test('creating a request saves it as new and records the first history entry', function () {
    $requester = User::factory()->create();

    $serviceRequest = $this->lifecycle->create($requester, [
        'title' => 'Laptop will not connect to Wi-Fi',
        'description' => 'It worked yesterday.',
        'category' => 'network',
        'priority' => 'medium',
    ]);

    expect($serviceRequest->state)->toBe(RequestState::New)
        ->and($serviceRequest->requester_id)->toBe($requester->id)
        ->and($serviceRequest->assigned_agent_id)->toBeNull()
        ->and($serviceRequest->histories)->toHaveCount(1);

    $history = $serviceRequest->histories->first();

    expect($history->changed_by_id)->toBe($requester->id)
        ->and($history->previous_state)->toBeNull()
        ->and($history->new_state)->toBe(RequestState::New);
});

test('a valid transition succeeds, assigns the agent and records history', function () {
    $serviceRequest = ServiceRequest::factory()->create();

    $this->lifecycle->transition($serviceRequest, $this->agent, RequestState::InProgress);

    expect($serviceRequest->state)->toBe(RequestState::InProgress)
        ->and($serviceRequest->assigned_agent_id)->toBe($this->agent->id);

    $history = $serviceRequest->histories()->sole();

    expect($history->changed_by_id)->toBe($this->agent->id)
        ->and($history->previous_state)->toBe(RequestState::New)
        ->and($history->new_state)->toBe(RequestState::InProgress);
});

test('starting a request keeps an existing assignment', function () {
    $otherAgent = User::factory()->agent()->create();
    $serviceRequest = ServiceRequest::factory()->create(['assigned_agent_id' => $otherAgent->id]);

    $this->lifecycle->transition($serviceRequest, $this->agent, RequestState::InProgress);

    expect($serviceRequest->assigned_agent_id)->toBe($otherAgent->id);
});

test('an invalid transition is rejected and nothing is recorded', function () {
    $serviceRequest = ServiceRequest::factory()->create();

    expect(fn () => $this->lifecycle->transition($serviceRequest, $this->agent, RequestState::Resolved, 'Fixed'))
        ->toThrow(ValidationException::class, 'A request cannot move from New to Resolved.');

    expect($serviceRequest->fresh()->state)->toBe(RequestState::New)
        ->and($serviceRequest->histories()->count())->toBe(0);
});

test('a closed request cannot be changed', function () {
    $serviceRequest = ServiceRequest::factory()->create(['state' => RequestState::Closed]);

    expect(fn () => $this->lifecycle->transition($serviceRequest, $serviceRequest->requester, RequestState::InProgress, 'Still broken'))
        ->toThrow(ValidationException::class, 'Closed requests are final and cannot be changed.');
});

test('putting a request on hold requires a reason', function () {
    $serviceRequest = ServiceRequest::factory()->create(['state' => RequestState::InProgress]);

    expect(fn () => $this->lifecycle->transition($serviceRequest, $this->agent, RequestState::OnHold, '   '))
        ->toThrow(ValidationException::class, 'A hold reason is required.');

    $this->lifecycle->transition($serviceRequest, $this->agent, RequestState::OnHold, 'Waiting for a replacement part');

    expect($serviceRequest->state)->toBe(RequestState::OnHold)
        ->and($serviceRequest->histories()->sole()->note)->toBe('Waiting for a replacement part');
});

test('resolving a request requires resolution notes', function () {
    $serviceRequest = ServiceRequest::factory()->create(['state' => RequestState::InProgress]);

    expect(fn () => $this->lifecycle->transition($serviceRequest, $this->agent, RequestState::Resolved))
        ->toThrow(ValidationException::class, 'Resolution notes are required.');
});

test('a requester cannot perform agent transitions on their own request', function () {
    $serviceRequest = ServiceRequest::factory()->create();

    expect(fn () => $this->lifecycle->transition($serviceRequest, $serviceRequest->requester, RequestState::InProgress))
        ->toThrow(AuthorizationException::class);
});

test('the owning requester can reopen a resolved request with a reason', function () {
    $serviceRequest = ServiceRequest::factory()->create(['state' => RequestState::Resolved]);

    expect(fn () => $this->lifecycle->transition($serviceRequest, $serviceRequest->requester, RequestState::InProgress))
        ->toThrow(ValidationException::class, 'A reason for reopening is required.');

    $this->lifecycle->transition($serviceRequest, $serviceRequest->requester, RequestState::InProgress, 'Wi-Fi dropped again');

    expect($serviceRequest->state)->toBe(RequestState::InProgress);
});

test('an agent cannot reopen a resolved request', function () {
    $serviceRequest = ServiceRequest::factory()->create(['state' => RequestState::Resolved]);

    expect(fn () => $this->lifecycle->transition($serviceRequest, $this->agent, RequestState::InProgress, 'Reopening'))
        ->toThrow(AuthorizationException::class);
});

test('a resolved request can be closed by its requester or an agent, but not another requester', function () {
    $byOwner = ServiceRequest::factory()->create(['state' => RequestState::Resolved]);
    $byAgent = ServiceRequest::factory()->create(['state' => RequestState::Resolved]);
    $byStranger = ServiceRequest::factory()->create(['state' => RequestState::Resolved]);

    $this->lifecycle->transition($byOwner, $byOwner->requester, RequestState::Closed);
    $this->lifecycle->transition($byAgent, $this->agent, RequestState::Closed);

    expect($byOwner->state)->toBe(RequestState::Closed)
        ->and($byAgent->state)->toBe(RequestState::Closed)
        ->and(fn () => $this->lifecycle->transition($byStranger, User::factory()->create(), RequestState::Closed))
        ->toThrow(AuthorizationException::class);
});

test('a transition based on a stale state is rejected', function () {
    $serviceRequest = ServiceRequest::factory()->create(['state' => RequestState::InProgress]);
    $staleCopy = ServiceRequest::find($serviceRequest->id);

    $this->lifecycle->transition($serviceRequest, $this->agent, RequestState::OnHold, 'Waiting on vendor');

    expect(fn () => $this->lifecycle->transition($staleCopy, $this->agent, RequestState::Resolved, 'Fixed'))
        ->toThrow(ValidationException::class, 'This request was changed by someone else.');

    expect($serviceRequest->fresh()->state)->toBe(RequestState::OnHold)
        ->and($serviceRequest->histories()->count())->toBe(1);
});

test('available transitions follow the role and ownership rules', function () {
    $serviceRequest = ServiceRequest::factory()->create(['state' => RequestState::Resolved]);

    expect(collect($this->lifecycle->availableTransitions($serviceRequest, $serviceRequest->requester))->pluck('value')->all())
        ->toBe(['closed', 'in_progress'])
        ->and(collect($this->lifecycle->availableTransitions($serviceRequest, $this->agent))->pluck('value')->all())
        ->toBe(['closed'])
        ->and($this->lifecycle->availableTransitions($serviceRequest, User::factory()->create()))
        ->toBe([]);
});

test('an agent can assign a request to themselves without changing its state', function () {
    $serviceRequest = ServiceRequest::factory()->create();

    $this->lifecycle->assign($serviceRequest, $this->agent);

    expect($serviceRequest->fresh()->assigned_agent_id)->toBe($this->agent->id)
        ->and($serviceRequest->fresh()->state)->toBe(RequestState::New)
        ->and(fn () => $this->lifecycle->assign($serviceRequest, $serviceRequest->requester))
        ->toThrow(AuthorizationException::class);
});
