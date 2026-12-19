<?php

namespace App\Actions\Booking;

use App\Enums\RefundStatus;
use App\Exceptions\BookingException;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Enregistre qu'un remboursement a été rendu au voyageur, une seule fois.
 * L'application ne déplace pas l'argent : le guichet rend les espèces, puis valide ici.
 */
class PayRefund
{
    public function handle(Refund $refund, User $cashier): Refund
    {
        return DB::transaction(function () use ($refund, $cashier): Refund {
            /** @var Refund $locked */
            $locked = Refund::withoutGlobalScopes()->lockForUpdate()->findOrFail($refund->id);

            if ($locked->status === RefundStatus::Paid) {
                throw BookingException::refundAlreadyPaid();
            }

            $locked->update([
                'status' => RefundStatus::Paid,
                'paid_by_user_id' => $cashier->id,
                'paid_at' => now(),
            ]);

            return $locked;
        });
    }
}
