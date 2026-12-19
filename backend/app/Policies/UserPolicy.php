<?php

namespace App\Policies;

use App\Enums\Permission;

/**
 * Comptes du personnel : administrateur transporteur.
 */
class UserPolicy extends CompanyOwnedPolicy
{
    protected function readPermission(): Permission
    {
        return Permission::ManageCompany;
    }

    protected function writePermission(): Permission
    {
        return Permission::ManageCompany;
    }
}
