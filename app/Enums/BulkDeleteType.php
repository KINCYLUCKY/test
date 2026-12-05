<?php

namespace App\Enums;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;

/**
 * The kinds of record the bulk delete tool on the settings screen can tidy up.
 *
 * Sales, stock movements and debts are deliberately missing: they are the
 * shop's history, and erasing them would make yesterday's reports lie. What is
 * left are the three books a shopkeeper keeps by hand, each with its own rules
 * about when a record may be removed.
 */
enum BulkDeleteType: string
{
    case Products = 'products';
    case Customers = 'customers';
    case Suppliers = 'suppliers';

    /**
     * Human-readable name shown in the UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::Products => 'Products',
            self::Customers => 'Customers',
            self::Suppliers => 'Suppliers',
        };
    }

    /**
     * The Eloquent model this type deletes.
     *
     * @return class-string<Model>
     */
    public function model(): string
    {
        return match ($this) {
            self::Products => Product::class,
            self::Customers => Customer::class,
            self::Suppliers => Supplier::class,
        };
    }

    /**
     * What actually happens when a record of this type is removed, phrased for
     * the flash message. Products and customers are only soft deleted, so past
     * receipts keep pointing at a real row.
     */
    public function verb(): string
    {
        return match ($this) {
            self::Products => 'moved to the trash',
            self::Customers => 'archived',
            self::Suppliers => 'removed',
        };
    }

    /**
     * Why this record may not be removed, or null when it is safe to delete.
     *
     * Mirrors the rule the single-record delete already follows: a customer who
     * still owes money and a supplier still attached to products are held back
     * rather than forced.
     */
    public function blockReason(Model $record): ?string
    {
        return match ($this) {
            self::Customers => $record->owesMoney()
                ? 'still owes '.format_ksh($record->credit_balance)
                : null,
            self::Suppliers => $record->products()->exists()
                ? 'still supplies products'
                : null,
            self::Products => null,
        };
    }
}
