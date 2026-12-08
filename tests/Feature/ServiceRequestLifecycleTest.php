<?php

use App\Enums\RequestState;
use App\Models\User;
use App\Services\ServiceRequestLifecycle;

test('creating a request saves it as new and records the first history entry', function () {
    $requester = User::factory()->create();

    $serviceRequest = app(ServiceRequestLifecycle::class)->create($requester, [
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
