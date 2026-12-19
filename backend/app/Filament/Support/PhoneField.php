<?php

namespace App\Filament\Support;

use Filament\Forms\Components\TextInput;

/**
 * Champ téléphone : même format que l'API, enregistré sans espaces.
 */
class PhoneField
{
    public static function make(string $name): TextInput
    {
        return TextInput::make($name)
            ->label('Téléphone')
            ->tel()
            ->telRegex('/^\+?[0-9 ]{8,20}$/')
            ->validationMessages(['regex' => 'Le numéro de téléphone n\'est pas valide.'])
            ->dehydrateStateUsing(fn (?string $state): ?string => blank($state) ? null : str_replace(' ', '', $state));
    }
}
