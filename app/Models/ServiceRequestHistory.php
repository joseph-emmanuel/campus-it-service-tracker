<?php

namespace App\Models;

use App\Enums\RequestState;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One recorded state change. Written once, never updated or deleted.
 *
 * @property int $id
 * @property int $service_request_id
 * @property int $changed_by_id
 * @property RequestState|null $previous_state
 * @property RequestState $new_state
 * @property string|null $note
 * @property Carbon $created_at
 */
#[Fillable(['changed_by_id', 'previous_state', 'new_state', 'note'])]
class ServiceRequestHistory extends Model
{
    /**
     * The table has created_at only.
     */
    public const UPDATED_AT = null;

    /**
     * Make history append-only: block updates and deletes through Eloquent.
     */
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Service request history cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Service request history cannot be deleted.'));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'previous_state' => RequestState::class,
            'new_state' => RequestState::class,
        ];
    }

    /**
     * @return BelongsTo<ServiceRequest, $this>
     */
    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_id');
    }
}
