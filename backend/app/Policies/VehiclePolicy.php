<?php

namespace App\Policies;

use App\Enums\Permission;

/**
 * Véhicules : administrateur transporteur et superviseur.
 */
class VehiclePolicy extends CompanyOwnedPolicy
{
    protected function readPermission(): Permission
    {
        return Permission::ManageNetwork;
    }

    protected function writePermission(): Permission
    {
        return Permission::ManageNetwork;
    }
}
