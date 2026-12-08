<?php

namespace App\Http\Controllers\Api;

use App\Enums\RequestState;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreServiceRequestRequest;
use App\Http\Requests\TransitionServiceRequestRequest;
use App\Http\Resources\ServiceRequestResource;
use App\Models\ServiceRequest;
use App\Services\ServiceRequestLifecycle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * JSON endpoints. Uses the same form requests, policy, query scope,
 * lifecycle service and resource as the web controller.
 */
class ServiceRequestController extends Controller
{
    /**
     * GET /api/requests: the requests the user may see, optionally filtered by state.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'state' => ['nullable', Rule::enum(RequestState::class)],
        ]);

        $serviceRequests = ServiceRequest::query()
            ->visibleTo($request->user())
            ->when($filters['state'] ?? null, fn ($query, $state) => $query->where('state', $state))
            ->with(['requester', 'assignedAgent'])
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return ServiceRequestResource::collection($serviceRequests);
    }

    /**
     * POST /api/requests: submit a new request (201 Created).
     */
    public function store(StoreServiceRequestRequest $request, ServiceRequestLifecycle $lifecycle): ServiceRequestResource
    {
        $serviceRequest = $lifecycle->create($request->user(), $request->validated());

        return ServiceRequestResource::make($serviceRequest->load(['requester', 'assignedAgent', 'histories.changedBy']));
    }

    /**
     * GET /api/requests/{id}: one request with its history.
     */
    public function show(ServiceRequest $serviceRequest): ServiceRequestResource
    {
        Gate::authorize('view', $serviceRequest);

        return ServiceRequestResource::make($serviceRequest->load(['requester', 'assignedAgent', 'histories.changedBy']));
    }

    /**
     * POST /api/requests/{id}/transition: change the state.
     */
    public function transition(TransitionServiceRequestRequest $request, ServiceRequest $serviceRequest, ServiceRequestLifecycle $lifecycle): ServiceRequestResource
    {
        $lifecycle->transition(
            $serviceRequest,
            $request->user(),
            $request->enum('state', RequestState::class),
            $request->string('note')->value(),
        );

        return ServiceRequestResource::make($serviceRequest->load(['requester', 'assignedAgent', 'histories.changedBy']));
    }

    /**
     * POST /api/requests/{id}/assign: assign the request to the calling agent.
     */
    public function assign(Request $request, ServiceRequest $serviceRequest, ServiceRequestLifecycle $lifecycle): ServiceRequestResource
    {
        Gate::authorize('view', $serviceRequest);

        $lifecycle->assign($serviceRequest, $request->user());

        return ServiceRequestResource::make($serviceRequest->load(['requester', 'assignedAgent']));
    }
}
