<?php

namespace App\Http\Resources\V1;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ligne du journal des paiements : paiement + contexte de la vente.
 * Attend booking.agency, booking.departure.transportLine.{originCity,destinationCity} et receivedBy chargés.
 *
 * @mixin Payment
 */
class PaymentJournalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...PaymentResource::make($this->resource)->toArray($request),
            'booking_reference' => $this->booking->reference,
            'channel' => $this->booking->channel->value,
            'channel_label' => $this->booking->channel->label(),
            'agency' => $this->booking->agency?->name,
            'line' => $this->booking->departure->transportLine->label(),
            'departs_at' => $this->booking->departure->departs_at->toIso8601String(),
            'received_by' => $this->receivedBy?->name,
        ];
    }
}
