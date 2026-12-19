<?php

namespace App\Policies;

use App\Enums\Permission;

/**
 * Réservations : vente par tout le personnel de guichet.
 */
class BookingPolicy extends CompanyOwnedPolicy
{
    protected function readPermission(): Permission
    {
        return Permission::SellTickets;
    }

    protected function writePermission(): Permission
    {
        return Permission::SellTickets;
    }
}
