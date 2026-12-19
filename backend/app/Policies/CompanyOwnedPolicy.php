<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Base des politiques d'accès aux données d'un transporteur.
 *
 * L'administrateur plateforme passe par Gate::before (AppServiceProvider). Pour le personnel,
 * chaque action exige une permission ET que la donnée appartienne à son entreprise : cette
 * seconde vérification complète le scope global, elle ne le remplace pas.
 *
 * Aucune méthode delete : rien ne se supprime depuis le panneau, on désactive ou on annule.
 */
abstract class CompanyOwnedPolicy
{
    abstract protected function readPermission(): Permission;

    abstract protected function writePermission(): Permission;

    public function viewAny(User $user): bool
    {
        return $user->can($this->readPermission()->value);
    }

    public function view(User $user, Model $record): bool
    {
        return $this->viewAny($user) && $this->belongsToUserCompany($user, $record);
    }

    public function create(User $user): bool
    {
        return $user->can($this->writePermission()->value);
    }

    public function update(User $user, Model $record): bool
    {
        return $user->can($this->writePermission()->value) && $this->belongsToUserCompany($user, $record);
    }

    protected function belongsToUserCompany(User $user, Model $record): bool
    {
        return $user->company_id !== null && (int) $record->getAttribute('company_id') === $user->company_id;
    }
}
