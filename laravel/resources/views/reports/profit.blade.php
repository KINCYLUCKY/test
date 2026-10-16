<x-app-layout title="Profit & margin report">
    <x-page-header
        title="Profit & margin report"
        :description="'Revenue, cost and profit from '.$filters['from'].' to '.$filters['to'].'.'"
    >
        <x-slot name="actions">
            <x-report-actions :export="route('reports.profit.export', request()->query())" />
        </x-slot>
    </x-page-header>

    @php
        // The quick ranges keep the category and sort the user has chosen.
        $shared = array_filter([
            'category' => $filters['category'],
            'sort' => $filters['sort'],
            'direction' => $filters['direction'],
        ]);

        $quickRanges = [
            'Today' => [today(), today()],
            'Last 7 days' => [today()->subDays(6), today()],
            'Last 30 days' => [today()->subDays(29), today()],
            'This month' => [today()->startOfMonth(), today()],
        ];
    @endphp

    {{-- Filters ------------------------------------------------------------ --}}
    <x-card class="mb-6 print:hidden">
        <form method="GET" action="{{ route('reports.profit') }}" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 lg:max-w-3xl">
                <div>
                    <x-input-label for="from" value="From" />
                    <x-text-input id="from" name="from" type="date" class="mt-1 block w-full" :value="$filters['from']" />
                </div>

                <div>
                    <x-input-label for="to" value="To" />
                    <x-text-input id="to" name="to" type="date" class="mt-1 block w-full" :value="$filters['to']" />
                </div>

                <div>
                    <x-input-label for="category" value="Category" />
                    <x-select-input id="category" name="category" class="mt-1 block w-full">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($filters['category'] === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </x-select-input>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-primary-button type="submit">
                    <x-icon name="funnel" class="h-4 w-4" />
                    Apply
                </x-primary-button>

                <span class="text-xs text-slate-400">Quick ranges:</span>

                @foreach ($quickRanges as $label => [$quickFrom, $quickTo])
                    <a
                        href="{{ route('reports.profit', array_merge($shared, ['from' => $quickFrom->toDateString(), 'to' => $quickTo->toDateString()])) }}"
                        class="rounded-full border border-slate-300 bg-white px-3 py-1 text-xs font-medium text-slate-600 transition hover:border-emerald-300 hover:text-emerald-700"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </form>
    </x-card>

    {{-- The headlines ------------------------------------------------------- --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Total revenue" :value="format_ksh($summary['revenue'])" icon="banknotes" tone="emerald" hint="What customers paid, VAT excluded from cost" />
        <x-stat-card label="Total cost" :value="format_ksh($summary['cost'])" icon="archive-box" tone="amber" hint="What the goods cost the shop" />
        <x-stat-card label="Gross profit" :value="format_ksh($summary['profit'])" icon="arrow-trending-up" tone="sky" hint="Revenue less cost" />
        <x-stat-card label="Average margin" :value="number_format($summary['margin'], 2).'%'" icon="chart-bar" tone="sky" hint="Profit over cost across all lines" />
    </div>

    {{-- The chart ----------------------------------------------------------- --}}
    <x-card class="mb-6" title="Top 10 products by profit" description="Where this period's profit actually came from.">
        <div class="relative h-80">
            <x-skeleton variant="chart" data-chart-skeleton class="absolute inset-0" />
            <canvas id="topProfitChart" role="img" aria-label="Horizontal bar chart of the ten most profitable products"></canvas>
        </div>
    </x-card>

    {{-- The detail ---------------------------------------------------------- --}}
    <x-card
        title="Products sold"
        :description="$summary['products'] > 0 ? $summary['products'].' products sold in this range. Click a heading to sort.' : null"
    >
        @if (count($rows) === 0)
            <p class="text-sm text-slate-500">Nothing sold in this range. Widen the dates or clear the category.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr>
                            <x-sortable-th column="name" label="Product" :sort="$filters['sort']" :direction="$filters['direction']" />
                            <x-sortable-th column="quantity" label="Qty sold" :sort="$filters['sort']" :direction="$filters['direction']" class="text-right" />
                            <x-sortable-th column="revenue" label="Revenue" :sort="$filters['sort']" :direction="$filters['direction']" class="text-right" />
                            <x-sortable-th column="cost" label="Cost" :sort="$filters['sort']" :direction="$filters['direction']" class="text-right" />
                            <x-sortable-th column="profit" label="Profit" :sort="$filters['sort']" :direction="$filters['direction']" class="text-right" />
                            <x-sortable-th column="margin" label="Margin %" :sort="$filters['sort']" :direction="$filters['direction']" class="text-right" />
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rows as $row)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <a href="{{ route('products.show', $row['product_id']) }}" class="font-medium text-slate-900 hover:text-emerald-700">
                                        {{ $row['name'] }}
                                    </a>
                                </td>

                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-600">{{ $row['quantity'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-600">{{ format_ksh($row['revenue']) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-600">{{ format_ksh($row['cost']) }}</td>

                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums {{ $row['profit'] < 0 ? 'text-rose-600' : 'text-slate-900' }}">
                                    {{ format_ksh($row['profit']) }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-600">
                                    {{ number_format($row['margin'], 2) }}%
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                    <tfoot>
                        <tr class="border-t-2 border-slate-300 font-semibold text-slate-900">
                            <td class="px-4 py-3" colspan="2">Total</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ format_ksh($summary['revenue']) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ format_ksh($summary['cost']) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ format_ksh($summary['profit']) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ number_format($summary['margin'], 2) }}%</td>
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

                const top = @json($chart);

                new Chart(document.getElementById('topProfitChart'), {
                    type: 'bar',
                    data: {
                        labels: top.labels,
                        datasets: [{
                            label: 'Profit',
                            data: top.values,
                            backgroundColor: 'rgba(14, 165, 233, 0.85)',
                            hoverBackgroundColor: 'rgba(2, 132, 199, 1)',
                            borderRadius: 4,
                            maxBarThickness: 28,
                        }],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: { callbacks: { label: (context) => money(context.parsed.x) } },
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                grid: { color: 'rgba(148, 163, 184, 0.25)' },
                                ticks: { callback: (value) => money(value) },
                            },
                            y: { grid: { display: false } },
                        },
                    },
                });
            })();
        </script>
    @endpush
</x-app-layout>
