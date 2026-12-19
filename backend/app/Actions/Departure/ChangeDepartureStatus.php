<?php

namespace App\Actions\Departure;

use App\Enums\DepartureStatus;
use App\Exceptions\DepartureException;
use App\Models\Departure;

/**
 * Fait avancer un départ dans son cycle de vie (programmé → embarquement → parti → arrivé).
 */
class ChangeDepartureStatus
{
    public function handle(Departure $departure, DepartureStatus $next): Departure
    {
        if (! $departure->status->canTransitionTo($next)) {
            throw DepartureException::invalidTransition($departure->status->label(), $next->label());
        }

        $departure->update(['status' => $next]);

        return $departure;
    }
}
