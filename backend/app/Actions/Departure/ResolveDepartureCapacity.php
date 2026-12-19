<?php

namespace App\Actions\Departure;

use App\Enums\VehicleStatus;
use App\Exceptions\DepartureException;
use App\Models\Vehicle;

/**
 * Détermine le nombre de places d'un départ : celui du véhicule affecté,
 * sinon la valeur saisie. Refuse un véhicule qui n'est pas en service.
 */
class ResolveDepartureCapacity
{
    public function handle(?int $vehicleId, ?int $seatCount): int
    {
        if ($vehicleId !== null) {
            $vehicle = Vehicle::withoutGlobalScopes()->findOrFail($vehicleId);

            if ($vehicle->status !== VehicleStatus::Active) {
                throw DepartureException::vehicleUnavailable();
            }

            return $vehicle->seat_count;
        }

        if ($seatCount === null) {
            throw DepartureException::seatCountRequired();
        }

        return $seatCount;
    }
}
