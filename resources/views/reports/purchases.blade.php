<x-app-layout title="Purchases by supplier">
    <x-page-header
        title="Purchases by supplier"
        :description="'Stock received from '.$filters['from'].' to '.$filters['to'].'.'"
    >
        <x-slot name="actions">
            <x-report-actions :export="route('reports.purchases.export', request()->query())" />
        </x-slot>
    </x-page-header>

    @php
        $quickRanges = [
            'This month' => [today()->startOfMonth(), today()],
            'Last 3 months' => [today()->subMonths(3), today()],
            'This year' => [today()->startOfYear(), today()],
        ];
    @endphp

    {{-- Filters ------------------------------------------------------------ --}}
    <x-card class="mb-6 print:hidden">
        <form method="GET" action="{{ route('reports.purchases') }}" class="space-y-4">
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
                        href="{{ route('reports.purchases', ['from' => $quickFrom->toDateString(), 'to' => $quickTo->toDateString()]) }}"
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
        <x-stat-card label="Total purchases" :value="format_ksh($summary['total'])" icon="banknotes" tone="emerald" hint="Value of stock received" />
        <x-stat-card label="Suppliers" :value="number_format($summary['suppliers'])" icon="truck" tone="sky" hint="Suppliers delivered from" />
        <x-stat-card label="Units received" :value="number_format($summary['units'])" icon="archive-box" tone="amber" hint="Total items into stock" />
        <x-stat-card label="Biggest supplier" :value="$summary['top']" icon="arrow-trending-up" tone="sky" hint="By value bought" />
    </div>

    {{-- The chart ----------------------------------------------------------- --}}
    <x-card class="mb-6" title="Top suppliers by value" description="Where the buying money went.">
        <div class="relative h-80">
            <x-skeleton variant="chart" data-chart-skeleton class="absolute inset-0" />
            <canvas id="supplierChart" role="img" aria-label="Horizontal bar chart of purchases by supplier"></canvas>
        </div>
    </x-card>

    {{-- The detail ---------------------------------------------------------- --}}
    <x-card title="All suppliers" description="Every supplier stocked from in this range.">
        @if (count($rows) === 0)
            <p class="text-sm text-slate-500">No stock was received in this range.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-3 py-2">Supplier</th>
                            <th class="px-3 py-2 text-right">Deliveries</th>
                            <th class="px-3 py-2 text-right">Units</th>
                            <th class="px-3 py-2 text-right">Value</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rows as $row)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2">
                                    @if ($row['supplier_id'])
                                        <a href="{{ route('suppliers.show', $row['supplier_id']) }}" class="font-medium text-slate-900 hover:text-emerald-700">
                                            {{ $row['name'] }}
                                        </a>
                                    @else
                                        <span class="font-medium text-slate-700">{{ $row['name'] }}</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-slate-600">{{ $row['deliveries'] }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-slate-600">{{ number_format($row['units']) }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums text-slate-900">{{ format_ksh($row['value']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>

                    <tfoot>
                        <tr class="border-t-2 border-slate-300 font-semibold text-slate-900">
                            <td class="px-3 py-2">Total</td>
                            <td class="px-3 py-2"></td>
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ number_format($summary['units']) }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ format_ksh($summary['total']) }}</td>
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

                const suppliers = @json($chart);

                new Chart(document.getElementById('supplierChart'), {
                    type: 'bar',
                    data: {
                        labels: suppliers.labels,
                        datasets: [{
                            label: 'Purchases',
                            data: suppliers.values,
                            backgroundColor: 'rgba(16, 185, 129, 0.85)',
                            hoverBackgroundColor: 'rgba(5, 150, 105, 1)',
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
