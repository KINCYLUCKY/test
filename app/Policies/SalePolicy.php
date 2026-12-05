<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;

/**
 * Who may do what with a sale.
 *
 * Staff take sales all day, so everyone may ring one up and look at the
 * history. Only an administrator may cancel one, because cancelling puts stock
 * back and wipes out a debt.
 *
 * Laravel finds this policy automatically for App\Models\Sale.
 */
class SalePolicy
{
    /**
     * Browse the sales history.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Open a single sale.
     */
    public function view(User $user, Sale $sale): bool
    {
        return true;
    }

    /**
     * Ring up a sale.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Cancel a sale, returning stock and undoing any debt.
     */
    public function cancel(User $user, Sale $sale): bool
    {
        return $user->isAdmin() && ! $sale->isCancelled();
    }
}
