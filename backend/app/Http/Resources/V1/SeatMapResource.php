<?php

namespace App\Http\Resources\V1;

use App\Models\Departure;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Plan des sièges d'un départ : numéros libres et occupés.
 * Attend un départ chargé avec la relation seatedTickets (colonne seat_number seulement).
 *
 * @mixin Departure
 */
class SeatMapResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var list<int> $takenSeats */
        $takenSeats = $this->seatedTickets->pluck('seat_number')->map(fn (mixed $seat): int => (int) $seat)->sort()->values()->all();

        return [
            'departure_id' => $this->id,
            'seat_count' => $this->seat_count,
            'taken_seats' => $takenSeats,
            'available_seats' => array_values(array_diff(range(1, $this->seat_count), $takenSeats)),
            'is_open_for_sale' => $this->isOpenForSale(),
        ];
    }
}
