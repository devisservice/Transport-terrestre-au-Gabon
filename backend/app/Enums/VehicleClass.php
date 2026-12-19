<?php

namespace App\Enums;

use App\Enums\Concerns\HasFrenchLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Catégorie de confort d'un véhicule.
 */
enum VehicleClass: string implements HasColor, HasLabel
{
    use HasFrenchLabel;

    case Standard = 'standard';
    case Vip = 'vip';

    /**
     * Libellé français affiché dans les interfaces.
     */
    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Standard',
            self::Vip => 'VIP',
        };
    }

    /**
     * Couleur du badge dans le panneau.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::Standard => 'gray',
            self::Vip => 'warning',
        };
    }
}
