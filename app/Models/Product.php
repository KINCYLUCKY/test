<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'sku',
    'name',
    'description',
    'category_id',
    'supplier_id',
    'buying_price',
    'selling_price',
    'stock_quantity',
    'reorder_level',
    'barcode',
    'image_path',
    'is_active',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * Cast database values to the types the rest of the app expects.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'buying_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'reorder_level' => 'integer',
            'is_active' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * The category this product is filed under. Optional, so it may be null.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * The supplier we normally buy this product from. Optional.
     *
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Every stock movement recorded against this product (the audit trail).
     *
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * The lines on past sales that included this product.
     *
     * @return HasMany<SaleItem, $this>
     */
    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    /**
     * Profit made on one unit: selling price minus buying price.
     */
    protected function margin(): Attribute
    {
        return Attribute::get(
            fn (): float => round((float) $this->selling_price - (float) $this->buying_price, 2)
        );
    }

    /**
     * Profit as a percentage of the buying price (the markup we add on cost).
     *
     * Returns 0 when the buying price is unknown or zero, to avoid dividing
     * by zero.
     */
    protected function marginPercentage(): Attribute
    {
        return Attribute::get(function (): float {
            $cost = (float) $this->buying_price;

            if ($cost <= 0) {
                return 0.0;
            }

            return round(($this->margin / $cost) * 100, 2);
        });
    }

    /**
     * Whether stock has dropped to (or below) the alert level.
     *
     * The product's own reorder level is normally the alert line, but the
     * shop-wide "low stock threshold" from the settings screen raises it: a
     * product that has never had a reorder level set still warns the owner
     * before the shelf is empty.
     */
    protected function isLowStock(): Attribute
    {
        return Attribute::get(
            fn (): bool => $this->stock_quantity <= $this->lowStockLevel()
        );
    }

    /**
     * Whether the last unit has gone.
     */
    protected function isOutOfStock(): Attribute
    {
        return Attribute::get(
            fn (): bool => $this->stock_quantity <= 0
        );
    }

    /**
     * The public URL of the product photo, or null when it has none.
     *
     * The file itself lives on the "public" disk (storage/app/public/products)
     * and is served through the storage symlink, so nothing is ever written
     * into the web root by hand.
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => $this->image_path
                ? Storage::disk('public')->url($this->image_path)
                : null
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Only products whose stock has reached their alert level.
     *
     * The alert level is the product's own reorder level, or the shop-wide low
     * stock threshold when that is higher. The comparison is written as a CASE
     * expression so the same SQL runs on MySQL and on SQLite: GREATEST() is
     * spelled differently on each.
     */
    #[Scope]
    protected function lowStock(Builder $query): void
    {
        $threshold = static::lowStockThreshold();

        $stock = $query->qualifyColumn('stock_quantity');
        $level = $query->qualifyColumn('reorder_level');

        $query->whereRaw(
            "{$stock} <= CASE WHEN {$level} > ? THEN {$level} ELSE ? END",
            [$threshold, $threshold],
        );
    }

    /**
     * Only products that are still on sale.
     *
     * Archived products should not appear in stock alerts or the catalogue.
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_active'), true);
    }

    /**
     * Narrow the catalogue to a name, internal code or barcode.
     *
     * Mirrors the customer and supplier searches, so the bulk delete tool can
     * filter every kind of record in the same way.
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.$term.'%';

        $query->where(function (Builder $query) use ($like): void {
            $query->where('name', 'like', $like)
                ->orWhere('sku', 'like', $like)
                ->orWhere('barcode', 'like', $like);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * The shop-wide low stock threshold from the settings screen.
     *
     * Zero when the shopkeeper has not set one, which leaves each product's
     * own reorder level in charge.
     */
    public static function lowStockThreshold(): int
    {
        return (int) Setting::get('low_stock_threshold', '0');
    }

    /**
     * The alert level for this product: its reorder level, raised to the
     * shop-wide threshold when that is higher.
     */
    public function lowStockLevel(): int
    {
        return max((int) $this->reorder_level, static::lowStockThreshold());
    }

    /**
     * The next free internal stock code, in the form PRD-0001.
     *
     * Soft deleted products are counted too, otherwise a deleted product's
     * code would be handed to a new product and the old paperwork would point
     * at the wrong item.
     *
     * The highest number is worked out in PHP rather than with an SQL MAX() so
     * that the same code runs on MySQL and on the SQLite database the tests
     * use (a CAST to a number is spelled differently on each).
     */
    public static function nextSku(): string
    {
        $highest = static::withTrashed()
            ->where('sku', 'like', 'PRD-%')
            ->pluck('sku')
            ->map(fn (string $sku): int => (int) Str::after($sku, 'PRD-'))
            ->max() ?? 0;

        return 'PRD-'.str_pad((string) ($highest + 1), 4, '0', STR_PAD_LEFT);
    }
}
