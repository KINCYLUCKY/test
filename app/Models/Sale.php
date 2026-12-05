<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use Database\Factories\SaleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'invoice_number',
    'customer_id',
    'user_id',
    'subtotal',
    'discount',
    'vat_amount',
    'total',
    'payment_method',
    'amount_paid',
    'change_given',
    'status',
    'notes',
])]
class Sale extends Model
{
    /** @use HasFactory<SaleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'change_given' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'status' => SaleStatus::class,
        ];
    }

    /**
     * The customer who bought, or null for a walk-in sale.
     *
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * The member of staff who served the sale.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The products included in this sale.
     *
     * Sale -> sale_items is a one-to-many that cascades on delete, so the
     * lines never outlive their sale.
     *
     * @return HasMany<SaleItem, $this>
     */
    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * The debt raised when this sale was made on credit, if any.
     *
     * @return HasOne<Debt, $this>
     */
    public function debt(): HasOne
    {
        return $this->hasOne(Debt::class);
    }

    /**
     * Sales recorded since the start of today.
     *
     * created_at can never be in the future, so comparing against the start
     * of the day is enough and lets MySQL use the created_at index. The column
     * is qualified so the scope survives a join (the profit queries join
     * sale_items on, and both tables have a created_at).
     */
    #[Scope]
    protected function today(Builder $query): void
    {
        $query->where($query->qualifyColumn('created_at'), '>=', today()->startOfDay());
    }

    /**
     * Sales that count towards revenue: everything except cancelled ones.
     *
     * A cancelled sale must never inflate today's takings, the profit figures
     * or the charts.
     */
    #[Scope]
    protected function notCancelled(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), '!=', SaleStatus::Cancelled);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Whether this sale has been cancelled.
     *
     * A cancelled sale keeps its record for the books but no longer counts and
     * its stock has been returned to the shelf.
     */
    public function isCancelled(): bool
    {
        return $this->status === SaleStatus::Cancelled;
    }

    /**
     * The next invoice number for today, in the form INV-20261015-0001.
     *
     * The sequence restarts each day and counts every sale already written
     * with today's date, cancelled ones included, so a number is never handed
     * out twice. The loop is a backstop for two tills racing in the same
     * second: the unique index would reject a duplicate anyway, but the free
     * number is simply taken instead of failing the sale.
     */
    public static function nextInvoiceNumber(): string
    {
        $prefix = 'INV-'.now()->format('Ymd').'-';
        $sequence = static::query()->where('invoice_number', 'like', $prefix.'%')->count() + 1;

        do {
            $number = $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $sequence++;
        } while (static::query()->where('invoice_number', $number)->exists());

        return $number;
    }
}
