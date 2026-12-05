<x-app-layout title="Sales by cashier">
    <x-page-header
        title="Sales by cashier"
        :description="'Who rang up what, from '.$filters['from'].' to '.$filters['to'].'.'"
    >
        <x-slot name="actions">
            <x-report-actions :export="route('reports.cashiers.export', request()->query())" />
        </x-slot>
    </x-page-header>

    @php
        $quickRanges = [
            'Today' => [today(), today()],
            'Last 30 days' => [today()->subDays(29), today()],
            'This month' => [today()->startOfMonth(), today()],
            'This year' => [today()->startOfYear(), today()],
        ];
    @endphp

    {{-- Filters ------------------------------------------------------------ --}}
    <x-card class="mb-6 print:hidden">
        <form method="GET" action="{{ route('reports.cashiers') }}" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:max-w-md">
                <div>
                    <x-input-label for="from" value="From" />
                    <x-text-input id="from" name="from" type="date" class="mt-1 block w-full" :value="$filters['from']" />
                </div>

                <div>
                    <x-input-label for="to" value="To" />
                    <x-text-input id="to" name="to" type="date" class="mt-1 block w-full" :value="$filters['to']" />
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
                        href="{{ route('reports.cashiers', ['from' => $quickFrom->toDateString(), 'to' => $quickTo->toDateString()]) }}"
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
        <x-stat-card label="Total sales" :value="format_ksh($summary['total'])" icon="banknotes" tone="emerald" hint="Across every cashier" />
        <x-stat-card label="Transactions" :value="number_format($summary['transactions'])" icon="shopping-cart" tone="sky" hint="Sales rung up in the range" />
        <x-stat-card label="Cashiers" :value="number_format($summary['cashiers'])" icon="users" tone="amber" hint="People who served a sale" />
        <x-stat-card label="Average sale" :value="format_ksh($summary['average'])" icon="chart-bar" tone="sky" hint="Takings divided by transactions" />
    </div>

    {{-- The chart ----------------------------------------------------------- --}}
    <x-card class="mb-6" title="Takings per cashier" description="Total sales each person rang up.">
        <div class="relative h-72">
            <x-skeleton variant="chart" data-chart-skeleton class="absolute inset-0" />
            <canvas id="cashierChart" role="img" aria-label="Bar chart of total sales by cashier"></canvas>
        </div>
    </x-card>

    {{-- The detail ---------------------------------------------------------- --}}
    <x-card title="The till, by person" description="Biggest takings first.">
        @if (count($rows) === 0)
            <p class="text-sm text-slate-500">No sales were rung up in this range.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-3 py-2">Cashier</th>
                            <th class="px-3 py-2 text-right">Sales</th>
                            <th class="px-3 py-2 text-right">Total sales</th>
                            <th class="px-3 py-2 text-right">Average sale</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rows as $row)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2 font-medium text-slate-900">{{ $row['name'] }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-slate-600">{{ $row['transactions'] }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums text-slate-900">{{ format_ksh($row['total']) }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-slate-600">{{ format_ksh($row['average']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>

                    <tfoot>
                        <tr class="border-t-2 border-slate-300 font-semibold text-slate-900">
                            <td class="px-3 py-2">Total</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ number_format($summary['transactions']) }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ format_ksh($summary['total']) }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ format_ksh($summary['average']) }}</td>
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

                const cashiers = @json($chart);

                new Chart(document.getElementById('cashierChart'), {
                    type: 'bar',
                    data: {
                        labels: cashiers.labels,
                        datasets: [{
                            label: 'Sales',
                            data: cashiers.values,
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
