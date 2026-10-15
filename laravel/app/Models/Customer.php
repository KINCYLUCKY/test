<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'phone', 'email', 'address', 'credit_balance', 'notes'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credit_balance' => 'decimal:2',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * Every sale made to this customer.
     *
     * @return HasMany<Sale, $this>
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * Every debt this customer has run up, paid or not.
     *
     * @return HasMany<Debt, $this>
     */
    public function debts(): HasMany
    {
        return $this->hasMany(Debt::class);
    }

    /**
     * Payments this customer has made, reached through their debts.
     *
     * hasManyThrough: a customer has many payments via the debts in between,
     * which saves writing a join each time we need a payment history.
     *
     * @return HasManyThrough<DebtPayment, Debt, $this>
     */
    public function debtPayments(): HasManyThrough
    {
        return $this->hasManyThrough(DebtPayment::class, Debt::class);
    }
}
