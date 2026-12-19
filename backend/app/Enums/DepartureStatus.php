<?php

namespace App\Enums;

use App\Enums\Concerns\HasFrenchLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Cycle de vie d'un départ.
 */
enum DepartureStatus: string implements HasColor, HasLabel
{
    use HasFrenchLabel;

    case Scheduled = 'scheduled';
    case Boarding = 'boarding';
    case Departed = 'departed';
    case Arrived = 'arrived';
    case Cancelled = 'cancelled';

    /**
     * Libellé français affiché dans les interfaces.
     */
    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Programmé',
            self::Boarding => 'Embarquement',
            self::Departed => 'Parti',
            self::Arrived => 'Arrivé',
            self::Cancelled => 'Annulé',
        };
    }

    /**
     * Transitions autorisées dans le cycle de vie d'un départ.
     * L'annulation passe par une action dédiée qui libère aussi les réservations.
     */
    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Scheduled => $next === self::Boarding,
            self::Boarding => in_array($next, [self::Scheduled, self::Departed], true),
            self::Departed => $next === self::Arrived,
            self::Arrived, self::Cancelled => false,
        };
    }

    /**
     * Couleur du badge dans le panneau.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::Scheduled => 'primary',
            self::Boarding => 'warning',
            self::Departed => 'info',
            self::Arrived => 'success',
            self::Cancelled => 'danger',
        };
    }
}
