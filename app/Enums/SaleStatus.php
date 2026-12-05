<?php

namespace App\Enums;

/**
 * The lifecycle of a sale.
 */
enum SaleStatus: string
{
    case Completed = 'completed';
    case Pending = 'pending';
    case Cancelled = 'cancelled';

    /**
     * Human-readable name shown in the UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::Completed => 'Completed',
            self::Pending => 'Pending',
            self::Cancelled => 'Cancelled',
        };
    }
}
