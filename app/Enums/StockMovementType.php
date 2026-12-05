<?php

namespace App\Enums;

/**
 * Why a stock movement was recorded.
 */
enum StockMovementType: string
{
    case In = 'in';
    case Out = 'out';
    case Adjustment = 'adjustment';
    case Sale = 'sale';
    case Return = 'return';

    /**
     * Human-readable name shown in the UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::In => 'Stock in',
            self::Out => 'Stock out',
            self::Adjustment => 'Adjustment',
            self::Sale => 'Sale',
            self::Return => 'Return',
        };
    }

    /**
     * A one-line explanation for the stock form's choice cards.
     */
    public function description(): string
    {
        return match ($this) {
            self::In => 'Stock arriving, such as a delivery.',
            self::Out => 'Stock leaving by hand, such as damage.',
            self::Adjustment => 'Correct the level after a stocktake.',
            self::Sale => 'Sold at the till.',
            self::Return => 'Brought back by a customer.',
        };
    }

    /**
     * The types a shopkeeper can record by hand on the stock form.
     *
     * "Sale" is written by the till and "Return" by a later phase, so neither
     * is offered here and neither can be posted through the form.
     *
     * @return array<int, self>
     */
    public static function manual(): array
    {
        return [self::In, self::Out, self::Adjustment];
    }

    /**
     * Whether a movement of this type takes stock off the shelf.
     *
     * Used when the ledger works out the sign to print next to a quantity.
     * An adjustment is not listed because its quantity is already signed.
     */
    public function reducesStock(): bool
    {
        return match ($this) {
            self::Out, self::Sale => true,
            default => false,
        };
    }
}
