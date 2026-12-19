<?php

namespace App\Enums;

use App\Enums\Concerns\HasFrenchLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Moyens de paiement pris en charge.
 */
enum PaymentMethod: string implements HasLabel
{
    use HasFrenchLabel;

    case Cash = 'cash';
    case AirtelMoney = 'airtel_money';
    case MoovMoney = 'moov_money';
    case Card = 'card';

    /**
     * Libellé français affiché dans les interfaces.
     */
    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Espèces',
            self::AirtelMoney => 'Airtel Money',
            self::MoovMoney => 'Moov Money',
            self::Card => 'Carte bancaire',
        };
    }
}
