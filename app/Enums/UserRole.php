<?php

namespace App\Enums;

/**
 * The roles a Balsheet user may hold.
 *
 * Administrators manage the whole shop (prices, deletes, settings), while
 * staff are limited to day-to-day selling and stock recording.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Staff = 'staff';

    /**
     * Human-readable name shown on badges and in the user interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Staff => 'Staff',
        };
    }
}
