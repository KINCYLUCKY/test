<?php

namespace App\Models;

use App\Enums\DebtStatus;
use Database\Factories\DebtFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
    /** @use HasFactory<DebtFactory> */
    use HasFactory;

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

    /**
     * Debts that are past their due date and still owe money.
     *
     * A debt with no due date is never counted as overdue.
     */
    #[Scope]
    protected function overdue(Builder $query): void
    {
        $query->unpaid()
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today());
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * How many days old this debt is, counted from the day it was raised.
     */
    public function ageInDays(): int
    {
        return (int) abs($this->created_at->startOfDay()->diffInDays(today()));
    }

    /**
     * Which aging bucket this debt falls into.
     *
     * The buckets are the ones the shopkeeper thinks in: a month, two months,
     * three months, then anything older.
     */
    public function agingBucket(): string
    {
        $days = $this->ageInDays();

        return match (true) {
            $days <= 30 => 'current',
            $days <= 60 => 'days_31_60',
            $days <= 90 => 'days_61_90',
            default => 'over_90',
        };
    }

    /**
     * Whether this debt has passed its due date without being cleared.
     */
    public function isOverdue(): bool
    {
        return $this->status !== DebtStatus::Paid
            && $this->due_date !== null
            && $this->due_date->isPast();
    }
}
