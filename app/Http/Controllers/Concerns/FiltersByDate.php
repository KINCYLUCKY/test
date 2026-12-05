<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Carbon;

/**
 * Tidies a date coming from a query string.
 *
 * Every listing that filters on a date range ("from" and "to" boxes) needs the
 * same guard: keep a plain Y-m-d, drop anything else rather than handing it to
 * the date parser and risking a 500 from a tampered address bar.
 */
trait FiltersByDate
{
    /**
     * A Y-m-d date from the query string, or an empty string.
     */
    protected function dateOrBlank(mixed $value): string
    {
        $value = trim((string) $value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return '';
        }

        return Carbon::hasFormat($value, 'Y-m-d') ? $value : '';
    }
}
