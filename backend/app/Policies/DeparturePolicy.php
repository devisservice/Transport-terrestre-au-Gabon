<?php

namespace App\Policies;

use App\Enums\Permission;

/**
 * Départs : visibles par tout le personnel (vente, embarquement), modifiables par le superviseur.
 */
class DeparturePolicy extends CompanyOwnedPolicy
{
    protected function readPermission(): Permission
    {
        return Permission::BoardPassengers;
    }

    protected function writePermission(): Permission
    {
        return Permission::ManageNetwork;
    }
}
