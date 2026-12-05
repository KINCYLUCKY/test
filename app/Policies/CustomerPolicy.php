<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

/**
 * Who may do what with a customer.
 *
 * Staff add and edit customers at the counter - a new customer is often
 * created in the middle of a sale - but only an administrator may archive one,
 * because a customer carries a debt history that should not be made to
 * disappear by accident.
 *
 * Laravel finds this policy automatically for App\Models\Customer.
 */
class CustomerPolicy
{
    /**
     * Browse the customer list.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Open a single customer.
     */
    public function view(User $user, Customer $customer): bool
    {
        return true;
    }

    /**
     * Add a customer.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Edit a customer's details.
     */
    public function update(User $user, Customer $customer): bool
    {
        return true;
    }

    /**
     * Archive a customer.
     */
    public function delete(User $user, Customer $customer): bool
    {
        return $user->isAdmin();
    }

    /**
     * Bring an archived customer back.
     */
    public function restore(User $user, Customer $customer): bool
    {
        return $user->isAdmin();
    }

    /**
     * Erase a customer for good.
     */
    public function forceDelete(User $user, Customer $customer): bool
    {
        return $user->isAdmin();
    }
}
