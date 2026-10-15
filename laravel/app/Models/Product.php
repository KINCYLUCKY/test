<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'image',
        'stock',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Limit the query to products that are available to buy.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeInStock(Builder $query): void
    {
        $query->where('stock', '>', 0);
    }

    /**
     * Limit the query to products whose name or description matches the term.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term): void {
            $query->where('name', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%");
        });
    }

    /**
     * Determine whether any units are left.
     */
    public function isOutOfStock(): bool
    {
        return $this->stock <= 0;
    }

    /**
     * Determine whether the stock level is worth warning the buyer about.
     */
    public function isLowStock(): bool
    {
        return $this->stock > 0 && $this->stock <= 3;
    }

    /**
     * Get the public URL of the product image, falling back to a placeholder.
     */
    public function imageUrl(): string
    {
        if ($this->image && file_exists(public_path('images/products/'.$this->image))) {
            return asset('images/products/'.$this->image);
        }

        if ($this->image && Storage::disk('public')->exists($this->imagePath($this->image))) {
            return asset('storage/'.$this->imagePath($this->image));
        }

        return asset('images/products/placeholder.svg');
    }

    /**
     * Build the storage path of an image file name.
     */
    public function imagePath(string $filename): string
    {
        return 'products/'.$filename;
    }

    /**
     * Delete the stored image when the product is deleted.
     */
    protected static function booted(): void
    {
        static::deleted(function (self $product): void {
            if ($product->image) {
                Storage::disk('public')->delete($product->imagePath($product->image));
            }
        });
    }
}
