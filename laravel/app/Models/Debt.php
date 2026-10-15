<?php

namespace App\Models;

use App\Enums\DebtStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'customer_id',
    'sale_id',
    'original_amount',
    'amount_paid',
    'balance',
    'due_date',
    'status',
])]
class Debt extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'original_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'balance' => 'decimal:2',
            'due_date' => 'date',
            'status' => DebtStatus::class,
        ];
    }

    /**
     * The customer who owes the money.
     *
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * The credit sale that created this debt, if it is still on record.
     *
     * @return BelongsTo<Sale, $this>
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /**
     * The payments made against this debt.
     *
     * @return HasMany<DebtPayment, $this>
     */
    public function debtPayments(): HasMany
    {
        return $this->hasMany(DebtPayment::class);
    }

    /**
     * Debts that still have money owing: both unpaid and part-paid.
     *
     * This is what the debts screen and the aging report build on, so a
     * part-paid debt stays visible until it is cleared.
     */
    #[Scope]
    protected function unpaid(Builder $query): void
    {
        $query->whereIn('status', [DebtStatus::Unpaid, DebtStatus::Partial]);
    }
}
