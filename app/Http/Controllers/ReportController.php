<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\StockMovementType;
use App\Http\Controllers\Concerns\FiltersByDate;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Supplier;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The reports desk.
 *
 * Five reports that turn the shop's own records into decisions: what sold and
 * when, what is about to run out, which products actually make money, what was
 * spent with each supplier, and who rang up the most. The debtors aging report
 * already lives with the debts module and is linked from the hub.
 *
 * Every report follows the same shape: a date range (or product filter), a few
 * headline figures, a chart drawn with Chart.js and a table that can be
 * downloaded as CSV. The aggregate queries behind them are cached for ten
 * minutes on a key built from the filters, so scrolling between two screens
 * does not re-run the heavy SQL.
 */
class ReportController extends Controller
{
    use FiltersByDate;

    /**
     * How long an aggregate is cached for, in minutes.
     */
    private const CACHE_TTL_MINUTES = 10;

    /**
     * A hard ceiling on the number of days a daily report will plot, so a wide
     * date range typed into the address bar cannot build an endless series.
     */
    private const MAX_RANGE_DAYS = 400;

    /**
     * Cache buckets, one per report, so a filter change in one report never
     * invalidates another.
     */
    private const BUCKET_DAILY = 'daily-sales';

    private const BUCKET_INVENTORY = 'low-stock';

    private const BUCKET_PROFIT = 'profit';

    private const BUCKET_PURCHASES = 'purchases';

    private const BUCKET_CASHIERS = 'cashiers';

    /**
     * The reports landing page: a card for each report.
     */
    public function index(): View
    {
        return view('reports.index');
    }

    /*
    |--------------------------------------------------------------------------
    | Report 1: daily sales
    |--------------------------------------------------------------------------
    */

    /**
     * Sales day by day across the chosen range, defaulting to today.
     */
    public function dailySales(Request $request): View
    {
        $range = $this->dailyRange($request);
        $data = $this->cached(self::BUCKET_DAILY, $range, fn (): array => $this->dailySalesData($range));

        return view('reports.daily-sales', [...$data, 'range' => $range]);
    }

    /**
     * Download the daily sales report as a spreadsheet-friendly CSV.
     */
    public function exportDailySales(Request $request): StreamedResponse
    {
        $range = $this->dailyRange($request);
        $data = $this->cached(self::BUCKET_DAILY, $range, fn (): array => $this->dailySalesData($range));

        return $this->csv(
            'balsheet-daily-sales',
            ['Date', 'Sales', 'Gross sales', 'Profit', 'VAT'],
            array_map(fn (array $row): array => [
                $row['date'],
                $row['transactions'],
                number_format($row['gross'], 2, '.', ''),
                number_format($row['profit'], 2, '.', ''),
                number_format($row['vat'], 2, '.', ''),
            ], $data['rows']),
        );
    }

    /**
     * Build the daily sales report.
     *
     * @param  array{from: string, to: string}  $range
     * @return array{rows: list<array<string, mixed>>, summary: array<string, float|int>, payments: list<array<string, mixed>>, chart: array{labels: list<string>, values: list<float>}}
     */
    private function dailySalesData(array $range): array
    {
        [$from, $to] = $this->bounds($range);

        // One query for every day's count, takings and VAT...
        $perDay = Sale::query()
            ->notCancelled()
            ->whereBetween('sales.created_at', [$from, $to])
            ->selectRaw('DATE(sales.created_at) as day, COUNT(*) as transactions, COALESCE(SUM(sales.total), 0) as gross, COALESCE(SUM(sales.vat_amount), 0) as vat')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        // ...and a second for profit, which has to reach into the sale lines.
        $profitPerDay = Sale::query()
            ->notCancelled()
            ->whereBetween('sales.created_at', [$from, $to])
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->selectRaw('DATE(sales.created_at) as day, COALESCE(SUM((sale_items.unit_price - sale_items.buying_price) * sale_items.quantity), 0) as profit')
            ->groupBy('day')
            ->pluck('profit', 'day');

        // A day with no trade still gets a row and a zero, so the chart keeps
        // its shape instead of collapsing the quiet days together.
        $rows = [];
        $cursor = $from->copy();

        for ($day = 0; $day <= self::MAX_RANGE_DAYS && $cursor <= $to; $day++) {
            $key = $cursor->toDateString();
            $sale = $perDay->get($key);

            $rows[] = [
                'date' => $key,
                'label' => $cursor->format('d M Y'),
                'short_label' => $cursor->format('d M'),
                'transactions' => (int) ($sale->transactions ?? 0),
                'gross' => (float) ($sale->gross ?? 0),
                'vat' => (float) ($sale->vat ?? 0),
                'profit' => (float) $profitPerDay->get($key, 0),
            ];

            $cursor->addDay();
        }

        $transactions = (int) array_sum(array_column($rows, 'transactions'));
        $gross = (float) array_sum(array_column($rows, 'gross'));

        return [
            'rows' => $rows,
            'summary' => [
                'gross' => $gross,
                'transactions' => $transactions,
                'average' => $transactions > 0 ? round($gross / $transactions, 2) : 0.0,
                'profit' => (float) array_sum(array_column($rows, 'profit')),
                'vat' => (float) array_sum(array_column($rows, 'vat')),
            ],
            'payments' => $this->paymentBreakdown($from, $to),
            'chart' => [
                'labels' => array_column($rows, 'short_label'),
                'values' => array_map(fn (array $row): float => round($row['gross'], 2), $rows),
            ],
        ];
    }

    /**
     * How the range's takings split across cash, M-Pesa and credit.
     *
     * @return list<array<string, mixed>>
     */
    private function paymentBreakdown(Carbon $from, Carbon $to): array
    {
        $totals = Sale::query()
            ->notCancelled()
            ->whereBetween('sales.created_at', [$from, $to])
            // Aliased so the model does not cast the raw column to an enum and
            // hand us an object to key the collection by.
            ->selectRaw('payment_method as method, COUNT(*) as transactions, COALESCE(SUM(sales.total), 0) as total')
            ->groupBy('payment_method')
            ->get()
            ->keyBy('method');

        $rows = [];

        foreach (PaymentMethod::cases() as $method) {
            $row = $totals->get($method->value);

            $rows[] = [
                'method' => $method->value,
                'label' => $method->label(),
                'transactions' => (int) ($row->transactions ?? 0),
                'total' => (float) ($row->total ?? 0),
            ];
        }

        return $rows;
    }

    /*
    |--------------------------------------------------------------------------
    | Report 2: low stock and inventory value
    |--------------------------------------------------------------------------
    */

    /**
     * What is on the shelf, what it cost, and what is running out.
     */
    public function lowStock(Request $request): View
    {
        $filters = $this->inventoryFilters($request);
        $data = $this->cached(self::BUCKET_INVENTORY, $filters, fn (): array => $this->lowStockData($filters));

        return view('reports.low-stock', [
            ...$data,
            'filters' => $filters,
            'categories' => $this->categories(),
            'suppliers' => $this->suppliers(),
        ]);
    }

    /**
     * Download the inventory report as a spreadsheet-friendly CSV.
     */
    public function exportLowStock(Request $request): StreamedResponse
    {
        $filters = $this->inventoryFilters($request);
        $data = $this->cached(self::BUCKET_INVENTORY, $filters, fn (): array => $this->lowStockData($filters));

        return $this->csv(
            'balsheet-inventory',
            ['Product', 'SKU', 'Category', 'Supplier', 'Stock', 'Reorder level', 'Status', 'Buying value', 'Selling value'],
            array_map(fn (array $row): array => [
                $row['name'],
                $row['sku'],
                $row['category'],
                $row['supplier'],
                $row['stock'],
                $row['reorder'],
                ucfirst($row['status']),
                number_format($row['buying_value'], 2, '.', ''),
                number_format($row['selling_value'], 2, '.', ''),
            ], $data['rows']),
        );
    }

    /**
     * Build the inventory report.
     *
     * @param  array<string, string>  $filters
     * @return array{rows: list<array<string, mixed>>, summary: array<string, float|int>, chart: array{labels: list<string>, values: list<float>}}
     */
    private function lowStockData(array $filters): array
    {
        $products = $this->inventoryQuery($filters)
            ->with(['category', 'supplier'])
            // Worst first: out of stock, then low, then everything else.
            ->orderByRaw('CASE WHEN stock_quantity <= 0 THEN 0 WHEN stock_quantity <= reorder_level THEN 1 ELSE 2 END')
            ->orderBy('name')
            ->get();

        $rows = $products->map(fn (Product $product): array => [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'category' => $product->category?->name ?? 'Uncategorised',
            'supplier' => $product->supplier?->name ?? 'No supplier',
            'stock' => $product->stock_quantity,
            'reorder' => $product->reorder_level,
            'status' => $product->is_out_of_stock ? 'out' : ($product->is_low_stock ? 'low' : 'ok'),
            'buying_value' => round($product->stock_quantity * (float) $product->buying_price, 2),
            'selling_value' => round($product->stock_quantity * (float) $product->selling_price, 2),
        ])->all();

        $byCategory = [];

        foreach ($rows as $row) {
            $byCategory[$row['category']] = ($byCategory[$row['category']] ?? 0) + $row['buying_value'];
        }

        arsort($byCategory);

        return [
            'rows' => $rows,
            'summary' => [
                'products' => count($rows),
                'buying_value' => (float) array_sum(array_column($rows, 'buying_value')),
                'selling_value' => (float) array_sum(array_column($rows, 'selling_value')),
                'low' => count(array_filter($rows, fn (array $row): bool => $row['status'] === 'low')),
                'out' => count(array_filter($rows, fn (array $row): bool => $row['status'] === 'out')),
            ],
            'chart' => [
                'labels' => array_keys($byCategory),
                'values' => array_map(fn (float|int $value): float => round((float) $value, 2), array_values($byCategory)),
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Report 3: profit and margin by product
    |--------------------------------------------------------------------------
    */

    /**
     * Which products made money over the range, ranked however the user likes.
     */
    public function profit(Request $request): View
    {
        $filters = $this->profitFilters($request);
        $data = $this->cached(self::BUCKET_PROFIT, $filters, fn (): array => $this->profitData($filters));

        return view('reports.profit', [
            ...$data,
            'filters' => $filters,
            'categories' => $this->categories(),
        ]);
    }

    /**
     * Download the profit report as a spreadsheet-friendly CSV.
     */
    public function exportProfit(Request $request): StreamedResponse
    {
        $filters = $this->profitFilters($request);
        $data = $this->cached(self::BUCKET_PROFIT, $filters, fn (): array => $this->profitData($filters));

        return $this->csv(
            'balsheet-profit',
            ['Product', 'Quantity sold', 'Revenue', 'Cost', 'Profit', 'Margin %'],
            array_map(fn (array $row): array => [
                $row['name'],
                $row['quantity'],
                number_format($row['revenue'], 2, '.', ''),
                number_format($row['cost'], 2, '.', ''),
                number_format($row['profit'], 2, '.', ''),
                number_format($row['margin'], 2, '.', ''),
            ], $data['rows']),
        );
    }

    /**
     * Build the profit and margin report.
     *
     * Margin is worked out on the cost, matching the product form: profit over
     * what the goods cost the shop.
     *
     * @param  array<string, string>  $filters
     * @return array{rows: list<array<string, mixed>>, summary: array<string, float|int>, chart: array{labels: list<string>, values: list<float>}}
     */
    private function profitData(array $filters): array
    {
        [$from, $to] = $this->bounds($filters);

        $lines = Sale::query()
            ->notCancelled()
            ->whereBetween('sales.created_at', [$from, $to])
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->leftJoin('products', 'products.id', '=', 'sale_items.product_id')
            ->when($filters['category'] !== '', fn (Builder $query): Builder => $query->where('products.category_id', $filters['category']))
            ->selectRaw('sale_items.product_id as product_id, MAX(sale_items.product_name) as name, SUM(sale_items.quantity) as quantity, COALESCE(SUM(sale_items.subtotal), 0) as revenue, COALESCE(SUM(sale_items.buying_price * sale_items.quantity), 0) as cost')
            ->groupBy('sale_items.product_id')
            ->get();

        $rows = $lines->map(function ($line): array {
            $revenue = (float) $line->revenue;
            $cost = (float) $line->cost;
            $profit = $revenue - $cost;

            return [
                'product_id' => (int) $line->product_id,
                'name' => (string) $line->name,
                'quantity' => (int) $line->quantity,
                'revenue' => round($revenue, 2),
                'cost' => round($cost, 2),
                'profit' => round($profit, 2),
                'margin' => $cost > 0 ? round(($profit / $cost) * 100, 2) : 0.0,
            ];
        });

        $rows = ($filters['direction'] === 'asc' ? $rows->sortBy($filters['sort']) : $rows->sortByDesc($filters['sort']))->values();

        $revenue = (float) $rows->sum('revenue');
        $cost = (float) $rows->sum('cost');
        $profit = (float) $rows->sum('profit');

        $topProfit = $rows->sortByDesc('profit')->take(10)->values();

        return [
            'rows' => $rows->all(),
            'summary' => [
                'revenue' => round($revenue, 2),
                'cost' => round($cost, 2),
                'profit' => round($profit, 2),
                'margin' => $cost > 0 ? round(($profit / $cost) * 100, 2) : 0.0,
                'products' => $rows->count(),
            ],
            'chart' => [
                'labels' => $topProfit->pluck('name')->all(),
                'values' => $topProfit->pluck('profit')->all(),
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Report 4: purchases by supplier
    |--------------------------------------------------------------------------
    */

    /**
     * How much stock came in from each supplier, and what it cost.
     */
    public function purchases(Request $request): View
    {
        $filters = $this->purchasesFilters($request);
        $data = $this->cached(self::BUCKET_PURCHASES, $filters, fn (): array => $this->purchasesData($filters));

        return view('reports.purchases', [...$data, 'filters' => $filters]);
    }

    /**
     * Download the purchases report as a spreadsheet-friendly CSV.
     */
    public function exportPurchases(Request $request): StreamedResponse
    {
        $filters = $this->purchasesFilters($request);
        $data = $this->cached(self::BUCKET_PURCHASES, $filters, fn (): array => $this->purchasesData($filters));

        return $this->csv(
            'balsheet-purchases-by-supplier',
            ['Supplier', 'Deliveries', 'Units', 'Value'],
            array_map(fn (array $row): array => [
                $row['name'],
                $row['deliveries'],
                $row['units'],
                number_format($row['value'], 2, '.', ''),
            ], $data['rows']),
        );
    }

    /**
     * Build the purchases by supplier report.
     *
     * Only "stock in" movements count as a purchase. A delivery is attributed
     * to the supplier its product is currently filed under, because the ledger
     * stores a product, not a supplier, on each movement.
     *
     * @param  array<string, string>  $filters
     * @return array{rows: list<array<string, mixed>>, summary: array<string, float|int|string>, chart: array{labels: list<string>, values: list<float>}}
     */
    private function purchasesData(array $filters): array
    {
        [$from, $to] = $this->bounds($filters);

        $groups = StockMovement::query()
            ->join('products', 'products.id', '=', 'stock_movements.product_id')
            ->leftJoin('suppliers', 'suppliers.id', '=', 'products.supplier_id')
            ->where('stock_movements.type', StockMovementType::In->value)
            ->whereBetween('stock_movements.created_at', [$from, $to])
            ->selectRaw("products.supplier_id as supplier_id, COALESCE(suppliers.name, 'No supplier') as name, COUNT(*) as deliveries, COALESCE(SUM(stock_movements.quantity), 0) as units, COALESCE(SUM(stock_movements.quantity * products.buying_price), 0) as value")
            ->groupBy('products.supplier_id', 'suppliers.name')
            ->orderByDesc('value')
            ->get();

        $rows = $groups->map(fn ($group): array => [
            'supplier_id' => $group->supplier_id === null ? null : (int) $group->supplier_id,
            'name' => (string) $group->name,
            'deliveries' => (int) $group->deliveries,
            'units' => (int) $group->units,
            'value' => round((float) $group->value, 2),
        ])->all();

        $top = array_slice($rows, 0, 10);

        return [
            'rows' => $rows,
            'summary' => [
                'total' => round((float) array_sum(array_column($rows, 'value')), 2),
                'suppliers' => count($rows),
                'units' => (int) array_sum(array_column($rows, 'units')),
                'top' => $rows[0]['name'] ?? '—',
            ],
            'chart' => [
                'labels' => array_column($top, 'name'),
                'values' => array_column($top, 'value'),
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Report 5: sales by cashier
    |--------------------------------------------------------------------------
    */

    /**
     * Who rang up what, and how big their average basket was.
     */
    public function cashiers(Request $request): View
    {
        $filters = $this->cashierFilters($request);
        $data = $this->cached(self::BUCKET_CASHIERS, $filters, fn (): array => $this->cashiersData($filters));

        return view('reports.cashiers', [...$data, 'filters' => $filters]);
    }

    /**
     * Download the sales by cashier report as a spreadsheet-friendly CSV.
     */
    public function exportCashiers(Request $request): StreamedResponse
    {
        $filters = $this->cashierFilters($request);
        $data = $this->cached(self::BUCKET_CASHIERS, $filters, fn (): array => $this->cashiersData($filters));

        return $this->csv(
            'balsheet-sales-by-cashier',
            ['Cashier', 'Sales', 'Total sales', 'Average sale'],
            array_map(fn (array $row): array => [
                $row['name'],
                $row['transactions'],
                number_format($row['total'], 2, '.', ''),
                number_format($row['average'], 2, '.', ''),
            ], $data['rows']),
        );
    }

    /**
     * Build the sales by cashier report.
     *
     * @param  array<string, string>  $filters
     * @return array{rows: list<array<string, mixed>>, summary: array<string, float|int>, chart: array{labels: list<string>, values: list<float>}}
     */
    private function cashiersData(array $filters): array
    {
        [$from, $to] = $this->bounds($filters);

        $groups = Sale::query()
            ->notCancelled()
            ->whereBetween('sales.created_at', [$from, $to])
            ->join('users', 'users.id', '=', 'sales.user_id')
            ->selectRaw('sales.user_id as user_id, users.name as name, COUNT(*) as transactions, COALESCE(SUM(sales.total), 0) as total')
            ->groupBy('sales.user_id', 'users.name')
            ->orderByDesc('total')
            ->get();

        $rows = $groups->map(function ($group): array {
            $transactions = (int) $group->transactions;
            $total = (float) $group->total;

            return [
                'user_id' => (int) $group->user_id,
                'name' => (string) $group->name,
                'transactions' => $transactions,
                'total' => round($total, 2),
                'average' => $transactions > 0 ? round($total / $transactions, 2) : 0.0,
            ];
        })->all();

        $transactions = (int) array_sum(array_column($rows, 'transactions'));
        $total = (float) array_sum(array_column($rows, 'total'));

        return [
            'rows' => $rows,
            'summary' => [
                'total' => round($total, 2),
                'transactions' => $transactions,
                'cashiers' => count($rows),
                'average' => $transactions > 0 ? round($total / $transactions, 2) : 0.0,
            ],
            'chart' => [
                'labels' => array_column($rows, 'name'),
                'values' => array_column($rows, 'total'),
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Filters
    |--------------------------------------------------------------------------
    */

    /**
     * The date range for the daily sales report. Both boxes default to today.
     *
     * @return array{from: string, to: string}
     */
    private function dailyRange(Request $request): array
    {
        return $this->dateRange($request, today()->toDateString(), today()->toDateString());
    }

    /**
     * The filters for the profit report: a range, a category and the sort.
     *
     * @return array<string, string>
     */
    private function profitFilters(Request $request): array
    {
        $range = $this->dateRange($request, today()->subDays(29)->toDateString(), today()->toDateString());
        $sort = (string) $request->input('sort', 'profit');

        return [
            'from' => $range['from'],
            'to' => $range['to'],
            'category' => (string) $request->input('category', ''),
            'sort' => in_array($sort, ['name', 'quantity', 'revenue', 'cost', 'profit', 'margin'], true) ? $sort : 'profit',
            'direction' => $request->input('direction') === 'asc' ? 'asc' : 'desc',
        ];
    }

    /**
     * The filters for the purchases report. Defaults to the current year.
     *
     * @return array{from: string, to: string}
     */
    private function purchasesFilters(Request $request): array
    {
        return $this->dateRange($request, today()->startOfYear()->toDateString(), today()->toDateString());
    }

    /**
     * The filters for the cashier report. Defaults to the current month.
     *
     * @return array{from: string, to: string}
     */
    private function cashierFilters(Request $request): array
    {
        return $this->dateRange($request, today()->startOfMonth()->toDateString(), today()->toDateString());
    }

    /**
     * The filters for the inventory report: category, supplier and status.
     *
     * @return array<string, string>
     */
    private function inventoryFilters(Request $request): array
    {
        $status = (string) $request->input('status', '');

        return [
            'category' => (string) $request->input('category', ''),
            'supplier' => (string) $request->input('supplier', ''),
            'status' => in_array($status, ['low', 'out'], true) ? $status : '',
        ];
    }

    /**
     * A "from"/"to" pair, both defaulting to the given days and always in order.
     *
     * @return array{from: string, to: string}
     */
    private function dateRange(Request $request, string $defaultFrom, string $defaultTo): array
    {
        $from = $this->dateOrBlank($request->input('from')) ?: $defaultFrom;
        $to = $this->dateOrBlank($request->input('to')) ?: $defaultTo;

        // A range typed backwards still returns something sensible.
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return ['from' => $from, 'to' => $to];
    }

    /**
     * Turn a "from"/"to" pair into start-of-day and end-of-day boundaries, so
     * the whole of the last day is included.
     *
     * @param  array<string, string>  $range
     * @return array{0: Carbon, 1: Carbon}
     */
    private function bounds(array $range): array
    {
        return [
            Carbon::parse($range['from'])->startOfDay(),
            Carbon::parse($range['to'])->endOfDay(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Query building
    |--------------------------------------------------------------------------
    */

    /**
     * The catalogue query behind the inventory report.
     *
     * @param  array<string, string>  $filters
     * @return Builder<Product>
     */
    private function inventoryQuery(array $filters): Builder
    {
        return Product::query()
            ->active()
            ->when($filters['category'] !== '', fn (Builder $query): Builder => $query->where('category_id', $filters['category']))
            ->when($filters['supplier'] !== '', fn (Builder $query): Builder => $query->where('supplier_id', $filters['supplier']))
            // "Low" leaves out the empty ones, so the two status filters never
            // both match the same product.
            ->when($filters['status'] === 'low', fn (Builder $query): Builder => $query->lowStock()->where('stock_quantity', '>', 0))
            ->when($filters['status'] === 'out', fn (Builder $query): Builder => $query->where('stock_quantity', '<=', 0));
    }

    /**
     * Categories for the filter bars.
     *
     * @return Collection<int, Category>
     */
    private function categories(): Collection
    {
        return Category::query()->orderBy('name')->get();
    }

    /**
     * Suppliers for the filter bar.
     *
     * @return Collection<int, Supplier>
     */
    private function suppliers(): Collection
    {
        return Supplier::query()->orderBy('name')->get();
    }

    /*
    |--------------------------------------------------------------------------
    | Caching, CSV and shared helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Cache an aggregate under a key built from its filters.
     *
     * Only scalars and plain arrays are stored, never Eloquent models, so the
     * cached payload stays small whatever cache driver is in use.
     *
     * @param  array<string, string>  $filters
     * @param  Closure(): array<string, mixed>  $build
     * @return array<string, mixed>
     */
    private function cached(string $bucket, array $filters, Closure $build): array
    {
        $key = 'reports.'.$bucket.'.'.md5(json_encode($filters, JSON_THROW_ON_ERROR));

        return Cache::remember($key, now()->addMinutes(self::CACHE_TTL_MINUTES), $build);
    }

    /**
     * Stream a report's rows as a CSV download.
     *
     * @param  array<int, string>  $header
     * @param  list<array<int, string|int|float>>  $rows
     */
    private function csv(string $name, array $header, array $rows): StreamedResponse
    {
        $filename = $name.'-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($header, $rows): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            $this->writeCsvRow($handle, $header);

            foreach ($rows as $row) {
                $this->writeCsvRow($handle, $row);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Write one CSV line.
     *
     * The escape character is passed explicitly as an empty string: PHP 8.4
     * deprecates relying on the default, and leaving it out is what the CSV
     * standard expects anyway.
     *
     * @param  resource  $handle
     * @param  array<int, string|int|float>  $row
     */
    private function writeCsvRow($handle, array $row): void
    {
        fputcsv($handle, $row, ',', '"', '');
    }
}
