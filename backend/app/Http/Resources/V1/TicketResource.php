<?php

namespace App\Http\Resources\V1;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Billet. Le champ code est le contenu du QR code présenté à l'embarquement.
 *
 * @mixin Ticket
 */
class TicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'seat_number' => $this->seat_number,
            'passenger' => [
                'first_name' => $this->passenger_first_name,
                'last_name' => $this->passenger_last_name,
                'phone' => $this->passenger_phone,
                'id_type' => $this->passenger_id_type?->value,
                'id_type_label' => $this->passenger_id_type?->label(),
                'id_number' => $this->passenger_id_number,
                'type' => $this->passenger_type->value,
                'type_label' => $this->passenger_type->label(),
            ],
            'price' => $this->price,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'boarded_at' => $this->boarded_at?->toIso8601String(),
            'booking_reference' => $this->whenLoaded('booking', fn (): string => $this->booking->reference),
            'departure' => DepartureResource::make($this->whenLoaded('departure')),
        ];
    }
}
