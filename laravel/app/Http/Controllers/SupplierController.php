<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The supplier book: who the shop buys stock from.
 *
 * This is a deliberately light back-office section. The page a supplier opens
 * onto joins the two things the owner cares about: which products come from
 * them, and what has actually been delivered.
 */
class SupplierController extends Controller
{
    /**
     * Rows per page in the supplier list.
     */
    private const PER_PAGE = 15;

    /**
     * How many recent deliveries the supplier page shows.
     */
    private const HISTORY_LIMIT = 10;

    /**
     * The supplier list, searchable by name, phone or email.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Supplier::class);

        $search = trim((string) $request->input('search', ''));

        return view('suppliers.index', [
            'suppliers' => Supplier::query()
                ->search($search)
                // "Products supplied" is shown on every row, so it is counted
                // in the same query rather than one query per supplier.
                ->withCount('products')
                ->orderBy('name')
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
            'search' => $search,
            'summary' => $this->summary(),
        ]);
    }

    /**
     * The "add a supplier" form.
     */
    public function create(): View
    {
        $this->authorize('create', Supplier::class);

        return view('suppliers.create', ['supplier' => new Supplier]);
    }

    /**
     * Save a new supplier.
     */
    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        $supplier = Supplier::create($request->validated());

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('status', $supplier->name.' was added to the supplier book.');
    }

    /**
     * One supplier, with the products they supply and their recent deliveries.
     */
    public function show(Supplier $supplier): View
    {
        $this->authorize('view', $supplier);

        return view('suppliers.show', [
            'supplier' => $supplier,
            'products' => $supplier->products()->orderBy('name')->get(),
            'stockIns' => $this->recentStockIns($supplier),
            'purchasesValue' => $supplier->purchasesValue(),
        ]);
    }

    /**
     * The "edit a supplier" form.
     */
    public function edit(Supplier $supplier): View
    {
        $this->authorize('update', $supplier);

        return view('suppliers.edit', ['supplier' => $supplier]);
    }

    /**
     * Save changes to a supplier.
     */
    public function update(UpdateSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('status', $supplier->name.' was updated.');
    }

    /**
     * Remove a supplier.
     *
     * A supplier that still has products against their name cannot be removed:
     * those products would be left with no supplier, and the "purchases by
     * supplier" report would lose the link. Reassign the products first.
     * Otherwise the row is deleted (there is no trash for suppliers).
     */
    public function destroy(Supplier $supplier): RedirectResponse
    {
        $this->authorize('delete', $supplier);

        if ($supplier->products()->exists()) {
            $count = $supplier->products()->count();

            return back()->with(
                'error',
                $supplier->name.' still supplies '.$count.' '.Str::plural('product', $count).'. Reassign them before removing the supplier.'
            );
        }

        $supplier->delete();

        return redirect()
            ->route('suppliers.index')
            ->with('status', $supplier->name.' was removed.');
    }

    /*
    |--------------------------------------------------------------------------
    | Query building
    |--------------------------------------------------------------------------
    */

    /**
     * The three numbers shown above the supplier list.
     *
     * @return array{suppliers: int, supplying: int, purchases: float}
     */
    private function summary(): array
    {
        return [
            'suppliers' => Supplier::query()->count(),
            'supplying' => Supplier::query()->whereHas('products')->count(),
            'purchases' => $this->purchasesQuery()->value('value'),
        ];
    }

    /**
     * The most recent deliveries from this supplier.
     *
     * Reached through the products they supply, so a delivery is attributed to
     * the supplier the product is filed under.
     *
     * @return Collection<int, StockMovement>
     */
    private function recentStockIns(Supplier $supplier): Collection
    {
        return StockMovement::query()
            ->where('type', StockMovementType::In->value)
            ->whereHas('product', fn (Builder $query): Builder => $query->where('supplier_id', $supplier->id))
            ->with('product')
            ->latest()
            ->limit(self::HISTORY_LIMIT)
            ->get();
    }

    /**
     * The value of everything bought in from every supplier.
     *
     * @return Builder<StockMovement>
     */
    private function purchasesQuery(): Builder
    {
        return StockMovement::query()
            ->join('products', 'products.id', '=', 'stock_movements.product_id')
            ->where('stock_movements.type', StockMovementType::In->value)
            ->selectRaw('COALESCE(SUM(stock_movements.quantity * products.buying_price), 0) as value');
    }
}
