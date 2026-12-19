<?php

namespace App\Enums;

use App\Enums\Concerns\HasFrenchLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Type de passager : détermine le tarif, le siège et la pièce d'identité.
 */
enum PassengerType: string implements HasLabel
{
    use HasFrenchLabel;

    case Adult = 'adult';
    case Child = 'child';
    case Infant = 'infant';

    /**
     * Libellé français affiché dans les interfaces.
     */
    public function label(): string
    {
        return match ($this) {
            self::Adult => 'Adulte',
            self::Child => 'Enfant',
            self::Infant => 'Bébé (0-2 ans)',
        };
    }

    /**
     * Un bébé voyage sur les genoux d'un adulte, sans siège.
     */
    public function needsSeat(): bool
    {
        return $this !== self::Infant;
    }
}
