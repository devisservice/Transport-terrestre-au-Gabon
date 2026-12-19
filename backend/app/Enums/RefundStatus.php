<?php

namespace App\Enums;

use App\Enums\Concerns\HasFrenchLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * État d'un remboursement.
 */
enum RefundStatus: string implements HasColor, HasLabel
{
    use HasFrenchLabel;

    case Pending = 'pending';
    case Paid = 'paid';

    /**
     * Libellé français affiché dans les interfaces.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'À rembourser',
            self::Paid => 'Remboursé',
        };
    }

    /**
     * Couleur du badge dans le panneau.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Paid => 'success',
        };
    }
}
