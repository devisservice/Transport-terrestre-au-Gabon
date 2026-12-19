<?php

namespace App\Policies;

use App\Enums\Permission;

/**
 * Lignes et tarifs : administrateur transporteur et superviseur.
 */
class TransportLinePolicy extends CompanyOwnedPolicy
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
