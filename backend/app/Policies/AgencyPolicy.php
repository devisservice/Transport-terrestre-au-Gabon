<?php

namespace App\Policies;

use App\Enums\Permission;

/**
 * Agences : administrateur transporteur et superviseur.
 */
class AgencyPolicy extends CompanyOwnedPolicy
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
