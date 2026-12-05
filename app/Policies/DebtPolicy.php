<?php

namespace App\Policies;

use App\Models\Debt;
use App\Models\User;

/**
 * Who may do what with a debt.
 *
 * Everyone on the till can look at the debts and take a payment; that is how a
 * shop actually runs. Nothing here lets anyone write a debt off or delete it:
 * the only way a debt leaves the books is by being paid, so the record of what
 * was owed stays honest.
 *
 * Laravel finds this policy automatically for App\Models\Debt.
 */
class DebtPolicy
{
    /**
     * Browse the debts.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Open a single debt.
     */
    public function view(User $user, Debt $debt): bool
    {
        return true;
    }

    /**
     * Record a payment against a debt.
     */
    public function recordPayment(User $user, Debt $debt): bool
    {
        return true;
    }
}
