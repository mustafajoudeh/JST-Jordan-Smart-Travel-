<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminPaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'transaction_reference' => $this->gateway_reference,
            'type' => $this->type,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'method' => $this->method,
            'gateway' => $this->gateway,
            'status' => $this->status,
            'transaction_date' => ($this->paid_at ?? $this->created_at)?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'booking' => $this->whenLoaded('booking', fn () => $this->booking ? [
                'reference' => (string) $this->booking->getKey(),
                'booking_date' => $this->booking->booking_date?->toDateString(),
                'status' => $this->booking->status,
                'payment_status' => $this->booking->payment_status,
                'service' => $this->booking->service?->name,
                'traveler' => $this->booking->user ? [
                    'name' => trim($this->booking->user->first_name.' '.$this->booking->user->last_name),
                    'email' => $this->booking->user->email,
                ] : null,
            ] : null),
            'initiator' => $this->whenLoaded('initiator', fn () => $this->initiator ? [
                'name' => trim($this->initiator->first_name.' '.$this->initiator->last_name),
                'role' => $this->initiator->role?->value ?? $this->initiator->role,
            ] : null),
            'parent_payment' => $this->whenLoaded('parentPayment', fn () => $this->parentPayment ? $this->relatedPayment($this->parentPayment) : null),
            'refunds' => $this->whenLoaded('refunds', fn () => $this->refunds->map(fn ($refund) => $this->relatedPayment($refund))->values()),
        ];
    }

    private function relatedPayment($payment): array
    {
        return [
            'transaction_reference' => $payment->gateway_reference,
            'type' => $payment->type,
            'amount' => (float) $payment->amount,
            'currency' => $payment->currency,
            'status' => $payment->status,
            'transaction_date' => ($payment->paid_at ?? $payment->created_at)?->toIso8601String(),
        ];
    }
}
