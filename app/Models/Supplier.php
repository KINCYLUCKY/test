<?php

namespace App\Models;

use App\Enums\StockMovementType;
use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'phone', 'email', 'address', 'notes'])]
class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use HasFactory;

    /**
     * One supplier provides many products.
     *
     * Suppliers -> products is a one-to-many: each product points at a single
     * "usual" supplier through products.supplier_id. A product keeps its
     * history if the supplier is removed (supplier_id becomes null).
     *
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Narrow the supplier list to a name, phone number or email.
     *
     * Mirrors the customer search so both books behave the same way.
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
                ->orWhere('phone', 'like', $like)
                ->orWhere('email', 'like', $like);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * The value of everything bought in from this supplier so far.
     *
     * Only "stock in" movements count: a sale, a write-off or a correction is
     * not a purchase. The product's current buying price is used, because the
     * ledger does not store a cost snapshot per delivery.
     */
    public function purchasesValue(): float
    {
        return (float) StockMovement::query()
            ->join('products', 'products.id', '=', 'stock_movements.product_id')
            ->where('stock_movements.type', StockMovementType::In->value)
            ->where('products.supplier_id', $this->id)
            ->selectRaw('COALESCE(SUM(stock_movements.quantity * products.buying_price), 0) as value')
            ->value('value');
    }
}
