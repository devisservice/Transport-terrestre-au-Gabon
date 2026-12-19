<?php

namespace App\Enums;

use App\Enums\Concerns\HasFrenchLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Cycle de vie d'une réservation.
 */
enum BookingStatus: string implements HasColor, HasLabel
{
    use HasFrenchLabel;

    case PendingPayment = 'pending_payment';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    /**
     * Libellé français affiché dans les interfaces.
     */
    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'En attente de paiement',
            self::Confirmed => 'Confirmée',
            self::Cancelled => 'Annulée',
            self::Expired => 'Expirée',
        };
    }

    /**
     * Couleur du badge dans le panneau.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::PendingPayment => 'warning',
            self::Confirmed => 'success',
            self::Cancelled => 'danger',
            self::Expired => 'gray',
        };
    }
}
