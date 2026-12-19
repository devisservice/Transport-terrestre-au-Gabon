<?php

namespace App\Enums;

use App\Enums\Concerns\HasFrenchLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Origine d'un remboursement : détermine les frais retenus.
 */
enum RefundReason: string implements HasLabel
{
    use HasFrenchLabel;

    case CustomerCancellation = 'customer_cancellation';
    case DepartureCancelled = 'departure_cancelled';

    /**
     * Libellé français affiché dans les interfaces.
     */
    public function label(): string
    {
        return match ($this) {
            self::CustomerCancellation => 'Annulation par le voyageur',
            self::DepartureCancelled => 'Départ annulé par le transporteur',
        };
    }

    /**
     * Frais retenus, en pourcentage du montant payé.
     */
    public function feePercent(): int
    {
        return match ($this) {
            self::CustomerCancellation => (int) config('booking.cancellation_fee_percent'),
            self::DepartureCancelled => 0,
        };
    }
}
