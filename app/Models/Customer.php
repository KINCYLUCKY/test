<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Narrow the customer list to a name, phone number or email.
     *
     * The term is wrapped in wildcards and matched against three columns, so
     * the shopkeeper can type a first name or part of a phone number.
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.$term.'%';

        $query->where(function (Builder $query) use ($like): void {
            $query->where('name', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('email', 'like', $like);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Whether this customer still owes the shop money.
     *
     * Drives the red credit badge on the customer list.
     */
    public function owesMoney(): bool
    {
        return (float) $this->credit_balance > 0;
    }

    /**
     * Everything this customer has bought, cancelled sales left out.
     */
    public function totalSpent(): float
    {
        return (float) $this->sales()->notCancelled()->sum('total');
    }

    /**
     * What this customer still owes across every unsettled debt.
     */
    public function outstanding(): float
    {
        return (float) $this->debts()->unpaid()->sum('balance');
    }

    /**
     * The phone number in the +254 form an SMS app expects.
     *
     * The shop records numbers locally (0712 345 678 and so on), but a link
     * that opens the phone's messaging app has to carry the country code.
     */
    public function smsPhone(): string
    {
        $digits = (string) preg_replace('/\D+/', '', (string) $this->phone);

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '+254'.substr($digits, 1);
        }

        if (str_starts_with($digits, '254')) {
            return '+'.$digits;
        }

        return '+254'.$digits;
    }

    /**
     * A ready-to-send SMS link reminding the customer what they owe.
     *
     * No gateway is involved: tapping the link opens the shopkeeper's own
     * messaging app with the number and text already filled in.
     */
    public function smsReminderUrl(string $businessName): string
    {
        $body = sprintf(
            'Hello %s, you have an outstanding balance of %s at %s. Kindly settle it at your earliest convenience. Thank you.',
            $this->name,
            format_ksh($this->credit_balance),
            $businessName,
        );

        return 'sms:'.$this->smsPhone().'?body='.rawurlencode($body);
    }
}
