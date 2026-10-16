<x-app-layout>
    <x-page-header
        title="Debts"
        description="Money owed to the shop by credit customers, and the payments coming back in."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('debts.aging')">
                <x-icon name="chart-bar" class="h-4 w-4" />
                Aging report
            </x-link-button>
        </x-slot>
    </x-page-header>

    {{-- The debts book at a glance ---------------------------------------- --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card
            label="Total owed"
            :value="format_ksh($summary['owed'])"
            icon="banknotes"
            tone="rose"
            hint="Unpaid and partly paid debts"
        />

        <x-stat-card
            label="Overdue"
            :value="format_ksh($summary['overdue'])"
            icon="exclamation-triangle"
            tone="amber"
            hint="Past the due date"
        />

        <x-stat-card
            label="Debtors"
            :value="number_format($summary['debtors'])"
            icon="users"
            tone="sky"
            hint="Customers who still owe money"
        />

        <x-stat-card
            label="Collected this month"
            :value="format_ksh($summary['collected'])"
            icon="arrow-down-tray"
            tone="emerald"
            hint="Payments taken since the 1st"
        />
    </div>

    {{-- Filters ----------------------------------------------------------- --}}
    <x-card class="mb-6">
        <form method="GET" action="{{ route('debts.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <x-input-label for="filter-status" value="Status" />
                <x-select-input id="filter-status" name="status" class="mt-1 block w-full">
                    <option value="outstanding" @selected($filters['status'] === 'outstanding')>Outstanding (unpaid &amp; partly paid)</option>
                    <option value="unpaid" @selected($filters['status'] === 'unpaid')>Unpaid</option>
                    <option value="partial" @selected($filters['status'] === 'partial')>Partly paid</option>
                    <option value="paid" @selected($filters['status'] === 'paid')>Paid</option>
                    <option value="all" @selected($filters['status'] === 'all')>All</option>
                </x-select-input>
            </div>

            <div>
                <x-input-label for="filter-customer" value="Customer" />
                <x-select-input id="filter-customer" name="customer" class="mt-1 block w-full">
                    <option value="">Anyone</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected($filters['customer'] === (string) $customer->id)>
                            {{ $customer->name }} ({{ $customer->phone }})
                        </option>
                    @endforeach
                </x-select-input>
            </div>

            <div>
                <x-input-label for="filter-from" value="Raised from" />
                <x-text-input id="filter-from" name="from" type="date" class="mt-1 block w-full" :value="$filters['from']" />
            </div>

            <div>
                <x-input-label for="filter-to" value="Raised to" />
                <x-text-input id="filter-to" name="to" type="date" class="mt-1 block w-full" :value="$filters['to']" />
            </div>

            <div class="flex items-end">
                <label class="flex cursor-pointer items-center gap-2 pb-2">
                    <input
                        type="checkbox"
                        name="overdue"
                        value="1"
                        class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                        @checked($filters['overdue'] === '1')
                    >
                    <span class="text-sm text-slate-700">Overdue only</span>
                </label>
            </div>

            <div class="flex items-end gap-2">
                <x-primary-button type="submit">
                    <x-icon name="funnel" class="h-4 w-4" />
                    Filter
                </x-primary-button>

                <x-link-button variant="secondary" :href="route('debts.index')">Clear</x-link-button>
            </div>
        </form>
    </x-card>

    {{-- The list ---------------------------------------------------------- --}}
    <x-card title="Debts">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <th class="px-3 py-2">Customer</th>
                        <th class="px-3 py-2">Invoice</th>
                        <th class="px-3 py-2 text-right">Original</th>
                        <th class="px-3 py-2 text-right">Paid</th>
                        <th class="px-3 py-2 text-right">Balance</th>
                        <th class="px-3 py-2">Due date</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2 text-right">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($debts as $debt)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2">
                                @if ($debt->customer)
                                    <a href="{{ route('customers.show', $debt->customer) }}" class="font-medium text-slate-900 hover:text-emerald-700">
                                        {{ $debt->customer->name }}
                                    </a>
                                    <p class="text-xs text-slate-500">{{ $debt->customer->phone }}</p>
                                @else
                                    <span class="text-slate-500">Deleted customer</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-3 py-2 font-mono text-xs">
                                @if ($debt->sale)
                                    <a href="{{ route('sales.show', $debt->sale) }}" class="text-slate-900 hover:text-emerald-700">
                                        {{ $debt->sale->invoice_number }}
                                    </a>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-slate-600">
                                {{ format_ksh($debt->original_amount) }}
                            </td>

                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-slate-600">
                                {{ format_ksh($debt->amount_paid) }}
                            </td>

                            <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums text-slate-900">
                                {{ format_ksh($debt->balance) }}
                            </td>

                            <td class="whitespace-nowrap px-3 py-2 {{ $debt->isOverdue() ? 'font-medium text-rose-600' : 'text-slate-600' }}">
                                {{ $debt->due_date?->format('d M Y') ?? '—' }}
                                @if ($debt->isOverdue())
                                    <span class="ml-1 text-xs">({{ $debt->ageInDays() }} days)</span>
                                @endif
                            </td>

                            <td class="px-3 py-2">
                                <x-debt-status-badge :status="$debt->status" />
                            </td>

                            <td class="px-3 py-2 text-right">
                                <a
                                    href="{{ route('debts.show', $debt) }}"
                                    class="rounded p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                    title="View debt"
                                >
                                    <x-icon name="eye" class="h-4 w-4" />
                                    <span class="sr-only">View debt</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-empty-state
                                    icon="banknotes"
                                    title="No debts match that filter"
                                    description="Nothing is owed for the filter you chose. Well done."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    <div class="mt-4">
        {{ $debts->links() }}
    </div>

    <p class="mt-2 text-xs text-slate-500">
        Showing {{ $debts->firstItem() ?? 0 }} to {{ $debts->lastItem() ?? 0 }} of {{ $debts->total() }} debts.
    </p>
</x-app-layout>
