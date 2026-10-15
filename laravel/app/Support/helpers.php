<?php

use App\Models\Order;

if (! function_exists('format_price')) {
    /**
     * Format an amount in Kenyan Shillings: 85000 => "KSh 85,000".
     */
    function format_price(float|int|string $amount): string
    {
        return 'KSh '.number_format((float) $amount, 0);
    }
}

if (! function_exists('order_status_class')) {
    /**
     * Get the CSS modifier used for an order status badge.
     */
    function order_status_class(string $status): string
    {
        return match ($status) {
            Order::STATUS_PROCESSING => 'status-processing',
            Order::STATUS_SHIPPED => 'status-shipped',
            Order::STATUS_COMPLETED => 'status-completed',
            Order::STATUS_CANCELLED => 'status-cancelled',
            default => 'status-pending',
        };
    }
}
