<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Milon\Barcode\Facades\DNS1DFacade;
use Milon\Barcode\Facades\DNS2DFacade;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    /**
     * Rows per page in the catalogue.
     */
    private const PER_PAGE = 15;

    /**
     * How many stock movements and past sale lines the product page shows.
     */
    private const HISTORY_LIMIT = 20;

    private const SALES_LIMIT = 10;

    /**
     * Listing the catalogue.
     *
     * Every filter lives in the query string so a filtered view can be
     * bookmarked, shared or turned straight into a CSV export.
     */
    public function index(Request $request): View
    {
        $products = $this->applySort($this->filteredQuery($request), $request)
            // Eager loaded because every row prints its category and supplier:
            // without this the table would fire two queries per product.
            ->with(['category', 'supplier'])
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => $this->categories(),
            'suppliers' => $this->suppliers(),
            'filters' => $this->filters($request),
            'sort' => $this->sortColumn($request),
            'direction' => $this->sortDirection($request),
        ]);
    }

    /**
     * The "add a product" form.
     */
    public function create(): View
    {
        return view('products.create', [
            'product' => new Product([
                'stock_quantity' => 0,
                // The shopkeeper can set the usual reorder level once, on the
                // settings screen, instead of typing it on every product.
                'reorder_level' => (int) Setting::get('default_reorder_level', '5'),
                'is_active' => true,
            ]),
            'categories' => $this->categories(),
            'suppliers' => $this->suppliers(),
        ]);
    }

    /**
     * Save a new product.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $attributes['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $attributes['image_path'] = $request->file('image')->store('products', 'public');
        }

        $product = Product::create($attributes);

        // Opening stock is written as a movement so the audit trail on the
        // product page tells the whole story from the first day, instead of
        // starting with a quantity that appeared from nowhere.
        if ($product->stock_quantity > 0) {
            StockMovement::create([
                'product_id' => $product->id,
                'type' => StockMovementType::In,
                'quantity' => $product->stock_quantity,
                'reason' => 'Opening stock',
                'user_id' => $request->user()->id,
            ]);
        }

        return redirect()
            ->route('products.show', $product)
            ->with('status', $product->name.' was added to the catalogue.');
    }

    /**
     * One product, with its history.
     */
    public function show(Product $product): View
    {
        $product->load(['category', 'supplier']);

        return view('products.show', [
            'product' => $product,
            'stockMovements' => $product->stockMovements()
                ->with('user')
                ->latest()
                ->limit(self::HISTORY_LIMIT)
                ->get(),
            'saleItems' => $product->saleItems()
                ->with('sale.customer')
                ->latest()
                ->limit(self::SALES_LIMIT)
                ->get(),
        ]);
    }

    /**
     * The "edit a product" form.
     */
    public function edit(Product $product): View
    {
        return view('products.edit', [
            'product' => $product,
            'categories' => $this->categories(),
            'suppliers' => $this->suppliers(),
        ]);
    }

    /**
     * Save changes to a product.
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $attributes = $request->validated();
        $attributes['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            // Replace the old photo rather than leaving it behind on disk.
            $this->deleteImage($product);
            $attributes['image_path'] = $request->file('image')->store('products', 'public');
        }

        $product->update($attributes);

        return redirect()
            ->route('products.show', $product)
            ->with('status', $product->name.' was updated.');
    }

    /**
     * Move a product to the trash. Administrators only.
     *
     * The row is only soft deleted: past sales and stock movements keep
     * pointing at a real product, so old receipts never change.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('status', $product->name.' was moved to the trash.');
    }

    /**
     * Bring a product back out of the trash. Administrators only.
     */
    public function restore(Product $product): RedirectResponse
    {
        $this->authorize('restore', $product);

        $product->restore();

        return back()->with('status', $product->name.' was restored to the catalogue.');
    }

    /**
     * Switch a single product on or off.
     */
    public function toggleActive(Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $product->update(['is_active' => ! $product->is_active]);

        return back()->with(
            'status',
            $product->name.' is now '.($product->is_active ? 'active' : 'inactive').'.'
        );
    }

    /**
     * Activate, deactivate or trash the ticked products.
     */
    public function bulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', Rule::in(['activate', 'deactivate', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Tick at least one product first.',
            'ids.min' => 'Tick at least one product first.',
        ]);

        // Only products still in the catalogue can be acted on; anything in
        // the trash is restored one at a time instead.
        $ids = Product::query()->whereIn('id', $validated['ids'])->pluck('id');

        if ($ids->isEmpty()) {
            return back()->with('status', 'Nothing to change.');
        }

        if ($validated['action'] === 'delete') {
            $this->authorize('deleteAny', Product::class);

            $affected = Product::query()->whereIn('id', $ids)->delete();

            return back()->with('status', $this->plural($affected, 'product').' moved to the trash.');
        }

        $this->authorize('updateAny', Product::class);

        $active = $validated['action'] === 'activate';

        $affected = Product::query()->whereIn('id', $ids)->update(['is_active' => $active]);

        return back()->with(
            'status',
            $this->plural($affected, 'product').' '.($active ? 'activated' : 'deactivated').'.'
        );
    }

    /**
     * The printable barcode for a product, as an SVG.
     *
     * Served as its own response rather than inlined in the page so the browser
     * caches it and the product page stays small.
     */
    public function barcode(Product $product): Response
    {
        $code = $this->barcodeValue($product);

        return $this->svgResponse(
            DNS1DFacade::getBarcodeSVG($code, 'C128', 2, 50, 'black', true, true)
        );
    }

    /**
     * The QR code for a product, as an SVG.
     */
    public function qrcode(Product $product): Response
    {
        return $this->svgResponse(
            DNS2DFacade::getBarcodeSVG($this->barcodeValue($product), 'QRCODE', 3, 3, 'black')
        );
    }

    /**
     * Download the filtered catalogue as a spreadsheet-friendly CSV.
     *
     * The same filters as the index page apply, so "export what I am looking
     * at" simply works.
     */
    public function export(Request $request): StreamedResponse
    {
        $products = $this->applySort($this->filteredQuery($request), $request)
            ->with(['category', 'supplier'])
            ->get();

        $filename = 'balsheet-products-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($products): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            // Money is written as a plain number so a spreadsheet can total it.
            $this->writeCsvRow($handle, [
                'SKU', 'Name', 'Category', 'Supplier', 'Buying price', 'Selling price',
                'Margin', 'Margin %', 'Stock', 'Reorder level', 'Barcode', 'Active',
            ]);

            foreach ($products as $product) {
                $this->writeCsvRow($handle, [
                    $product->sku,
                    $product->name,
                    $product->category?->name ?? 'Uncategorised',
                    $product->supplier?->name ?? '',
                    number_format((float) $product->buying_price, 2, '.', ''),
                    number_format((float) $product->selling_price, 2, '.', ''),
                    number_format($product->margin, 2, '.', ''),
                    number_format($product->margin_percentage, 2, '.', ''),
                    $product->stock_quantity,
                    $product->reorder_level,
                    $product->barcode ?? '',
                    $product->is_active ? 'Yes' : 'No',
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /*
    |--------------------------------------------------------------------------
    | Query building
    |--------------------------------------------------------------------------
    */

    /**
     * The catalogue query with the shopkeeper's filters applied.
     *
     * Shared by the index page and the CSV export so the two can never
     * disagree about what "the filtered products" means.
     *
     * @return Builder<Product>
     */
    private function filteredQuery(Request $request): Builder
    {
        $filters = $this->filters($request);

        return Product::query()
            // The trash is an administrator tool. For everyone else the flag is
            // ignored even if it is typed straight into the address bar.
            ->when($filters['trashed'], fn (Builder $query): Builder => $query->onlyTrashed())
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $search = $filters['search'];

                // Wrapped in its own group, otherwise the ORs would escape and
                // cancel out the category and stock filters.
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%");
                });
            })
            ->when($filters['category'] !== '', fn (Builder $query): Builder => $query->where('category_id', $filters['category']))
            ->when($filters['supplier'] !== '', fn (Builder $query): Builder => $query->where('supplier_id', $filters['supplier']))
            ->when($filters['stock'] === 'low', fn (Builder $query): Builder => $query->lowStock())
            ->when($filters['stock'] === 'out', fn (Builder $query): Builder => $query->where('stock_quantity', '<=', 0))
            // "In stock" means comfortably above the reorder level, so the three
            // stock filters do not overlap.
            ->when($filters['stock'] === 'in', fn (Builder $query): Builder => $query->whereColumn('stock_quantity', '>', 'reorder_level'));
    }

    /**
     * Apply the chosen sort order.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    private function applySort(Builder $query, Request $request): Builder
    {
        $column = $this->sortColumn($request);
        $direction = $this->sortDirection($request);

        if ($column === 'margin') {
            // Margin is not a column, it is worked out from the two prices.
            return $query->orderByRaw('(selling_price - buying_price) '.$direction)->orderBy('id');
        }

        // A second sort on id keeps the paging stable when two products share
        // the same name or price.
        return $query->orderBy($column, $direction)->orderBy('id');
    }

    /**
     * The sort column, limited to the ones the table offers.
     */
    private function sortColumn(Request $request): string
    {
        $sort = $request->input('sort');

        return in_array($sort, ['name', 'selling_price', 'stock_quantity', 'margin'], true)
            ? $sort
            : 'name';
    }

    /**
     * The sort direction. Anything other than "desc" reads as ascending.
     */
    private function sortDirection(Request $request): string
    {
        return $request->input('direction') === 'desc' ? 'desc' : 'asc';
    }

    /**
     * The current filter values, tidied up for the filter bar and the links.
     *
     * @return array<string, string>
     */
    private function filters(Request $request): array
    {
        $stock = $request->input('stock');

        return [
            'search' => trim((string) $request->input('search', '')),
            'category' => (string) $request->input('category', ''),
            'supplier' => (string) $request->input('supplier', ''),
            'stock' => in_array($stock, ['in', 'low', 'out'], true) ? $stock : '',
            'trashed' => $request->user()->isAdmin() && $request->boolean('trashed') ? '1' : '',
        ];
    }

    /**
     * Categories for the filter bar and the product form.
     *
     * @return Collection<int, Category>
     */
    private function categories(): Collection
    {
        return Category::query()->orderBy('name')->get();
    }

    /**
     * Suppliers for the filter bar and the product form.
     *
     * @return Collection<int, Supplier>
     */
    private function suppliers(): Collection
    {
        return Supplier::query()->orderBy('name')->get();
    }

    /**
     * How many of something, worded for the flash message.
     */
    private function plural(int $count, string $word): string
    {
        return $count.' '.Str::plural($word, $count);
    }

    /*
    |--------------------------------------------------------------------------
    | Barcodes, images and files
    |--------------------------------------------------------------------------
    */

    /**
     * What to encode: the scanned barcode, falling back to the SKU so every
     * product gets a printable label even before its barcode is known.
     */
    private function barcodeValue(Product $product): string
    {
        return $product->barcode ?: $product->sku;
    }

    /**
     * Wrap a generated SVG as a cacheable image response.
     */
    private function svgResponse(string $svg): Response
    {
        return response($svg, Response::HTTP_OK, [
            'Content-Type' => 'image/svg+xml',
            // Safe to cache for a day: the product page adds a ?v= stamp that
            // changes whenever the product is edited.
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Remove a product's stored photo, if it has one.
     */
    private function deleteImage(Product $product): void
    {
        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }
    }

    /**
     * Write one CSV line.
     *
     * The escape character is passed explicitly as an empty string: PHP 8.4
     * deprecates relying on the default, and leaving it out is what the CSV
     * standard expects anyway.
     *
     * @param  resource  $handle
     * @param  array<int, string|int>  $row
     */
    private function writeCsvRow($handle, array $row): void
    {
        fputcsv($handle, $row, ',', '"', '');
    }
}
