<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExperienceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'body' => $this->body,
            'rating' => (int) $this->rating,
            'social_url' => $this->social_url,
            'tags' => $this->tags ?? [],
            'status' => $this->status,
            'destination' => $this->whenLoaded('destination', fn () => $this->destination ? [
                'id' => $this->destination->id,
                'name' => $this->destination->name,
                'governorate' => $this->destination->governorate ? [
                    'name' => $this->destination->governorate->name,
                ] : null,
            ] : null),
            'related_counts' => [
                'favorites' => (int) ($this->favorites_count ?? 0),
                'media' => (int) ($this->media_count ?? 0),
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
