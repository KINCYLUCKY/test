<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    /**
     * List products with a category filter and search box.
     */
    public function index(Request $request): View
    {
        $search = (string) $request->query('search', '');

        $products = Product::query()
            ->with('category')
            ->search($search)
            ->when($request->filled('category'), fn ($query) => $query->where(
                'category_id',
                $request->integer('category'),
            ))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::query()->orderBy('name')->get(),
            'search' => $search,
            'activeCategory' => $request->integer('category') ?: null,
        ]);
    }

    /**
     * Show the form for creating a product.
     */
    public function create(): View
    {
        return view('admin.products.create', [
            'product' => new Product(['stock' => 0, 'price' => 0]),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Store a new product.
     */
    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image'] = basename($request->file('image')->store('products', 'public'));
        }

        Product::create($data);

        return redirect()->route('admin.products.index')
            ->with('toast', ['type' => 'success', 'message' => 'Product created successfully.']);
    }

    /**
     * Show the form for editing a product.
     */
    public function edit(Product $product): View
    {
        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Update an existing product.
     */
    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            if ($product->image && ! str_starts_with(basename((string) $product->image), 'seed-')) {
                Storage::disk('public')->delete($product->imagePath($product->image));
            }

            $data['image'] = basename($request->file('image')->store('products', 'public'));
        } elseif ($request->boolean('remove_image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->imagePath($product->image));
            }

            $data['image'] = null;
        }

        $product->update($data);

        return redirect()->route('admin.products.index')
            ->with('toast', ['type' => 'success', 'message' => 'Product updated successfully.']);
    }

    /**
     * Delete a product.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('toast', ['type' => 'success', 'message' => 'Product deleted successfully.']);
    }
}
