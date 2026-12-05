<?php

namespace App\Services;

use App\Enums\DebtStatus;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records money paid back against a debt.
 *
 * A payment touches three things at once - the payment row, the debt's running
 * totals and the customer's overall balance - so it all happens inside one
 * transaction. If anything fails, none of it is written and the shopkeeper is
 * told what went wrong.
 */
class DebtService
{
    /**
     * Take a payment against a debt.
     *
     * $data is the validated form payload: the amount, the method it came in by
     * and an optional note. The amount can never be more than what is still
     * owed, and the debt closes itself the moment the balance reaches zero.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException when the payment cannot be taken
     */
    public function recordPayment(Debt $debt, array $data, User $user): DebtPayment
    {
        return DB::transaction(function () use ($debt, $data, $user): DebtPayment {
            // Lock the row so two cashiers cannot both read the same balance
            // and each take the last payment.
            $debt = Debt::query()->whereKey($debt->getKey())->lockForUpdate()->firstOrFail();

            if ($debt->status === DebtStatus::Paid) {
                throw ValidationException::withMessages([
                    'amount' => 'That debt has already been paid in full.',
                ]);
            }

            $amount = round((float) $data['amount'], 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Enter the amount that was paid.',
                ]);
            }

            if ($amount > (float) $debt->balance) {
                throw ValidationException::withMessages([
                    'amount' => 'That is more than the '.format_ksh($debt->balance).' still owed.',
                ]);
            }

            $payment = $debt->debtPayments()->create([
                'amount' => $amount,
                'payment_method' => PaymentMethod::from($data['payment_method']),
                'user_id' => $user->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $paid = round((float) $debt->amount_paid + $amount, 2);
            $balance = max(round((float) $debt->balance - $amount, 2), 0);

            $debt->update([
                'amount_paid' => $paid,
                'balance' => $balance,
                'status' => match (true) {
                    $balance <= 0 => DebtStatus::Paid,
                    $paid > 0 => DebtStatus::Partial,
                    default => DebtStatus::Unpaid,
                },
            ]);

            // The customer owes that much less overall. withTrashed() so a
            // payment still settles the balance of a customer since archived.
            Customer::withTrashed()
                ->whereKey($debt->customer_id)
                ->decrement('credit_balance', $amount);

            return $payment;
        });
    }
}
