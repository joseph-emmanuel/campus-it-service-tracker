<?php

namespace App\Models;

use App\Enums\RequestCategory;
use App\Enums\RequestPriority;
use App\Enums\RequestState;
use Database\Factories\ServiceRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * state, requester_id and assigned_agent_id are deliberately not fillable:
 * only server-side code may change them, never user input.
 *
 * @property int $id
 * @property string $title
 * @property string $description
 * @property RequestCategory $category
 * @property RequestPriority $priority
 * @property RequestState $state
 * @property int $requester_id
 * @property int|null $assigned_agent_id
 * @property-read string $number
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'description', 'category', 'priority'])]
class ServiceRequest extends Model
{
    /** @use HasFactory<ServiceRequestFactory> */
    use HasFactory;

    /**
     * Matches the database default, so a newly created model has its state in memory.
     *
     * @var array<string, string>
     */
    protected $attributes = [
        'state' => 'new',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => RequestCategory::class,
            'priority' => RequestPriority::class,
            'state' => RequestState::class,
        ];
    }

    /**
     * Display number derived from the primary key, e.g. REQ-000042.
     *
     * @return Attribute<string, never>
     */
    protected function number(): Attribute
    {
        return Attribute::make(get: fn (): string => sprintf('REQ-%06d', $this->id));
    }

    /**
     * Limit a query to the requests this user may see:
     * agents see every request, requesters only their own.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if (! $user->isAgent()) {
            $query->whereBelongsTo($user, 'requester');
        }
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_agent_id');
    }

    /**
     * @return HasMany<ServiceRequestHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(ServiceRequestHistory::class)->oldest('id');
    }
}
