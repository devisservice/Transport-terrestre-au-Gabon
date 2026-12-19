<?php

namespace App\Actions\Departure;

use App\Enums\DepartureStatus;
use App\Models\Departure;
use App\Models\TransportLine;
use App\Models\Vehicle;

/**
 * Programme un départ sur une ligne. Le prix par défaut est celui de la ligne (prix VIP si le véhicule est VIP).
 */
class CreateDeparture
{
    public function __construct(private ResolveDepartureCapacity $resolveCapacity) {}

    /**
     * @param  array{transport_line_id: int, departs_at: string, vehicle_id?: int|null, departure_agency_id?: int|null, price?: int, seat_count?: int|null}  $data
     */
    public function handle(array $data): Departure
    {
        $line = TransportLine::withoutGlobalScopes()->findOrFail($data['transport_line_id']);
        $vehicleClass = isset($data['vehicle_id'])
            ? Vehicle::withoutGlobalScopes()->findOrFail($data['vehicle_id'])->vehicle_class
            : null;

        $departure = Departure::create([
            'company_id' => $line->company_id,
            'transport_line_id' => $line->id,
            'vehicle_id' => $data['vehicle_id'] ?? null,
            'departure_agency_id' => $data['departure_agency_id'] ?? null,
            'departs_at' => $data['departs_at'],
            'price' => $data['price'] ?? $line->priceFor($vehicleClass),
            'seat_count' => $this->resolveCapacity->handle($data['vehicle_id'] ?? null, $data['seat_count'] ?? null),
            'status' => DepartureStatus::Scheduled,
        ]);

        return $departure;
    }
}
