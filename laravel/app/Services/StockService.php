<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The single place where a product's stock level is allowed to change.
 *
 * Every screen that touches stock — the stock form now, the till in a later
 * phase — goes through move(). That guarantees the promise of the stock
 * module: no stock ever changes without a logged movement to explain it.
 */
class StockService
{
    /**
     * Apply a movement to a product and write it into the ledger.
     *
     * The whole thing runs inside a database transaction and locks the
     * product row while it works, so two people recording a movement at the
     * same moment cannot both read the same stock level and overwrite each
     * other.
     *
     * $qty is the quantity the shopkeeper typed. For "in" and "out" it is a
     * positive number and the type gives it its direction. For "adjustment" it
     * is already the signed change (negative removes stock).
     *
     * Returns the movement that was written, or null when the movement would
     * change nothing (for example "adjust to the level it is already at").
     *
     * @throws ValidationException when the movement would take stock below zero
     */
    public function move(
        Product $product,
        StockMovementType|string $type,
        int $qty,
        ?string $reason = null,
        ?int $userId = null,
        ?string $reference = null,
    ): ?StockMovement {
        $type = $type instanceof StockMovementType ? $type : StockMovementType::from($type);

        return DB::transaction(function () use ($product, $type, $qty, $reason, $userId, $reference): ?StockMovement {
            // Re-read the product with a lock. The model handed in may be
            // stale, and another sale could have moved the stock since.
            $locked = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $delta = $this->delta($type, $qty);
            $resulting = $locked->stock_quantity + $delta;

            if ($resulting < 0) {
                throw ValidationException::withMessages([
                    'quantity' => $type === StockMovementType::Out
                        ? "Only {$locked->stock_quantity} {$locked->name} are in stock, so you cannot take out {$qty}."
                        : "That adjustment would leave {$resulting} {$locked->name} in stock, which is not possible.",
                ]);
            }

            // Nothing moved (an adjustment to the current level), so there is
            // no change to record.
            if ($delta === 0) {
                return null;
            }

            $locked->update(['stock_quantity' => $locked->stock_quantity + $delta]);

            $movement = $locked->stockMovements()->create([
                'type' => $type,
                // "In" and "out" keep the quantity positive and let the type
                // carry the direction; an adjustment stores its signed change.
                'quantity' => $type === StockMovementType::Adjustment ? $delta : abs($qty),
                'reason' => $reason,
                'user_id' => $userId ?? Auth::id(),
                'reference' => $reference,
            ]);

            // Keep the caller's model in step with what was just saved, so a
            // view can print the new level without another query.
            $product->setAttribute('stock_quantity', $locked->stock_quantity);

            return $movement;
        });
    }

    /**
     * How a movement changes the stock level, as a signed number.
     */
    private function delta(StockMovementType $type, int $qty): int
    {
        return match ($type) {
            // A return puts stock back on the shelf, so it adds.
            StockMovementType::In, StockMovementType::Return => abs($qty),
            StockMovementType::Out, StockMovementType::Sale => -abs($qty),
            // An adjustment is already signed by the shopkeeper.
            StockMovementType::Adjustment => $qty,
        };
    }
}
