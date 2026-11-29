<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminItineraryItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $resource = $this->destination ?? $this->activity ?? $this->event ?? $this->service;
        $type = match (true) {
            $this->destination_id !== null => 'destination',
            $this->activity_id !== null => 'activity',
            $this->event_id !== null => 'event',
            $this->service_id !== null => 'service',
            default => null,
        };
        $trip = $this->resource->relationLoaded('trip') ? $this->resource->trip : null;
        $traveler = $trip && $trip->relationLoaded('user') ? $trip->user : null;

        return [
            'id' => $this->id,
            'day_number' => (int) $this->day_number,
            'position' => (int) $this->position,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'scheduled_date' => $trip?->start_date?->copy()->addDays(max(0, (int) $this->day_number - 1))->toDateString(),
            'notes' => $this->notes,
            'resource_type' => $type,
            'resource' => $resource ? [
                'name' => $resource->name,
                'status' => $resource->status ?? null,
                'destination' => in_array($type, ['activity', 'event', 'service'], true)
                    ? $resource->destination?->name
                    : null,
                'venue' => $type === 'event' ? $resource->venue_name : null,
                'event_type' => $type === 'event' ? $resource->event_type : null,
                'duration_min' => in_array($type, ['activity', 'service'], true) ? $resource->duration_min : null,
            ] : null,
            'trip' => $trip ? [
                'id' => $trip->id,
                'title' => $trip->title,
                'status' => $trip->status,
            ] : null,
            'traveler' => $traveler ? [
                'name' => trim($traveler->first_name.' '.$traveler->last_name),
                'email' => $traveler->email,
            ] : null,
            'booking' => $this->whenLoaded('booking', fn () => $this->booking ? [
                'status' => $this->booking->status,
                'booking_date' => $this->booking->booking_date?->toDateString(),
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
