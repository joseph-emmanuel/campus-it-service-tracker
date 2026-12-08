<?php

use App\Models\ServiceRequest;
use App\Models\User;

test('a requester can view their own request', function () {
    $request = ServiceRequest::factory()->create();

    expect($request->requester->can('view', $request))->toBeTrue();
});

test('a requester cannot view another requester\'s request', function () {
    $request = ServiceRequest::factory()->create();
    $otherRequester = User::factory()->create();

    expect($otherRequester->can('view', $request))->toBeFalse();
});

test('an agent can view any request', function () {
    $request = ServiceRequest::factory()->create();
    $agent = User::factory()->agent()->create();

    expect($agent->can('view', $request))->toBeTrue();
});

test('only requesters can create requests', function () {
    expect(User::factory()->create()->can('create', ServiceRequest::class))->toBeTrue()
        ->and(User::factory()->agent()->create()->can('create', ServiceRequest::class))->toBeFalse();
});
