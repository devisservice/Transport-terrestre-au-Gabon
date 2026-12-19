<?php

namespace App\Enums;

use App\Enums\Concerns\HasFrenchLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * État opérationnel d'un véhicule.
 */
enum VehicleStatus: string implements HasColor, HasLabel
{
    use HasFrenchLabel;

    case Active = 'active';
    case Maintenance = 'maintenance';
    case OutOfService = 'out_of_service';

    /**
     * Libellé français affiché dans les interfaces.
     */
    public function label(): string
    {
        return match ($this) {
            self::Active => 'En service',
            self::Maintenance => 'En maintenance',
            self::OutOfService => 'Hors service',
        };
    }

    /**
     * Couleur du badge dans le panneau.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Maintenance => 'warning',
            self::OutOfService => 'danger',
        };
    }
}
