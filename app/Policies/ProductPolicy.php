<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/**
 * Who may do what with a product.
 *
 * Staff run the catalogue - they can browse, add and edit - but only an
 * administrator may take a product out of the catalogue or put it back.
 *
 * The "staff cannot change prices" rule is not here: a policy cannot see what
 * the submitted values were. It is enforced in UpdateProductRequest, which
 * compares the posted prices with the ones already saved, and the form sends
 * the price boxes read only for staff as a first line of defence.
 *
 * Laravel finds this policy automatically for App\Models\Product, so there is
 * nothing to register.
 */
class ProductPolicy
{
    /**
     * Browse the catalogue.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Open a single product.
     */
    public function view(User $user, Product $product): bool
    {
        return true;
    }

    /**
     * Add a product to the catalogue.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Edit a product.
     */
    public function update(User $user, Product $product): bool
    {
        return true;
    }

    /**
     * Activate or deactivate a batch of products.
     */
    public function updateAny(User $user): bool
    {
        return true;
    }

    /**
     * Move a product to the trash.
     */
    public function delete(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }

    /**
     * Move a batch of products to the trash.
     */
    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Bring a product back out of the trash.
     */
    public function restore(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }

    /**
     * Erase a product for good.
     *
     * Only an administrator, and it will still fail at the database level if
     * the product appears on a past sale - history is never rewritten.
     */
    public function forceDelete(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }
}
