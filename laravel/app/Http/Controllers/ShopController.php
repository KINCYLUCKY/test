<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    /**
     * Show the landing page with featured products and categories.
     */
    public function home(): View
    {
        return view('shop.home', [
            'categories' => Category::query()->orderBy('name')->get(),
            'featuredProducts' => Product::query()
                ->with('category')
                ->inStock()
                ->latest()
                ->take(8)
                ->get(),
            'latestProducts' => Product::query()
                ->with('category')
                ->inStock()
                ->latest()
                ->take(4)
                ->get(),
        ]);
    }

    /**
     * Show the product listing with search, category and sorting filters.
     */
    public function index(Request $request): View
    {
        $search = (string) $request->query('search', '');
        $sort = (string) $request->query('sort', 'latest');

        $query = Product::query()->with('category')->search($search);

        $category = null;

        if ($request->filled('category')) {
            $category = Category::query()->find($request->integer('category'));
            $query->where('category_id', $category?->id);
        }

        match ($sort) {
            'price_low' => $query->orderBy('price'),
            'price_high' => $query->orderByDesc('price'),
            'name' => $query->orderBy('name'),
            default => $query->latest(),
        };

        return view('shop.index', [
            'products' => $query->paginate(12)->withQueryString(),
            'categories' => Category::query()->orderBy('name')->get(),
            'activeCategory' => $category,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    /**
     * Show a single product.
     */
    public function show(Product $product): View
    {
        $product->load('category');

        return view('shop.show', [
            'product' => $product,
            'relatedProducts' => Product::query()
                ->with('category')
                ->inStock()
                ->where('category_id', $product->category_id)
                ->whereKeyNot($product->id)
                ->take(4)
                ->get(),
        ]);
    }
}
