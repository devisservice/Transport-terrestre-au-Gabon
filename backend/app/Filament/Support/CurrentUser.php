<?php

namespace App\Filament\Support;

use App\Models\User;
use Filament\Facades\Filament;
use LogicException;

/**
 * Utilisateur connecté au panneau, typé.
 */
class CurrentUser
{
    public static function get(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('Aucun utilisateur connecté au panneau.');
        }

        return $user;
    }

    public static function isPlatformAdmin(): bool
    {
        return self::get()->isPlatformAdmin();
    }
}
