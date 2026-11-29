<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'duration_min' => $this->duration_min,
            'estimated_cost' => $this->estimated_cost !== null ? (float) $this->estimated_cost : null,
            'available_times' => $this->available_times ?? [],
            'source' => [
                'type' => $this->source_type,
                'url' => $this->source_url,
                'last_verified_at' => $this->last_verified_at?->toDateString(),
            ],
            'status' => $this->status,
            'destination' => $this->whenLoaded('destination', fn () => $this->destination ? [
                'id' => $this->destination->id,
                'name' => $this->destination->name,
                'status' => $this->destination->status,
                'governorate' => $this->destination->governorate ? [
                    'name' => $this->destination->governorate->name,
                ] : null,
            ] : null),
            'category' => $this->whenLoaded('category', fn () => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'kind' => $this->category->kind,
                'is_active' => (bool) $this->category->is_active,
            ] : null),
            'related_counts' => [
                'trip_items' => (int) ($this->trip_items_count ?? 0),
                'media' => (int) ($this->media_count ?? 0),
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
