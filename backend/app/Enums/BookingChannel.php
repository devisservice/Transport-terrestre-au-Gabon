<?php

namespace App\Enums;

use App\Enums\Concerns\HasFrenchLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Canal de vente d'une réservation.
 */
enum BookingChannel: string implements HasLabel
{
    use HasFrenchLabel;

    case Online = 'online';
    case Agency = 'agency';

    /**
     * Libellé français affiché dans les interfaces.
     */
    public function label(): string
    {
        return match ($this) {
            self::Online => 'En ligne',
            self::Agency => 'En agence',
        };
    }
}
