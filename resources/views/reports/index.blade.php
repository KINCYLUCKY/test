<x-app-layout>
    <x-page-header
        title="Reports"
        description="What sold, what is running out, and where the money went."
    />

    @php
        // One entry per report, so the hub is a single list to read and edit.
        $reports = [
            [
                'title' => 'Daily sales',
                'description' => 'Takings, transactions, profit and VAT day by day, with how each sale was paid.',
                'route' => route('reports.daily-sales'),
                'icon' => 'banknotes',
            ],
            [
                'title' => 'Inventory & low stock',
                'description' => 'Stock on hand, what it cost, what it could sell for, and what needs reordering.',
                'route' => route('reports.low-stock'),
                'icon' => 'archive-box',
            ],
            [
                'title' => 'Profit & margin',
                'description' => 'Which products actually make money, ranked by profit, with their margin.',
                'route' => route('reports.profit'),
                'icon' => 'arrow-trending-up',
            ],
            [
                'title' => 'Purchases by supplier',
                'description' => 'How much stock came in from each supplier, and what it cost the shop.',
                'route' => route('reports.purchases'),
                'icon' => 'truck',
            ],
            [
                'title' => 'Sales by cashier',
                'description' => 'Who rang up the most, how many sales each made and the average basket.',
                'route' => route('reports.cashiers'),
                'icon' => 'users',
            ],
            [
                'title' => 'Debtors aging',
                'description' => 'What each customer still owes, grouped by how long the debt has been outstanding.',
                'route' => route('debts.aging'),
                'icon' => 'clock',
            ],
        ];
    @endphp

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($reports as $report)
            <a
                href="{{ $report['route'] }}"
                class="group flex flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-300 hover:shadow-md"
            >
                <span class="flex h-11 w-11 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                    <x-icon :name="$report['icon']" class="h-6 w-6" />
                </span>

                <h2 class="mt-4 text-sm font-semibold text-slate-900 group-hover:text-emerald-700">
                    {{ $report['title'] }}
                </h2>

                <p class="mt-1 flex-1 text-xs text-slate-500">
                    {{ $report['description'] }}
                </p>

                <span class="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-emerald-700">
                    Open report
                    <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                </span>
            </a>
        @endforeach
    </div>

    <x-card class="mt-6">
        <p class="text-sm text-slate-600">
            Every report has a date range or a product filter, an <strong>Export CSV</strong> button
            for a spreadsheet and a <strong>Print</strong> button for a clean paper copy. The
            figures behind them are cached for ten minutes so moving between reports stays quick.
        </p>
    </x-card>
</x-app-layout>
