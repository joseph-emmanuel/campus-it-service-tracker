<?php

use App\Enums\RequestState;
use App\Models\User;

test('history entries cannot be updated or deleted', function () {
    $user = User::factory()->create();
    $request = $user->serviceRequests()->create([
        'title' => 'Laptop will not connect to Wi-Fi',
        'description' => 'It worked yesterday.',
        'category' => 'network',
        'priority' => 'medium',
    ]);
    $history = $request->histories()->create([
        'changed_by_id' => $user->id,
        'previous_state' => null,
        'new_state' => RequestState::New,
    ]);

    expect(fn () => $history->update(['note' => 'tampered']))->toThrow(LogicException::class)
        ->and(fn () => $history->delete())->toThrow(LogicException::class)
        ->and($history->fresh()->note)->toBeNull();
});
