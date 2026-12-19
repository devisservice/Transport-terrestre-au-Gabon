<?php

namespace App\Policies;

use App\Enums\Permission;

/**
 * Billets : contrôle à l'embarquement.
 */
class TicketPolicy extends CompanyOwnedPolicy
{
    protected function readPermission(): Permission
    {
        return Permission::BoardPassengers;
    }

    protected function writePermission(): Permission
    {
        return Permission::BoardPassengers;
    }
}
