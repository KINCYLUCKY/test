<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Feeds the searchable product box on the stock form.
 *
 * It answers at /api/products/search but lives in the web routes on purpose,
 * so the shopkeeper's normal login (a session cookie) already protects it and
 * no API token is needed for an internal screen.
 */
class ProductSearchController extends Controller
{
    /**
     * The most matches returned in one go. Enough to fill the dropdown
     * without shipping the whole catalogue to the browser.
     */
    private const LIMIT = 20;

    /**
     * Search the catalogue by name, SKU or barcode.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $term = trim((string) $request->input('q', ''));

        $products = Product::query()
            // Only products still on sale can receive stock.
            ->active()
            ->when($term !== '', function (Builder $query) use ($term): void {
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('name', 'like', "%{$term}%")
                        ->orWhere('sku', 'like', "%{$term}%")
                        ->orWhere('barcode', 'like', "%{$term}%");
                });
            })
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get(['id', 'name', 'sku', 'stock_quantity', 'selling_price']);

        return response()->json([
            'results' => $products->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'stock_quantity' => $product->stock_quantity,
                'selling_price' => (float) $product->selling_price,
                'price' => format_ksh($product->selling_price),
            ])->all(),
        ]);
    }
}
