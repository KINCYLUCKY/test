<x-app-layout>
    <x-page-header
        title="Dashboard"
        :description="'How the shop is trading on '.now()->format('l, j F Y').'.'"
    />

    {{-- Row 1: the four numbers the owner checks first. --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
        <x-stat-card
            label="Today's Sales"
            :value="format_ksh($todaySales)"
            icon="banknotes"
            tone="emerald"
        />

        <x-stat-card
            label="Today's Profit"
            :value="format_ksh($todayProfit)"
            icon="arrow-trending-up"
            tone="sky"
            hint="Selling price less cost, for what sold today."
        />

        <x-stat-card
            label="Transactions Today"
            :value="$todayTransactions"
            icon="shopping-cart"
            tone="amber"
            :hint="'Average basket '.format_ksh($averageBasket)"
        />

        <x-stat-card
            label="Low Stock Items"
            :value="$lowStockCount"
            icon="exclamation-triangle"
            tone="rose"
            hint="Active products at or below their reorder level."
        />
    </div>

    {{-- Row 2: the two trends. --}}
    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
        <x-card title="Sales, last 7 days" description="Total taken each day.">
            <div class="relative h-64">
                <x-skeleton variant="chart" data-chart-skeleton class="absolute inset-0" />
                <canvas
                    id="salesTrendChart"
                    role="img"
                    aria-label="Bar chart of total sales for each of the last seven days"
                ></canvas>
            </div>
        </x-card>

        <x-card title="Profit, last 30 days" description="Gross profit after the cost of goods.">
            <div class="relative h-64">
                <x-skeleton variant="chart" data-chart-skeleton class="absolute inset-0" />
                <canvas
                    id="profitTrendChart"
                    role="img"
                    aria-label="Line chart of gross profit for each of the last thirty days"
                ></canvas>
            </div>
        </x-card>
    </div>

    {{-- Row 3: what needs acting on, and what just happened. --}}
    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
        <x-card title="Low stock" description="Restock these before they run out.">
            <x-slot name="actions">
                <a
                    href="{{ route('products.index') }}"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 transition hover:text-emerald-800"
                >
                    View all
                    <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                </a>
            </x-slot>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th scope="col" class="py-2 pr-4">Product</th>
                            <th scope="col" class="py-2 pr-4 text-right">Stock</th>
                            <th scope="col" class="py-2 pr-4 text-right">Reorder at</th>
                            <th scope="col" class="py-2 text-right">
                                <span class="sr-only">Actions</span>
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse ($lowStockProducts as $product)
                            <tr>
                                <td class="py-3 pr-4">
                                    <p class="font-medium text-slate-900">{{ $product->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $product->sku }}</p>
                                </td>

                                <td class="py-3 pr-4 text-right">
                                    <span class="font-semibold {{ $product->stock_quantity === 0 ? 'text-rose-600' : 'text-amber-600' }}">
                                        {{ $product->stock_quantity }}
                                    </span>
                                </td>

                                <td class="py-3 pr-4 text-right text-slate-600">{{ $product->reorder_level }}</td>

                                <td class="py-3 text-right">
                                    {{-- Points at the product for now; once the
                                         stock module lands this becomes the
                                         "record stock in" form for the item. --}}
                                    <a
                                        href="{{ route('products.index', ['search' => $product->sku]) }}"
                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                                    >
                                        <x-icon name="plus" class="h-3.5 w-3.5" />
                                        Restock
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <x-empty-state
                                        icon="check"
                                        title="Every shelf is healthy"
                                        description="Nothing is running low. Every product is above its alert level."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Recent sales" description="The last five sales through the till.">
            <x-slot name="actions">
                <a
                    href="{{ route('sales.index') }}"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 transition hover:text-emerald-800"
                >
                    View all
                    <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                </a>
            </x-slot>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th scope="col" class="py-2 pr-4">Invoice</th>
                            <th scope="col" class="py-2 pr-4">Customer</th>
                            <th scope="col" class="py-2 pr-4 text-right">Total</th>
                            <th scope="col" class="py-2 pr-4">Paid by</th>
                            <th scope="col" class="py-2">When</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentSales as $sale)
                            <tr>
                                <td class="whitespace-nowrap py-3 pr-4 font-medium text-slate-900">
                                    {{ $sale->invoice_number }}
                                </td>

                                <td class="py-3 pr-4 text-slate-600">
                                    {{ $sale->customer?->name ?? 'Walk-in' }}
                                </td>

                                <td class="whitespace-nowrap py-3 pr-4 text-right font-semibold text-slate-900">
                                    {{ format_ksh($sale->total) }}
                                </td>

                                <td class="py-3 pr-4">
                                    <x-payment-badge :method="$sale->payment_method" />
                                </td>

                                <td
                                    class="whitespace-nowrap py-3 text-xs text-slate-500"
                                    title="{{ $sale->created_at->format('j M Y, H:i') }}"
                                >
                                    <span class="inline-flex items-center gap-1">
                                        <x-icon name="clock" class="h-3.5 w-3.5" />
                                        {{ $sale->created_at->diffForHumans() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-empty-state
                                        icon="shopping-cart"
                                        title="No sales yet"
                                        description="They will appear here as soon as the till starts ringing."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>

    {{-- Row 4: what is selling, and who owes us money. --}}
    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
        <x-card title="Top products this month" description="Ranked by units sold.">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th scope="col" class="py-2 pr-4">Product</th>
                            <th scope="col" class="py-2 pr-4 text-right">Sold</th>
                            <th scope="col" class="py-2 text-right">Revenue</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse ($topProducts as $product)
                            <tr>
                                <td class="py-3 pr-4 font-medium text-slate-900">{{ $product['name'] }}</td>
                                <td class="py-3 pr-4 text-right text-slate-600">{{ $product['quantity_sold'] }}</td>
                                <td class="whitespace-nowrap py-3 text-right font-semibold text-slate-900">
                                    {{ format_ksh($product['revenue']) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3">
                                    <x-empty-state
                                        icon="chart-bar"
                                        title="Nothing sold this month yet"
                                        description="Top products will be ranked here once sales come in."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Outstanding debts" description="Money customers still owe the shop.">
            <x-slot name="actions">
                <a
                    href="{{ route('debts.index') }}"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 transition hover:text-emerald-800"
                >
                    View all
                    <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                </a>
            </x-slot>

            <div class="flex flex-wrap items-end justify-between gap-6">
                <div>
                    <p class="text-sm text-slate-500">Total owed</p>
                    <p class="mt-1 text-3xl font-bold tracking-tight text-slate-900">
                        {{ format_ksh($debtSummary['total_owed']) }}
                    </p>
                </div>

                <div class="text-right">
                    <p class="text-sm text-slate-500">Debtors</p>
                    <p class="mt-1 text-3xl font-bold tracking-tight text-slate-900">
                        {{ $debtSummary['debtor_count'] }}
                    </p>
                </div>
            </div>

            <p class="mt-4 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                @if ($debtSummary['debtor_count'] === 0)
                    Nobody owes the shop anything at the moment.
                @else
                    Counting every customer with an unpaid or part-paid debt. Part-paid debts stay on the list until they are cleared.
                @endif
            </p>
        </x-card>
    </div>

    {{-- Chart.js is loaded from a CDN so there is nothing extra to bundle for
         the free hosting the project targets. --}}
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

        <script>
            (function () {
                // If the CDN cannot be reached, the dashboard still renders
                // normally - it just loses the two charts.
                if (typeof Chart === 'undefined') {
                    return;
                }

                Chart.defaults.font.family = "'Figtree', ui-sans-serif, system-ui, sans-serif";
                Chart.defaults.color = '#64748b';

                const money = (value) => 'KSh ' + Number(value).toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                });

                const gridColour = 'rgba(148, 163, 184, 0.25)';

                const salesTrend = @json($salesTrend);
                const profitTrend = @json($profitTrend);

                new Chart(document.getElementById('salesTrendChart'), {
                    type: 'bar',
                    data: {
                        labels: salesTrend.labels,
                        datasets: [{
                            label: 'Sales',
                            data: salesTrend.values,
                            backgroundColor: 'rgba(16, 185, 129, 0.85)',
                            hoverBackgroundColor: 'rgba(5, 150, 105, 1)',
                            borderRadius: 6,
                            maxBarThickness: 44,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: { label: (context) => money(context.parsed.y) },
                            },
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: gridColour },
                                ticks: { callback: (value) => money(value) },
                            },
                            x: { grid: { display: false } },
                        },
                    },
                });

                new Chart(document.getElementById('profitTrendChart'), {
                    type: 'line',
                    data: {
                        labels: profitTrend.labels,
                        datasets: [{
                            label: 'Profit',
                            data: profitTrend.values,
                            borderColor: 'rgb(14, 165, 233)',
                            backgroundColor: 'rgba(14, 165, 233, 0.12)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.35,
                            pointRadius: 0,
                            pointHoverRadius: 4,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: { label: (context) => money(context.parsed.y) },
                            },
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: gridColour },
                                ticks: { callback: (value) => money(value) },
                            },
                            x: {
                                grid: { display: false },
                                ticks: { maxTicksLimit: 8, maxRotation: 0 },
                            },
                        },
                    },
                });
            })();
        </script>
    @endpush
</x-app-layout>
