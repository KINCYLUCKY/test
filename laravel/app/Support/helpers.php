<?php

if (! function_exists('format_ksh')) {
    /**
     * Format an amount in Kenyan Shillings, e.g. 1250 => "KSh 1,250.00".
     *
     * All money in Balsheet is stored as a decimal and rendered with two
     * decimal places so receipts and reports always line up.
     */
    function format_ksh(float|int|string $amount): string
    {
        return 'KSh '.number_format((float) $amount, 2);
    }
}
