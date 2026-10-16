<x-app-layout title="Inventory report">
    <x-page-header
        title="Inventory report"
        description="What is on the shelf, what it cost, and what is running out."
    >
        <x-slot name="actions">
            <x-report-actions :export="route('reports.low-stock.export', request()->query())" />
        </x-slot>
    </x-page-header>

    {{-- Filters ------------------------------------------------------------ --}}
    <x-card class="mb-6 print:hidden">
        <form method="GET" action="{{ route('reports.low-stock') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
            <div>
                <x-input-label for="category" value="Category" />
                <x-select-input id="category" name="category" class="mt-1 block w-full">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($filters['category'] === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </x-select-input>
            </div>

            <div>
                <x-input-label for="supplier" value="Supplier" />
                <x-select-input id="supplier" name="supplier" class="mt-1 block w-full">
                    <option value="">All suppliers</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected($filters['supplier'] === (string) $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </x-select-input>
            </div>

            <div>
                <x-input-label for="status" value="Stock level" />
                <x-select-input id="status" name="status" class="mt-1 block w-full">
                    <option value="" @selected($filters['status'] === '')>Everything</option>
                    <option value="low" @selected($filters['status'] === 'low')>Low stock only</option>
                    <option value="out" @selected($filters['status'] === 'out')>Out of stock only</option>
                </x-select-input>
            </div>

            <div class="flex items-center gap-2">
                <x-primary-button type="submit">
                    <x-icon name="funnel" class="h-4 w-4" />
                    Apply
                </x-primary-button>

                <x-link-button variant="secondary" :href="route('reports.low-stock')">Clear</x-link-button>
            </div>
        </form>
    </x-card>

    {{-- The headlines ------------------------------------------------------- --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <x-stat-card label="Products" :value="number_format($summary['products'])" icon="cube" tone="sky" hint="Matching the filters" />
        <x-stat-card label="Stock value" :value="format_ksh($summary['buying_value'])" icon="banknotes" tone="emerald" hint="What it cost to buy" />
        <x-stat-card label="Potential revenue" :value="format_ksh($summary['selling_value'])" icon="arrow-trending-up" tone="sky" hint="If everything sells" />
        <x-stat-card label="Low stock" :value="number_format($summary['low'])" icon="exclamation-triangle" tone="amber" hint="At or below reorder level" />
        <x-stat-card label="Out of stock" :value="number_format($summary['out'])" icon="archive-box" tone="rose" hint="Nothing on the shelf" />
    </div>

    {{-- The chart ----------------------------------------------------------- --}}
    <x-card class="mb-6" title="Stock value by category" description="What is tied up in stock, at buying price.">
        <div class="relative h-72">
            <x-skeleton variant="chart" data-chart-skeleton class="absolute inset-0" />
            <canvas id="stockValueChart" role="img" aria-label="Bar chart of stock value at buying price, by category"></canvas>
        </div>
    </x-card>

    {{-- The detail ---------------------------------------------------------- --}}
    <x-card title="Products" description="Out-of-stock and low-stock items are listed first and highlighted.">
        @if (count($rows) === 0)
            <x-empty-state
                icon="archive-box"
                title="No products match these filters"
                description="Try widening the category or status filter to see more."
            />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-3 py-2">Product</th>
                            <th class="px-3 py-2">Category</th>
                            <th class="px-3 py-2 text-right">Stock</th>
                            <th class="px-3 py-2 text-right">Reorder</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2 text-right">Buying value</th>
                            <th class="px-3 py-2 text-right">Selling value</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rows as $row)
                            <tr class="{{ match ($row['status']) { 'out' => 'bg-rose-50', 'low' => 'bg-amber-50', default => 'hover:bg-slate-50' } }}">
                                <td class="px-3 py-2">
                                    <a href="{{ route('products.show', $row['id']) }}" class="font-medium text-slate-900 hover:text-emerald-700">
                                        {{ $row['name'] }}
                                    </a>
                                    <p class="text-xs text-slate-500">{{ $row['sku'] }}</p>
                                </td>

                                <td class="px-3 py-2 text-slate-600">{{ $row['category'] }}</td>

                                <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums text-slate-900">
                                    {{ $row['stock'] }}
                                </td>

                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-slate-600">
                                    {{ $row['reorder'] }}
                                </td>

                                <td class="px-3 py-2">
                                    @php
                                        $badge = match ($row['status']) {
                                            'out' => ['Out of stock', 'bg-rose-100 text-rose-800 ring-rose-600/20'],
                                            'low' => ['Low stock', 'bg-amber-100 text-amber-800 ring-amber-600/20'],
                                            default => ['In stock', 'bg-emerald-100 text-emerald-800 ring-emerald-600/20'],
                                        };
                                    @endphp

                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $badge[1] }}">
                                        {{ $badge[0] }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-slate-600">
                                    {{ format_ksh($row['buying_value']) }}
                                </td>

                                <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums text-slate-900">
                                    {{ format_ksh($row['selling_value']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                    <tfoot>
                        <tr class="border-t-2 border-slate-300 font-semibold text-slate-900">
                            <td class="px-3 py-2" colspan="5">Total ({{ number_format($summary['products']) }} products)</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ format_ksh($summary['buying_value']) }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ format_ksh($summary['selling_value']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-card>

    @push('scripts')
        @once
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        @endonce

        <script>
            (function () {
                if (typeof Chart === 'undefined') {
                    return;
                }

                Chart.defaults.font.family = "'Figtree', ui-sans-serif, system-ui, sans-serif";
                Chart.defaults.color = '#64748b';

                const money = (value) => 'KSh ' + Number(value).toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                });

                const stockValue = @json($chart);

                new Chart(document.getElementById('stockValueChart'), {
                    type: 'bar',
                    data: {
                        labels: stockValue.labels,
                        datasets: [{
                            label: 'Stock value',
                            data: stockValue.values,
                            backgroundColor: 'rgba(16, 185, 129, 0.85)',
                            hoverBackgroundColor: 'rgba(5, 150, 105, 1)',
                            borderRadius: 6,
                            maxBarThickness: 56,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: { callbacks: { label: (context) => money(context.parsed.y) } },
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: 'rgba(148, 163, 184, 0.25)' },
                                ticks: { callback: (value) => money(value) },
                            },
                            x: { grid: { display: false }, ticks: { maxRotation: 0 } },
                        },
                    },
                });
            })();
        </script>
    @endpush
</x-app-layout>
