<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminTripResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $traveler = $this->whenLoaded('user');

        return [
            'id' => $this->id,
            'title' => $this->title,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'travelers_count' => (int) $this->travelers_count,
            'budget_level' => $this->budget_level,
            'group_type' => $this->group_type,
            'starting_point' => $this->starting_point,
            'is_ai_generated' => (bool) $this->is_ai_generated,
            'status' => $this->status,
            'notes' => $this->notes,
            'traveler' => $this->whenLoaded('user', fn () => $traveler ? [
                'name' => trim($traveler->first_name.' '.$traveler->last_name),
                'email' => $traveler->email,
            ] : null),
            'itinerary_items_count' => (int) ($this->items_count ?? $this->items?->count() ?? 0),
            'itinerary_items' => $this->whenLoaded('items', fn () => AdminItineraryItemResource::collection($this->items)),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
