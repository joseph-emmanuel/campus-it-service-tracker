<?php

namespace App\Policies;

use App\Models\ServiceRequest;
use App\Models\User;

/**
 * Who may access service requests. Lifecycle transition rules live in
 * the lifecycle service; this policy only decides access.
 */
class ServiceRequestPolicy
{
    /**
     * Agents can view every request; requesters only their own.
     */
    public function view(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->isAgent() || $serviceRequest->requester_id === $user->id;
    }

    /**
     * Only requesters submit requests.
     */
    public function create(User $user): bool
    {
        return $user->isRequester();
    }
}
