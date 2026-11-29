<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProviderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'provider_type' => $this->provider_type,
            'display_name' => $this->display_name,
            'description' => $this->description,
            'contact' => [
                'email' => $this->contact_email,
                'phone' => $this->contact_phone,
                'website' => $this->website_url,
            ],
            'address' => $this->address,
            'governorate' => $this->whenLoaded('governorate', fn () => $this->governorate ? [
                'name' => $this->governorate->name,
            ] : null),
            'category' => $this->whenLoaded('category', fn () => $this->category ? [
                'name' => $this->category->name,
            ] : null),
            'languages' => $this->languages,
            'specializations' => $this->specializations,
            'verification_status' => $this->verification_status,
            'business_status' => $this->status,
            'user' => $this->whenLoaded('user', fn () => $this->user ? [
                'name' => trim($this->user->first_name.' '.$this->user->last_name),
                'email' => $this->user->email,
                'is_active' => (bool) $this->user->is_active,
            ] : null),
            'related_counts' => [
                'services' => (int) ($this->services_count ?? 0),
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
