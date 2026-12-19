<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

/**
 * Transporteurs : réservé à l'administrateur plateforme, autorisé par Gate::before.
 * Tous les autres utilisateurs sont donc refusés ici.
 */
class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Company $record): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Company $record): bool
    {
        return false;
    }
}
