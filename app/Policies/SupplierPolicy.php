<?php

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;

/**
 * Who may do what with a supplier.
 *
 * Suppliers are back-office records: the prices and contacts the shop buys
 * from. They are managed by an administrator, so every ability here is
 * administrator-only. This is checked twice over - the "admin" middleware
 * guards the routes and these methods guard the actions - so the rule holds
 * even if a route is ever moved out of that group.
 *
 * Laravel finds this policy automatically for App\Models\Supplier.
 */
class SupplierPolicy
{
    /**
     * Browse the supplier list.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Open a single supplier.
     */
    public function view(User $user, Supplier $supplier): bool
    {
        return $user->isAdmin();
    }

    /**
     * Add a supplier.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Edit a supplier's details.
     */
    public function update(User $user, Supplier $supplier): bool
    {
        return $user->isAdmin();
    }

    /**
     * Remove a supplier that no longer supplies anything.
     */
    public function delete(User $user, Supplier $supplier): bool
    {
        return $user->isAdmin();
    }

    /**
     * There is no trash for suppliers: they are either supplied by products or
     * they are not, so restore never applies.
     */
    public function restore(User $user, Supplier $supplier): bool
    {
        return false;
    }

    /**
     * Erasing a supplier for good would null every product that points at it,
     * so it is not offered.
     */
    public function forceDelete(User $user, Supplier $supplier): bool
    {
        return false;
    }
}
