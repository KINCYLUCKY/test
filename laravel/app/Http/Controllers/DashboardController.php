<?php

namespace App\Http\Controllers;

use App\Models\Debt;
use App\Models\Product;
use App\Models\Sale;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * How long the aggregate figures are cached for, in minutes.
     */
    private const CACHE_TTL_MINUTES = 5;

    /**
     * The single cache key that holds every cached figure.
     */
    private const CACHE_KEY = 'dashboard.metrics';

    /**
     * Days covered by the sales bar chart.
     */
    private const SALES_TREND_DAYS = 7;

    /**
     * Days covered by the profit line chart.
     */
    private const PROFIT_TREND_DAYS = 30;

    /**
     * Rows shown in each of the dashboard tables.
     */
    private const TABLE_LIMIT = 5;

    /**
     * Show the trading dashboard.
     *
     * Every card, both trend charts, the top products and the debt summary are
     * aggregate queries, so they are built once and cached for five minutes
     * under a single key. The two smaller tables are read live instead: they
     * are cheap (LIMIT 5) and the shop owner expects to see a sale they have
     * just rung up.
     */
    public function __invoke(): View
    {
        $metrics = Cache::remember(
            self::CACHE_KEY,
            now()->addMinutes(self::CACHE_TTL_MINUTES),
            fn (): array => $this->metrics(),
        );

        return view('dashboard', [
            ...$metrics,
            'lowStockProducts' => $this->lowStockProducts(),
            'recentSales' => $this->recentSales(),
        ]);
    }

    /**
     * The cached half of the dashboard.
     *
     * Only scalars and plain arrays are kept here, never Eloquent models, so
     * the cached payload stays small whatever cache driver is in use.
     *
     * @return array<string, mixed>
     */
    private function metrics(): array
    {
        // A single query returns both of today's headline numbers.
        $today = Sale::query()
            ->today()
            ->notCancelled()
            ->selectRaw('COUNT(*) as transactions, COALESCE(SUM(sales.total), 0) as sales')
            ->first();

        $todaySales = (float) $today->sales;
        $transactions = (int) $today->transactions;

        return [
            'todaySales' => $todaySales,
            'todayTransactions' => $transactions,
            'averageBasket' => $transactions > 0 ? round($todaySales / $transactions, 2) : 0.0,
            'todayProfit' => $this->todayProfit(),
            'lowStockCount' => Product::query()->lowStock()->active()->count(),
            'salesTrend' => $this->salesTrend(),
            'profitTrend' => $this->profitTrend(),
            'topProducts' => $this->topProducts(),
            'debtSummary' => $this->debtSummary(),
        ];
    }

    /**
     * Gross profit made today.
     *
     * For every line sold today this sums (selling price - cost) x quantity,
     * so it reports what the shop actually earned rather than what it took.
     */
    private function todayProfit(): float
    {
        $profit = Sale::query()
            ->today()
            ->notCancelled()
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->selectRaw('COALESCE(SUM((sale_items.unit_price - sale_items.buying_price) * sale_items.quantity), 0) as profit')
            ->value('profit');

        return (float) $profit;
    }

    /**
     * Days on the sales bar chart: one total per day.
     *
     * @return array{labels: list<string>, values: list<float>}
     */
    private function salesTrend(): array
    {
        return $this->dailySeries(
            self::SALES_TREND_DAYS,
            function (Builder $query): void {
                $query->selectRaw('DATE(sales.created_at) as day, COALESCE(SUM(sales.total), 0) as amount');
            },
        );
    }

    /**
     * Days on the profit line chart: one total per day.
     *
     * @return array{labels: list<string>, values: list<float>}
     */
    private function profitTrend(): array
    {
        return $this->dailySeries(
            self::PROFIT_TREND_DAYS,
            function (Builder $query): void {
                $query->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
                    ->selectRaw('DATE(sales.created_at) as day, COALESCE(SUM((sale_items.unit_price - sale_items.buying_price) * sale_items.quantity), 0) as amount');
            },
        );
    }

    /**
     * Build a day-by-day series covering the last $days days.
     *
     * One grouped query fetches the whole window, then any day with no trade
     * is filled with a zero in PHP so the chart keeps its shape. That is one
     * query for the whole chart instead of one query per day.
     *
     * @param  Closure(Builder<Sale>): void  $aggregate  Adds the select for the value being charted.
     * @return array{labels: list<string>, values: list<float>}
     */
    private function dailySeries(int $days, Closure $aggregate): array
    {
        $query = Sale::query()
            ->notCancelled()
            ->where('sales.created_at', '>=', today()->subDays($days - 1))
            ->groupBy('day');

        $aggregate($query);

        $totals = $query->pluck('amount', 'day');

        $labels = [];
        $values = [];

        for ($offset = $days - 1; $offset >= 0; $offset--) {
            $date = today()->subDays($offset);

            $labels[] = $date->format('j M');
            $values[] = round((float) $totals->get($date->toDateString(), 0), 2);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * The five products that sold the most units this month.
     *
     * Grouped by product_id so a product that has been renamed still counts
     * once, with its latest name taken via MAX().
     *
     * @return list<array{name: string, quantity_sold: int, revenue: float}>
     */
    private function topProducts(): array
    {
        $rows = Sale::query()
            ->notCancelled()
            ->where('sales.created_at', '>=', now()->startOfMonth())
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->selectRaw('sale_items.product_id, MAX(sale_items.product_name) as name, SUM(sale_items.quantity) as quantity_sold, SUM(sale_items.subtotal) as revenue')
            ->groupBy('sale_items.product_id')
            ->orderByDesc('quantity_sold')
            ->limit(self::TABLE_LIMIT)
            ->get();

        return $rows->map(fn (Sale $row): array => [
            'name' => (string) $row->name,
            'quantity_sold' => (int) $row->quantity_sold,
            'revenue' => (float) $row->revenue,
        ])->all();
    }

    /**
     * How much is owed to the shop, and by how many customers.
     *
     * Partly paid debts still count, and a customer is counted once however
     * many debts they have.
     *
     * @return array{total_owed: float, debtor_count: int}
     */
    private function debtSummary(): array
    {
        $summary = Debt::query()
            ->unpaid()
            ->selectRaw('COALESCE(SUM(balance), 0) as total_owed, COUNT(DISTINCT customer_id) as debtor_count')
            ->first();

        return [
            'total_owed' => (float) $summary->total_owed,
            'debtor_count' => (int) $summary->debtor_count,
        ];
    }

    /**
     * The active products closest to running out, worst first.
     *
     * Nothing is eager loaded because the table only reads columns that live
     * on the product itself.
     *
     * @return Collection<int, Product>
     */
    private function lowStockProducts(): Collection
    {
        return Product::query()
            ->lowStock()
            ->active()
            ->orderBy('stock_quantity')
            ->limit(self::TABLE_LIMIT)
            ->get();
    }

    /**
     * The five most recent sales, for the activity feed.
     *
     * The customer is eager loaded so the table does not fire one extra query
     * per row.
     *
     * @return Collection<int, Sale>
     */
    private function recentSales(): Collection
    {
        return Sale::query()
            ->with('customer')
            ->latest()
            ->limit(self::TABLE_LIMIT)
            ->get();
    }
}
