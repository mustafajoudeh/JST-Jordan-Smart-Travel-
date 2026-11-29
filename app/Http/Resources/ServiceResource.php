<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'provider' => $this->whenLoaded('provider', fn () => $this->provider ? [
                'name' => $this->provider->display_name,
                'type' => $this->provider->provider_type,
                'verification_status' => $this->provider->verification_status,
                'business_status' => $this->provider->status,
            ] : null),
            'destination' => $this->whenLoaded('destination', fn () => $this->destination ? [
                'name' => $this->destination->name,
            ] : null),
            'category' => $this->whenLoaded('category', fn () => $this->category ? [
                'name' => $this->category->name,
            ] : null),
            'duration_min' => $this->duration_min,
            'price' => $this->price !== null ? (float) $this->price : null,
            'currency' => $this->currency,
            'price_unit' => $this->price_unit,
            'max_participants' => $this->max_participants,
            'daily_capacity' => $this->daily_capacity,
            'booking_enabled' => (bool) $this->booking_enabled,
            'status' => $this->status,
            'related_counts' => [
                'bookings' => (int) ($this->bookings_count ?? 0),
                'favorites' => (int) ($this->favorites_count ?? 0),
                'trip_items' => (int) ($this->trip_items_count ?? 0),
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
