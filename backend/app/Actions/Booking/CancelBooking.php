<?php

namespace App\Actions\Booking;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundReason;
use App\Enums\RefundStatus;
use App\Enums\TicketStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;

/**
 * Annule une réservation, libère ses sièges et enregistre le remboursement dû si elle était payée.
 *
 * - Annulation par le voyageur : possible jusqu'à 24 h avant le départ, 10 % de frais retenus.
 * - Départ annulé par le transporteur : sans délai ni frais.
 * - Réservation non payée : annulable à tout moment, rien à rembourser.
 */
class CancelBooking
{
    public function handle(
        Booking $booking,
        BookingStatus $finalStatus = BookingStatus::Cancelled,
        RefundReason $reason = RefundReason::CustomerCancellation,
    ): Booking {
        return DB::transaction(function () use ($booking, $finalStatus, $reason): Booking {
            /** @var Booking $locked */
            $locked = Booking::withoutGlobalScopes()->with('departure')->lockForUpdate()->findOrFail($booking->id);

            if (in_array($locked->status, [BookingStatus::Cancelled, BookingStatus::Expired], true)) {
                throw BookingException::notCancellable();
            }

            $deadlineHours = (int) config('booking.cancellation_deadline_hours');
            $isPaid = $locked->status === BookingStatus::Confirmed;

            if ($isPaid
                && $reason === RefundReason::CustomerCancellation
                && now()->addHours($deadlineHours)->isAfter($locked->departure->departs_at)) {
                throw BookingException::cancellationTooLate($deadlineHours);
            }

            $locked->update([
                'status' => $finalStatus,
                'cancelled_at' => now(),
                'expires_at' => null,
            ]);

            $locked->tickets()->where('status', '!=', TicketStatus::Cancelled)->update(['status' => TicketStatus::Cancelled]);

            $this->recordRefund($locked, $reason);

            return $locked->load(['tickets', 'refund']);
        });
    }

    private function recordRefund(Booking $booking, RefundReason $reason): void
    {
        $paidAmount = (int) $booking->payments()->where('status', PaymentStatus::Succeeded)->sum('amount');

        if ($paidAmount === 0) {
            return;
        }

        $fee = (int) round($paidAmount * $reason->feePercent() / 100);

        $booking->refund()->create([
            'company_id' => $booking->company_id,
            'amount' => $paidAmount - $fee,
            'fee_amount' => $fee,
            'reason' => $reason,
            'status' => RefundStatus::Pending,
        ]);
    }
}
