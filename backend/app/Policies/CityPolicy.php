<?php

namespace App\Policies;

use App\Models\City;
use App\Models\User;

/**
 * Villes : réservé à l'administrateur plateforme, autorisé par Gate::before.
 * Tous les autres utilisateurs sont donc refusés ici.
 */
class CityPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, City $record): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, City $record): bool
    {
        return false;
    }
}
