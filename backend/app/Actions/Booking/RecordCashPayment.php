<?php

namespace App\Actions\Booking;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TicketStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Encaisse en agence une réservation en ligne en attente de paiement et la confirme.
 * Les paiements Mobile Money passeront par une passerelle dédiée une fois l'opérateur choisi.
 */
class RecordCashPayment
{
    public function handle(Booking $booking, int $amount, User $cashier): Booking
    {
        return DB::transaction(function () use ($booking, $amount, $cashier): Booking {
            /** @var Booking $locked */
            $locked = Booking::withoutGlobalScopes()->lockForUpdate()->findOrFail($booking->id);

            $isPayable = $locked->status === BookingStatus::PendingPayment
                && ($locked->expires_at === null || $locked->expires_at->isFuture());

            if (! $isPayable) {
                throw BookingException::notPayable();
            }

            if ($amount !== $locked->total_amount) {
                throw BookingException::wrongAmount($locked->total_amount);
            }

            $locked->payments()->create([
                'company_id' => $locked->company_id,
                'received_by_user_id' => $cashier->id,
                'method' => PaymentMethod::Cash,
                'status' => PaymentStatus::Succeeded,
                'amount' => $amount,
                'paid_at' => now(),
            ]);

            $locked->update([
                'status' => BookingStatus::Confirmed,
                'confirmed_at' => now(),
                'expires_at' => null,
            ]);

            $locked->tickets()->where('status', TicketStatus::Reserved)->update(['status' => TicketStatus::Valid]);

            return $locked->load(['tickets', 'customer', 'payments']);
        });
    }
}
