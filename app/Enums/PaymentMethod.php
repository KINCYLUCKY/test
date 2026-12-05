<?php

namespace App\Enums;

/**
 * How a customer paid.
 *
 * "Credit" means the sale was put on account and a debt was raised.
 */
enum PaymentMethod: string
{
    case Cash = 'cash';
    case Mpesa = 'mpesa';
    case Credit = 'credit';

    /**
     * Human-readable name shown in the UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Mpesa => 'M-Pesa',
            self::Credit => 'Credit',
        };
    }
}
