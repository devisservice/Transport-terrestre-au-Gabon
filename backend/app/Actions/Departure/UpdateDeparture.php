<?php

namespace App\Actions\Departure;

use App\Enums\DepartureStatus;
use App\Exceptions\DepartureException;
use App\Models\Departure;
use Illuminate\Support\Facades\DB;

/**
 * Modifie un départ programmé (horaire, véhicule, prix, agence).
 * Un changement de véhicule ou de capacité est refusé s'il supprimerait un siège déjà vendu.
 * Un nouveau prix ne s'applique qu'aux billets vendus ensuite.
 */
class UpdateDeparture
{
    public function __construct(private ResolveDepartureCapacity $resolveCapacity) {}

    /**
     * @param  array{vehicle_id?: int|null, departure_agency_id?: int|null, departs_at?: string, price?: int, seat_count?: int|null}  $data
     */
    public function handle(Departure $departure, array $data): Departure
    {
        return DB::transaction(function () use ($departure, $data): Departure {
            /** @var Departure $locked */
            $locked = Departure::withoutGlobalScopes()->lockForUpdate()->findOrFail($departure->id);

            if ($locked->status !== DepartureStatus::Scheduled) {
                throw DepartureException::notEditable();
            }

            $capacityChanges = array_key_exists('vehicle_id', $data) || array_key_exists('seat_count', $data);

            if ($capacityChanges) {
                $vehicleId = array_key_exists('vehicle_id', $data) ? $data['vehicle_id'] : $locked->vehicle_id;
                $requestedSeats = array_key_exists('seat_count', $data) ? $data['seat_count'] : $locked->seat_count;
                $newSeatCount = $this->resolveCapacity->handle($vehicleId, $requestedSeats);

                $highestSoldSeat = (int) $locked->seatedTickets()->withoutGlobalScopes()->max('seat_number');

                if ($highestSoldSeat > $newSeatCount) {
                    throw DepartureException::vehicleTooSmall($newSeatCount, $highestSoldSeat);
                }

                $data['vehicle_id'] = $vehicleId;
                $data['seat_count'] = $newSeatCount;
            }

            $locked->update($data);

            return $locked;
        });
    }
}
