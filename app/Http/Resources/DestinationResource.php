<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DestinationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'address' => $this->address,
            
            'governorate' => [
                'id' => $this->governorate?->id,
                'name' => $this->governorate?->name,
            ],

            'category' => [
                'id' => $this->category?->id,
                'name' => $this->category?->name,
            ],

            'location' => [
                'latitude' => (float) $this->latitude,
                'longitude' => (float) $this->longitude,
            ],

            'visit_info' => [
                'suggested_duration_min' => $this->suggested_duration_min,
                'estimated_cost' => $this->estimated_cost !== null
                    ? (float) $this->estimated_cost
                    : null,
                'currency' => 'JOD',
                'opening_hours' => $this->opening_hours,
            ],

            'tags' => $this->tags,

            'source' => [
                'type' => $this->source_type,
                'url' => $this->source_url,
                'last_verified_at' => $this->last_verified_at?->toDateString(),
            ],

            'status' => $this->status,

            'related_counts' => [
                'activities' => (int) ($this->activities_count ?? 0),
                'events' => (int) ($this->events_count ?? 0),
                'favorites' => (int) ($this->favorites_count ?? 0),
                'experiences' => (int) ($this->experiences_count ?? 0),
                'media' => (int) ($this->media_count ?? 0),
                'services' => (int) ($this->services_count ?? 0),
            ],

            'creator' => $this->whenLoaded('creator', fn () => [
                'id' => $this->creator?->id,
                'name' => $this->creator?->name,
            ]),

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}