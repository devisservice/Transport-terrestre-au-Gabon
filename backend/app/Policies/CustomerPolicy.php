<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Customer;
use App\Models\User;

/**
 * Un client est partagé entre transporteurs (identifié par son téléphone) : le personnel ne voit
 * que ceux qui ont réservé chez lui.
 */
class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::SellTickets->value);
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->viewAny($user) && $this->hasBookedWith($user, $customer);
    }

    /**
     * Un client est créé par sa première réservation.
     */
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->can(Permission::ManageNetwork->value) && $this->hasBookedWith($user, $customer);
    }

    private function hasBookedWith(User $user, Customer $customer): bool
    {
        return $customer->bookings()->where('company_id', $user->company_id)->exists();
    }
}
