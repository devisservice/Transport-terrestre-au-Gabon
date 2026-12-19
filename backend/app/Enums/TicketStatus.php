<?php

namespace App\Enums;

use App\Enums\Concerns\HasFrenchLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Cycle de vie d'un billet.
 */
enum TicketStatus: string implements HasColor, HasLabel
{
    use HasFrenchLabel;

    case Reserved = 'reserved';
    case Valid = 'valid';
    case Boarded = 'boarded';
    case Cancelled = 'cancelled';

    /**
     * Libellé français affiché dans les interfaces.
     */
    public function label(): string
    {
        return match ($this) {
            self::Reserved => 'Réservé',
            self::Valid => 'Valide',
            self::Boarded => 'Embarqué',
            self::Cancelled => 'Annulé',
        };
    }

    /**
     * Couleur du badge dans le panneau.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::Reserved => 'warning',
            self::Valid => 'primary',
            self::Boarded => 'success',
            self::Cancelled => 'danger',
        };
    }
}
