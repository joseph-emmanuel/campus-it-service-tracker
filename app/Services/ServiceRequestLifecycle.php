<?php

namespace App\Services;

use App\Enums\RequestState;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The single place where service requests are created and change state.
 * Used by both the web and API controllers so the rules cannot diverge.
 */
class ServiceRequestLifecycle
{
    /**
     * Submit a new request and record its first history entry.
     *
     * @param  array{title: string, description: string, category: string, priority: string}  $data
     */
    public function create(User $requester, array $data): ServiceRequest
    {
        return DB::transaction(function () use ($requester, $data): ServiceRequest {
            $serviceRequest = $requester->serviceRequests()->create($data);

            $serviceRequest->histories()->create([
                'changed_by_id' => $requester->id,
                'previous_state' => null,
                'new_state' => RequestState::New,
            ]);

            return $serviceRequest;
        });
    }
}
