<x-app-layout title="Daily sales report">
    <x-page-header
        title="Daily sales report"
        :description="'Takings from '.$rows[0]['label'].' to '.end($rows)['label'].'.'"
    >
        <x-slot name="actions">
            <x-report-actions :export="route('reports.daily-sales.export', request()->query())" />
        </x-slot>
    </x-page-header>

    @php
        // One-tap ranges, so the default "today" can be widened in a click
        // without typing two dates. Written as [label, from, to].
        $quickRanges = [
            'Today' => [today(), today()],
            'Last 7 days' => [today()->subDays(6), today()],
            'Last 30 days' => [today()->subDays(29), today()],
            'This month' => [today()->startOfMonth(), today()],
        ];
    @endphp

    {{-- Filters ------------------------------------------------------------ --}}
    <x-card class="mb-6 print:hidden">
        <form method="GET" action="{{ route('reports.daily-sales') }}" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:max-w-md">
                <div>
                    <x-input-label for="from" value="From" />
                    <x-text-input id="from" name="from" type="date" class="mt-1 block w-full" :value="$range['from']" />
                </div>

                <div>
                    <x-input-label for="to" value="To" />
                    <x-text-input id="to" name="to" type="date" class="mt-1 block w-full" :value="$range['to']" />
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
                        href="{{ route('reports.daily-sales', ['from' => $quickFrom->toDateString(), 'to' => $quickTo->toDateString()]) }}"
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
        <x-stat-card label="Total sales" :value="format_ksh($summary['gross'])" icon="banknotes" tone="emerald" hint="Gross takings, VAT included" />
        <x-stat-card label="Transactions" :value="number_format($summary['transactions'])" icon="shopping-cart" tone="sky" hint="Sales rung up in the range" />
        <x-stat-card label="Average sale" :value="format_ksh($summary['average'])" icon="chart-bar" tone="amber" hint="Takings divided by transactions" />
        <x-stat-card label="Gross profit" :value="format_ksh($summary['profit'])" icon="arrow-trending-up" tone="sky" hint="Selling price less cost of goods" />
    </div>

    {{-- The charts ---------------------------------------------------------- --}}
    <div class="mb-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
        <x-card class="lg:col-span-2" title="Sales per day" description="Gross takings for every day in the range.">
            <div class="relative h-72">
                <x-skeleton variant="chart" data-chart-skeleton class="absolute inset-0" />
                <canvas id="dailySalesChart" role="img" aria-label="Bar chart of gross sales for each day in the range"></canvas>
            </div>
        </x-card>

        <x-card title="How customers paid" description="Share of takings by payment method.">
            <div class="relative h-72">
                <x-skeleton variant="chart" data-chart-skeleton class="absolute inset-0" />
                <canvas id="paymentChart" role="img" aria-label="Doughnut chart of takings by payment method"></canvas>
            </div>
        </x-card>
    </div>

    {{-- The detail ---------------------------------------------------------- --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <x-card class="lg:col-span-2" title="Day by day" description="One row per day, including the quiet ones.">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-3 py-2">Date</th>
                            <th class="px-3 py-2 text-right">Sales</th>
                            <th class="px-3 py-2 text-right">Gross sales</th>
                            <th class="px-3 py-2 text-right">Profit</th>
                            <th class="px-3 py-2 text-right">VAT</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rows as $row)
                            <tr class="hover:bg-slate-50 {{ $row['gross'] == 0 ? 'text-slate-400' : '' }}">
                                <td class="whitespace-nowrap px-3 py-2 font-medium text-slate-700">{{ $row['label'] }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ $row['transactions'] }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ format_ksh($row['gross']) }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ format_ksh($row['profit']) }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ format_ksh($row['vat']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>

                    <tfoot>
                        <tr class="border-t-2 border-slate-300 font-semibold text-slate-900">
                            <td class="px-3 py-2">Total</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ number_format($summary['transactions']) }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ format_ksh($summary['gross']) }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ format_ksh($summary['profit']) }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ format_ksh($summary['vat']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-card>

        <x-card title="Payment methods" description="Takings split by how they were settled.">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-3 py-2">Method</th>
                            <th class="px-3 py-2 text-right">Sales</th>
                            <th class="px-3 py-2 text-right">Total</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach ($payments as $payment)
                            <tr class="{{ $payment['transactions'] === 0 ? 'text-slate-400' : '' }}">
                                <td class="px-3 py-2 font-medium text-slate-700">{{ $payment['label'] }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ $payment['transactions'] }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ format_ksh($payment['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>

    @push('scripts')
        @once
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        @endonce

        <script>
            (function () {
                // If the CDN cannot be reached the page still renders; it just
                // loses the two charts.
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
                const daily = @json($chart);
                const payments = @json(array_values(array_filter($payments, (fn ($p) => $p['transactions'] > 0))));

                new Chart(document.getElementById('dailySalesChart'), {
                    type: 'bar',
                    data: {
                        labels: daily.labels,
                        datasets: [{
                            label: 'Sales',
                            data: daily.values,
                            backgroundColor: 'rgba(16, 185, 129, 0.85)',
                            hoverBackgroundColor: 'rgba(5, 150, 105, 1)',
                            borderRadius: 4,
                            maxBarThickness: 40,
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
                                grid: { color: gridColour },
                                ticks: { callback: (value) => money(value) },
                            },
                            x: { grid: { display: false }, ticks: { maxTicksLimit: 12, maxRotation: 0 } },
                        },
                    },
                });

                new Chart(document.getElementById('paymentChart'), {
                    type: 'doughnut',
                    data: {
                        labels: payments.map((payment) => payment.label),
                        datasets: [{
                            data: payments.map((payment) => payment.total),
                            backgroundColor: ['rgba(16, 185, 129, 0.85)', 'rgba(14, 165, 233, 0.85)', 'rgba(244, 114, 182, 0.85)'],
                            borderWidth: 2,
                            borderColor: '#ffffff',
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                            tooltip: { callbacks: { label: (context) => context.label + ': ' + money(context.parsed) } },
                        },
                    },
                });
            })();
        </script>
    @endpush
</x-app-layout>
