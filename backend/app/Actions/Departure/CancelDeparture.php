<?php

namespace App\Actions\Departure;

use App\Actions\Booking\CancelBooking;
use App\Enums\BookingStatus;
use App\Enums\DepartureStatus;
use App\Enums\RefundReason;
use App\Exceptions\DepartureException;
use App\Models\Booking;
use App\Models\Departure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Annule un départ et toutes ses réservations actives, puis renvoie ces réservations
 * pour que l'agence puisse prévenir les voyageurs.
 * Les réservations payées sont intégralement remboursables, sans frais.
 */
class CancelDeparture
{
    public function __construct(private CancelBooking $cancelBooking) {}

    /**
     * @return Collection<int, Booking> Réservations annulées
     */
    public function handle(Departure $departure): Collection
    {
        return DB::transaction(function () use ($departure): Collection {
            /** @var Departure $locked */
            $locked = Departure::withoutGlobalScopes()->lockForUpdate()->findOrFail($departure->id);

            if ($locked->status === DepartureStatus::Cancelled) {
                throw DepartureException::alreadyCancelled();
            }

            if (! in_array($locked->status, [DepartureStatus::Scheduled, DepartureStatus::Boarding], true)) {
                throw DepartureException::invalidTransition($locked->status->label(), DepartureStatus::Cancelled->label());
            }

            $locked->update(['status' => DepartureStatus::Cancelled, 'cancelled_at' => now()]);

            $bookings = Booking::withoutGlobalScopes()
                ->where('departure_id', $locked->id)
                ->whereIn('status', [BookingStatus::PendingPayment, BookingStatus::Confirmed])
                ->orderBy('id')
                ->get();

            foreach ($bookings as $booking) {
                $this->cancelBooking->handle($booking, reason: RefundReason::DepartureCancelled);
            }

            return Booking::withoutGlobalScopes()->whereKey($bookings->modelKeys())->with(['customer', 'refund'])->orderBy('id')->get();
        });
    }
}
