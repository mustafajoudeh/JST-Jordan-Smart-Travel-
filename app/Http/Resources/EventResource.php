<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'event_type' => $this->event_type,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'venue_name' => $this->venue_name,
            'location' => [
                'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
                'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            ],
            'source' => [
                'type' => $this->source_type,
                'url' => $this->source_url,
                'last_verified_at' => $this->last_verified_at?->toDateString(),
            ],
            'status' => $this->status,
            'publication_ready' => $this->source_url !== null
                && ($this->destination_id !== null || $this->venue_name !== null),
            'destination' => $this->whenLoaded('destination', fn () => $this->destination ? [
                'id' => $this->destination->id,
                'name' => $this->destination->name,
            ] : null),
            'governorate' => $this->whenLoaded('governorate', fn () => $this->governorate ? [
                'id' => $this->governorate->id,
                'name' => $this->governorate->name,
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
