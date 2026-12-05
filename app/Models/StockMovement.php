<?php

namespace App\Models;

use App\Enums\StockMovementType;
use Database\Factories\StockMovementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'type', 'quantity', 'reason', 'user_id', 'reference'])]
class StockMovement extends Model
{
    /** @use HasFactory<StockMovementFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'quantity' => 'integer',
        ];
    }

    /**
     * The product whose stock changed.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * The staff member who recorded the movement.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The quantity as a signed change: positive adds stock, negative removes it.
     *
     * Most rows store a positive number and let the type decide the direction,
     * so that "40 in" and "40 out" read the same in the database. An
     * adjustment is the exception: it stores the change itself, minus sign and
     * all, because a correction can go either way. This method hides that
     * difference from every screen that prints a quantity.
     */
    public function signedQuantity(): int
    {
        if ($this->type === StockMovementType::Adjustment) {
            return $this->quantity;
        }

        return $this->type->reducesStock()
            ? -abs($this->quantity)
            : abs($this->quantity);
    }
}
