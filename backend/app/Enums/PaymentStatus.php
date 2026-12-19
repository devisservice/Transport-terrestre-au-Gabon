<?php

namespace App\Enums;

use App\Enums\Concerns\HasFrenchLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * État d'un paiement.
 */
enum PaymentStatus: string implements HasLabel
{
    use HasFrenchLabel;

    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Refunded = 'refunded';

    /**
     * Libellé français affiché dans les interfaces.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Succeeded => 'Réussi',
            self::Failed => 'Échoué',
            self::Refunded => 'Remboursé',
        };
    }
}
