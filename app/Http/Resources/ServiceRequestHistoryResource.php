<?php

namespace App\Http\Resources;

use App\Models\ServiceRequestHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ServiceRequestHistory
 */
class ServiceRequestHistoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'previous_state' => $this->previous_state
                ? ['value' => $this->previous_state->value, 'label' => $this->previous_state->label()]
                : null,
            'new_state' => ['value' => $this->new_state->value, 'label' => $this->new_state->label()],
            'note' => $this->note,
            'changed_by' => $this->whenLoaded('changedBy', fn () => [
                'id' => $this->changedBy->id,
                'name' => $this->changedBy->name,
            ]),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
