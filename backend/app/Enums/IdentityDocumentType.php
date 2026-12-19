<?php

namespace App\Enums;

use App\Enums\Concerns\HasFrenchLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Pièces d'identité acceptées pour voyager.
 */
enum IdentityDocumentType: string implements HasLabel
{
    use HasFrenchLabel;

    case NationalId = 'national_id';
    case Passport = 'passport';

    /**
     * Libellé français affiché dans les interfaces.
     */
    public function label(): string
    {
        return match ($this) {
            self::NationalId => 'CNI',
            self::Passport => 'Passeport',
        };
    }
}
