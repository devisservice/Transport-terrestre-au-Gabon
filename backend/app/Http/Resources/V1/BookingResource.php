<?php

namespace App\Http\Resources\V1;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Réservation avec ses billets.
 *
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'channel' => $this->channel->value,
            'channel_label' => $this->channel->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'total_amount' => $this->total_amount,
            'currency' => 'XAF',
            'expires_at' => $this->expires_at?->toIso8601String(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'customer' => CustomerResource::make($this->whenLoaded('customer')),
            'departure' => DepartureResource::make($this->whenLoaded('departure')),
            'tickets' => TicketResource::collection($this->whenLoaded('tickets')),
            'refund' => RefundResource::make($this->whenLoaded('refund')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
        ];
    }
}
