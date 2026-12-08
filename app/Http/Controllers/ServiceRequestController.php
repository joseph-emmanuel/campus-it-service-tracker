<?php

namespace App\Http\Controllers;

use App\Enums\RequestCategory;
use App\Enums\RequestPriority;
use App\Enums\RequestState;
use App\Http\Requests\StoreServiceRequestRequest;
use App\Http\Resources\ServiceRequestResource;
use App\Models\ServiceRequest;
use App\Services\ServiceRequestLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ServiceRequestController extends Controller
{
    /**
     * List the requests the user may see, optionally filtered by state.
     */
    public function index(Request $request): Response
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

        return Inertia::render('service-requests/index', [
            'serviceRequests' => ServiceRequestResource::collection($serviceRequests),
            'filters' => ['state' => $filters['state'] ?? null],
            'states' => $this->options(RequestState::cases()),
            'canCreate' => $request->user()->can('create', ServiceRequest::class),
        ]);
    }

    /**
     * Show the form for submitting a new request.
     */
    public function create(): Response
    {
        Gate::authorize('create', ServiceRequest::class);

        return Inertia::render('service-requests/create', [
            'categories' => $this->options(RequestCategory::cases()),
            'priorities' => $this->options(RequestPriority::cases()),
        ]);
    }

    /**
     * Submit a new request. Validation and authorization happen in the form request.
     */
    public function store(StoreServiceRequestRequest $request, ServiceRequestLifecycle $lifecycle): RedirectResponse
    {
        $serviceRequest = $lifecycle->create($request->user(), $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Request {$serviceRequest->number} submitted."]);

        return to_route('requests.show', $serviceRequest);
    }

    /**
     * Show one request with its history.
     */
    public function show(ServiceRequest $serviceRequest): Response
    {
        Gate::authorize('view', $serviceRequest);

        $serviceRequest->load(['requester', 'assignedAgent', 'histories.changedBy']);

        return Inertia::render('service-requests/show', [
            'serviceRequest' => ServiceRequestResource::make($serviceRequest),
        ]);
    }

    /**
     * Turn enum cases into value/label pairs for select inputs and filters.
     *
     * @param  list<RequestState>|list<RequestCategory>|list<RequestPriority>  $cases
     * @return list<array{value: string, label: string}>
     */
    private function options(array $cases): array
    {
        return array_map(fn (RequestState|RequestCategory|RequestPriority $case): array => ['value' => $case->value, 'label' => $case->label()], $cases);
    }
}
