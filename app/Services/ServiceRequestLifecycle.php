<?php

namespace App\Services;

use App\Enums\RequestState;
use App\Enums\UserRole;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The single place where service requests are created and change state.
 * Used by both the web and API controllers so the rules cannot diverge.
 */
class ServiceRequestLifecycle
{
    /**
     * Allowed transitions: from state => to state => who may do it, and the
     * error shown when a required note is missing (null if no note is required).
     *
     * @var array<string, array<string, array{roles: list<UserRole>, missingNoteError: string|null}>>
     */
    private const TRANSITIONS = [
        RequestState::New->value => [
            RequestState::InProgress->value => ['roles' => [UserRole::Agent], 'missingNoteError' => null],
        ],
        RequestState::InProgress->value => [
            RequestState::OnHold->value => ['roles' => [UserRole::Agent], 'missingNoteError' => 'A hold reason is required.'],
            RequestState::Resolved->value => ['roles' => [UserRole::Agent], 'missingNoteError' => 'Resolution notes are required.'],
        ],
        RequestState::OnHold->value => [
            RequestState::InProgress->value => ['roles' => [UserRole::Agent], 'missingNoteError' => null],
        ],
        RequestState::Resolved->value => [
            RequestState::Closed->value => ['roles' => [UserRole::Requester, UserRole::Agent], 'missingNoteError' => null],
            RequestState::InProgress->value => ['roles' => [UserRole::Requester], 'missingNoteError' => 'A reason for reopening is required.'],
        ],
        RequestState::Closed->value => [],
    ];

    /**
     * Submit a new request and record its first history entry.
     *
     * @param  array<string, mixed>  $data  attributes already validated by StoreServiceRequestRequest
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

    /**
     * Move a request to a new state, enforcing the lifecycle rules,
     * and record the change in its history.
     *
     * @throws ValidationException when the transition is not allowed, a required note is missing,
     *                             or the request was changed by someone else in the meantime
     * @throws AuthorizationException when this user may not make this transition
     */
    public function transition(ServiceRequest $serviceRequest, User $user, RequestState $to, ?string $note = null): ServiceRequest
    {
        $from = $serviceRequest->state;
        $rule = self::TRANSITIONS[$from->value][$to->value] ?? null;

        if ($rule === null) {
            throw ValidationException::withMessages([
                'state' => $from === RequestState::Closed
                    ? 'Closed requests are final and cannot be changed.'
                    : "A request cannot move from {$from->label()} to {$to->label()}.",
            ]);
        }

        if (! $this->canPerform($rule, $serviceRequest, $user)) {
            throw new AuthorizationException("You are not allowed to move this request from {$from->label()} to {$to->label()}.");
        }

        $note = trim((string) $note) ?: null;

        if ($rule['missingNoteError'] !== null && $note === null) {
            throw ValidationException::withMessages(['note' => $rule['missingNoteError']]);
        }

        $changes = ['state' => $to->value, 'updated_at' => now()];

        if ($from === RequestState::New && $serviceRequest->assigned_agent_id === null) {
            $changes['assigned_agent_id'] = $user->id;
        }

        DB::transaction(function () use ($serviceRequest, $user, $from, $to, $note, $changes): void {
            // Only update if the state is still what we read; otherwise someone else got there first.
            $updated = ServiceRequest::whereKey($serviceRequest->id)
                ->where('state', $from->value)
                ->update($changes);

            if ($updated === 0) {
                throw ValidationException::withMessages([
                    'state' => 'This request was changed by someone else. Please refresh and try again.',
                ]);
            }

            $serviceRequest->histories()->create([
                'changed_by_id' => $user->id,
                'previous_state' => $from,
                'new_state' => $to,
                'note' => $note,
            ]);
        });

        return $serviceRequest->refresh();
    }

    /**
     * The transitions this user may make from the request's current state,
     * so the UI only offers valid actions. The server still checks every action.
     *
     * @return list<array{value: string, label: string, requires_note: bool}>
     */
    public function availableTransitions(ServiceRequest $serviceRequest, User $user): array
    {
        $available = [];

        foreach (self::TRANSITIONS[$serviceRequest->state->value] as $to => $rule) {
            if ($this->canPerform($rule, $serviceRequest, $user)) {
                $available[] = [
                    'value' => $to,
                    'label' => RequestState::from($to)->label(),
                    'requires_note' => $rule['missingNoteError'] !== null,
                ];
            }
        }

        return $available;
    }

    /**
     * Assign an open request to the given agent. This does not change the
     * state, so no history entry is written.
     *
     * @throws AuthorizationException when the user is not an agent
     * @throws ValidationException when the request is closed
     */
    public function assign(ServiceRequest $serviceRequest, User $agent): ServiceRequest
    {
        if (! $agent->isAgent()) {
            throw new AuthorizationException('Only agents can be assigned to requests.');
        }

        if ($serviceRequest->state === RequestState::Closed) {
            throw ValidationException::withMessages(['state' => 'Closed requests are final and cannot be changed.']);
        }

        $serviceRequest->assigned_agent_id = $agent->id;
        $serviceRequest->save();

        return $serviceRequest;
    }

    /**
     * Whether this user's role is allowed by the rule. Requesters may only act on their own requests.
     *
     * @param  array{roles: list<UserRole>, missingNoteError: string|null}  $rule
     */
    private function canPerform(array $rule, ServiceRequest $serviceRequest, User $user): bool
    {
        if (! in_array($user->role, $rule['roles'], true)) {
            return false;
        }

        return $user->isAgent() || $serviceRequest->requester_id === $user->id;
    }
}
