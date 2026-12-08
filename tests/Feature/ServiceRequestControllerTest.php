<?php

use App\Enums\RequestState;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\ServiceRequestLifecycle;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $this->get(route('requests.index'))->assertRedirect(route('login'));
});

test('requesters only see their own requests in the list', function () {
    $requester = User::factory()->create();
    $own = ServiceRequest::factory()->for($requester, 'requester')->create();
    ServiceRequest::factory()->create();

    $this->actingAs($requester)
        ->get(route('requests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('service-requests/index')
            ->has('serviceRequests.data', 1)
            ->where('serviceRequests.data.0.id', $own->id));
});

test('agents see all requests and can filter by state', function () {
    $agent = User::factory()->agent()->create();
    ServiceRequest::factory()->create();
    $onHold = ServiceRequest::factory()->create(['state' => RequestState::OnHold]);

    $this->actingAs($agent)
        ->get(route('requests.index'))
        ->assertInertia(fn (Assert $page) => $page->has('serviceRequests.data', 2));

    $this->actingAs($agent)
        ->get(route('requests.index', ['state' => 'on_hold']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('serviceRequests.data', 1)
            ->where('serviceRequests.data.0.id', $onHold->id));
});

test('a requester can submit a request', function () {
    $requester = User::factory()->create();

    $response = $this->actingAs($requester)->post(route('requests.store'), [
        'title' => 'Need access to the shared drive',
        'description' => 'I need read access to the Finance shared drive.',
        'category' => 'account_access',
        'priority' => 'low',
    ]);

    $serviceRequest = ServiceRequest::sole();

    $response->assertRedirect(route('requests.show', $serviceRequest));
    expect($serviceRequest->requester_id)->toBe($requester->id)
        ->and($serviceRequest->state)->toBe(RequestState::New)
        ->and($serviceRequest->histories()->count())->toBe(1);
});

test('submitting a request validates input on the server', function () {
    $this->actingAs(User::factory()->create())
        ->from(route('requests.create'))
        ->post(route('requests.store'), [
            'title' => str_repeat('a', 256),
            'description' => '',
            'category' => 'printers',
            'priority' => 'urgent',
        ])
        ->assertRedirect(route('requests.create'))
        ->assertSessionHasErrors(['title', 'description', 'category', 'priority']);

    expect(ServiceRequest::count())->toBe(0);
});

test('agents cannot submit requests', function () {
    $this->actingAs(User::factory()->agent()->create())
        ->post(route('requests.store'), [
            'title' => 'Test',
            'description' => 'Test',
            'category' => 'other',
            'priority' => 'low',
        ])
        ->assertForbidden();
});

test('a requester cannot view another requester\'s request', function () {
    $serviceRequest = ServiceRequest::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('requests.show', $serviceRequest))
        ->assertForbidden();
});

test('an agent can view any request with its history', function () {
    $requester = User::factory()->create();
    $serviceRequest = app(ServiceRequestLifecycle::class)->create($requester, [
        'title' => 'Printer offline',
        'description' => 'The printer in room 210 is offline.',
        'category' => 'hardware',
        'priority' => 'high',
    ]);

    $this->actingAs(User::factory()->agent()->create())
        ->get(route('requests.show', $serviceRequest))
        ->assertInertia(fn (Assert $page) => $page
            ->component('service-requests/show')
            ->where('serviceRequest.data.number', $serviceRequest->number)
            ->where('serviceRequest.data.requester.name', $requester->name)
            ->missing('serviceRequest.data.requester.email')
            ->has('serviceRequest.data.history', 1));
});
