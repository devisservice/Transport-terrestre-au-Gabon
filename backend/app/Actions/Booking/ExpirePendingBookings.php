<?php

namespace App\Actions\Booking;

use App\Enums\BookingStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;

/**
 * Libère les sièges des réservations en ligne non payées dans le délai imparti.
 */
class ExpirePendingBookings
{
    public function __construct(private CancelBooking $cancelBooking) {}

    /**
     * @return int Nombre de réservations expirées
     */
    public function handle(): int
    {
        $expired = 0;

        Booking::withoutGlobalScopes()
            ->where('status', BookingStatus::PendingPayment)
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->lazyById()
            ->each(function (Booking $booking) use (&$expired): void {
                try {
                    $this->cancelBooking->handle($booking, BookingStatus::Expired);
                    $expired++;
                } catch (BookingException) {
                    // Déjà traitée entre-temps (payée ou annulée) : rien à faire.
                }
            });

        return $expired;
    }
}
