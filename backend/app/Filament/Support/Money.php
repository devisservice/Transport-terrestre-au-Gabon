<?php

namespace App\Filament\Support;

/**
 * Montants en francs CFA, sans décimales : 15 000 FCFA.
 */
class Money
{
    public static function format(int|float|null $amount): string
    {
        return number_format((float) $amount, 0, ',', ' ').' FCFA';
    }
}
