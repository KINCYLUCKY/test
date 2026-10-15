<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Http\Requests\StoreStockMovementRequest;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * The stock ledger.
 *
 * Nothing here writes a stock level directly: every change is handed to
 * StockService, which moves the stock and writes the matching movement in one
 * transaction. This controller is only the shop window on top of that.
 */
class StockMovementController extends Controller
{
    /**
     * Rows per page in the ledger.
     */
    private const PER_PAGE = 20;

    public function __construct(private readonly StockService $stock) {}

    /**
     * The full ledger, filtered and summarised.
     */
    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        return view('stock.index', [
            'movements' => $this->filteredQuery($filters)
                // withTrashed() keeps a movement visible even after its
                // product has been moved to the trash: the ledger is history.
                ->with(['product' => fn ($query) => $query->withTrashed(), 'user'])
                ->latest()
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
            'products' => $this->products(),
            'users' => $this->users(),
            'filters' => $filters,
            'summary' => $this->summary(),
        ]);
    }

    /**
     * The "record a movement" form.
     *
     * The product page links here with ?product=id and the quick links use
     * ?type=out so the form opens on the right setting.
     */
    public function create(Request $request): View
    {
        $type = StockMovementType::tryFrom((string) $request->input('type')) ?? StockMovementType::In;

        // A type typed straight into the address bar must not open the form on
        // "sale" or "return", which only the till may record.
        if (! in_array($type, StockMovementType::manual(), true)) {
            $type = StockMovementType::In;
        }

        // Pre-select the product when we were sent here from a product page,
        // or when a previous submit bounced back with errors.
        $productId = $request->integer('product') ?: (int) $request->old('product_id', 0);

        return view('stock.create', [
            'type' => $type,
            'selectedProduct' => $productId > 0
                ? Product::query()->find($productId)
                : null,
        ]);
    }

    /**
     * Record a movement and move the stock.
     */
    public function store(StoreStockMovementRequest $request): RedirectResponse
    {
        $product = Product::query()->findOrFail($request->integer('product_id'));
        $type = StockMovementType::from($request->string('type')->toString());
        $quantity = $request->integer('quantity');

        // An adjustment can "set" the new level or "add to" the old one. Turn
        // a target level into the change that reaches it, so the ledger always
        // stores a movement rather than a bare level.
        if ($type === StockMovementType::Adjustment && $request->input('mode') === 'set') {
            $quantity -= $product->stock_quantity;
        }

        $movement = $this->stock->move(
            $product,
            $type,
            $quantity,
            $request->input('reason'),
            $request->user()->id,
            $request->input('reference'),
        );

        // A "no change" adjustment never reaches the ledger.
        if ($movement === null) {
            return redirect()
                ->route('stock.index')
                ->with('status', $product->name.' is already at '.$product->stock_quantity.'. Nothing was changed.');
        }

        return redirect()
            ->route('stock.index')
            ->with('status', $this->confirmation($movement, $product));
    }

    /**
     * Every movement for one product: that product's own ledger page.
     */
    public function forProduct(Request $request, Product $product): View
    {
        $filters = $this->filters($request);
        $filters['product'] = (string) $product->id;

        return view('stock.product', [
            'product' => $product,
            'movements' => $this->filteredQuery($filters)
                ->with('user')
                ->latest()
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
            'summary' => $this->summary($product),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Query building
    |--------------------------------------------------------------------------
    */

    /**
     * The ledger query with the shopkeeper's filters applied.
     *
     * @param  array<string, string>  $filters
     * @return Builder<StockMovement>
     */
    private function filteredQuery(array $filters): Builder
    {
        return StockMovement::query()
            ->when($filters['product'] !== '', fn (Builder $query): Builder => $query->where('product_id', $filters['product']))
            ->when($filters['type'] !== '', fn (Builder $query): Builder => $query->where('type', $filters['type']))
            ->when($filters['user'] !== '', fn (Builder $query): Builder => $query->where('user_id', $filters['user']))
            ->when($filters['from'] !== '', fn (Builder $query): Builder => $query->where('created_at', '>=', Carbon::parse($filters['from'])->startOfDay()))
            ->when($filters['to'] !== '', fn (Builder $query): Builder => $query->where('created_at', '<=', Carbon::parse($filters['to'])->endOfDay()));
    }

    /**
     * The current filter values, tidied up for the filter bar and the links.
     *
     * @return array<string, string>
     */
    private function filters(Request $request): array
    {
        $type = (string) $request->input('type', '');

        return [
            'product' => (string) $request->input('product', ''),
            'type' => in_array($type, $this->typeValues(), true) ? $type : '',
            'user' => (string) $request->input('user', ''),
            'from' => $this->dateOrBlank($request->input('from')),
            'to' => $this->dateOrBlank($request->input('to')),
        ];
    }

    /**
     * Stock in, stock out and the net change since the first of the month.
     *
     * Pass a product to summarise just that product's movements, which is what
     * the product ledger page shows.
     *
     * @return array{in: int, out: int, net: int}
     */
    private function summary(?Product $product = null): array
    {
        $startOfMonth = now()->startOfMonth();

        $totals = StockMovement::query()
            ->where('created_at', '>=', $startOfMonth)
            ->when($product, fn (Builder $query): Builder => $query->where('product_id', $product->id))
            // Positive movement: arrivals and returns, plus upward corrections.
            ->selectRaw(
                'SUM(CASE WHEN type IN (?, ?) THEN quantity WHEN type = ? AND quantity > 0 THEN quantity ELSE 0 END) AS total_in',
                [
                    StockMovementType::In->value,
                    StockMovementType::Return->value,
                    StockMovementType::Adjustment->value,
                ],
            )
            // Negative movement: withdrawals and sales, plus downward corrections.
            // Corrections are stored as negative numbers, so they are flipped
            // back to a positive magnitude here.
            ->selectRaw(
                'SUM(CASE WHEN type IN (?, ?) THEN quantity WHEN type = ? AND quantity < 0 THEN -quantity ELSE 0 END) AS total_out',
                [
                    StockMovementType::Out->value,
                    StockMovementType::Sale->value,
                    StockMovementType::Adjustment->value,
                ],
            )
            ->first();

        $in = (int) ($totals->total_in ?? 0);
        $out = (int) ($totals->total_out ?? 0);

        return ['in' => $in, 'out' => $out, 'net' => $in - $out];
    }

    /**
     * Every recorded type as a string, for the filter dropdown.
     *
     * @param  array<int, StockMovementType>|null  $types
     * @return array<int, string>
     */
    private function typeValues(?array $types = null): array
    {
        $types ??= StockMovementType::cases();

        return array_map(fn (StockMovementType $type): string => $type->value, $types);
    }

    /**
     * A Y-m-d date from the query string, or an empty string.
     *
     * Anything that is not a plain date is dropped rather than handed to the
     * date parser, so a tampered "from" cannot throw an error.
     */
    private function dateOrBlank(mixed $value): string
    {
        $value = trim((string) $value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return '';
        }

        return Carbon::hasFormat($value, 'Y-m-d') ? $value : '';
    }

    /**
     * Products for the filter bar, alphabetically.
     *
     * @return Collection<int, Product>
     */
    private function products(): Collection
    {
        return Product::query()->orderBy('name')->get(['id', 'name', 'sku']);
    }

    /**
     * Staff for the "recorded by" filter.
     *
     * @return Collection<int, User>
     */
    private function users(): Collection
    {
        return User::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * The flash message shown after a movement is recorded.
     */
    private function confirmation(StockMovement $movement, Product $product): string
    {
        $amount = abs($movement->quantity);

        $verb = match ($movement->type) {
            StockMovementType::In, StockMovementType::Return => $amount.' added to ',
            StockMovementType::Out, StockMovementType::Sale => $amount.' taken out of ',
            StockMovementType::Adjustment => $movement->quantity > 0
                ? $amount.' added to '
                : $amount.' taken out of ',
        };

        return $verb.$product->name.'. Stock is now '.$product->stock_quantity.'.';
    }
}
