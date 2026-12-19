<?php

namespace App\Http\Resources\V1;

use App\Models\Departure;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Départ daté. Les montants sont en FCFA (XAF), sans décimales.
 *
 * @mixin Departure
 */
class DepartureResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company' => CompanyResource::make($this->whenLoaded('company')),
            'line' => TransportLineResource::make($this->whenLoaded('transportLine')),
            'vehicle' => VehicleResource::make($this->whenLoaded('vehicle')),
            'departure_agency' => AgencyResource::make($this->whenLoaded('departureAgency')),
            'departs_at' => $this->departs_at->toIso8601String(),
            'estimated_arrival_at' => $this->whenLoaded('transportLine', fn (): string => $this->departs_at->copy()->addMinutes($this->transportLine->estimated_duration_minutes)->toIso8601String()),
            'price' => $this->price,
            'currency' => 'XAF',
            'seat_count' => $this->seat_count,
            'available_seats' => $this->whenCounted('seatedTickets', fn (int $taken): int => max(0, $this->seat_count - $taken)),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
        ];
    }
}
