<?php

namespace App\Policies;

use App\Enums\Permission;

/**
 * Remboursements : administrateur transporteur et superviseur.
 */
class RefundPolicy extends CompanyOwnedPolicy
{
    protected function readPermission(): Permission
    {
        return Permission::CancelBookings;
    }

    protected function writePermission(): Permission
    {
        return Permission::CancelBookings;
    }
}
