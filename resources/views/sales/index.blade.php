<x-app-layout>
    <x-page-header
        title="Sales"
        description="Every sale rung up at the till, with its payment method and status."
    >
        <x-slot name="actions">
            <x-link-button :href="route('sales.create')">
                <x-icon name="plus" class="h-4 w-4" />
                New sale
            </x-link-button>
        </x-slot>
    </x-page-header>

    {{-- Takings at a glance ------------------------------------------------ --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card
            label="Sales today"
            :value="format_ksh($summary['today'])"
            icon="banknotes"
            tone="emerald"
            hint="Completed sales since midnight"
        />

        <x-stat-card
            label="Sales this month"
            :value="format_ksh($summary['month'])"
            icon="chart-bar"
            tone="sky"
            hint="Since the first of the month"
        />

        <x-stat-card
            label="Matching this filter"
            :value="format_ksh($summary['filtered'])"
            icon="funnel"
            tone="amber"
            hint="Cancelled sales are left out"
        />
    </div>

    {{-- Filters ----------------------------------------------------------- --}}
    <x-card class="mb-6">
        <form method="GET" action="{{ route('sales.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <x-input-label for="filter-from" value="From" />
                <x-text-input id="filter-from" name="from" type="date" class="mt-1 block w-full" :value="$filters['from']" />
            </div>

            <div>
                <x-input-label for="filter-to" value="To" />
                <x-text-input id="filter-to" name="to" type="date" class="mt-1 block w-full" :value="$filters['to']" />
            </div>

            <div>
                <x-input-label for="filter-payment" value="Payment method" />
                <x-select-input id="filter-payment" name="payment" class="mt-1 block w-full">
                    <option value="">Any method</option>
                    @foreach (App\Enums\PaymentMethod::cases() as $method)
                        <option value="{{ $method->value }}" @selected($filters['payment'] === $method->value)>{{ $method->label() }}</option>
                    @endforeach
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
                <x-input-label for="filter-cashier" value="Served by" />
                <x-select-input id="filter-cashier" name="cashier" class="mt-1 block w-full">
                    <option value="">Anyone</option>
                    @foreach ($cashiers as $cashier)
                        <option value="{{ $cashier->id }}" @selected($filters['cashier'] === (string) $cashier->id)>{{ $cashier->name }}</option>
                    @endforeach
                </x-select-input>
            </div>

            <div>
                <x-input-label for="filter-status" value="Status" />
                <x-select-input id="filter-status" name="status" class="mt-1 block w-full">
                    <option value="">Any status</option>
                    @foreach (App\Enums\SaleStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </x-select-input>
            </div>

            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-3">
                <x-primary-button type="submit">
                    <x-icon name="funnel" class="h-4 w-4" />
                    Filter
                </x-primary-button>

                <x-link-button variant="secondary" :href="route('sales.index')">Clear</x-link-button>
            </div>
        </form>
    </x-card>

    {{-- The sales table --------------------------------------------------- --}}
    <x-card title="Sales" :description="'Showing '.$sales->total().' matching '.\Illuminate\Support\Str::plural('sale', $sales->total()).'.'">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <th class="px-3 py-2">Invoice</th>
                        <th class="px-3 py-2">Date</th>
                        <th class="px-3 py-2">Customer</th>
                        <th class="px-3 py-2 text-center">Items</th>
                        <th class="px-3 py-2 text-right">Total</th>
                        <th class="px-3 py-2">Payment</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2 text-right">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($sales as $sale)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-3 py-2 font-mono text-xs font-medium text-slate-900">
                                {{ $sale->invoice_number }}
                            </td>

                            <td class="whitespace-nowrap px-3 py-2 text-slate-600">
                                {{ $sale->created_at->format('d M Y, H:i') }}
                            </td>

                            <td class="px-3 py-2 text-slate-700">
                                {{ $sale->customer?->name ?? 'Walk-in' }}
                            </td>

                            <td class="px-3 py-2 text-center tabular-nums text-slate-600">
                                {{ $sale->sale_items_count }}
                            </td>

                            <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums text-slate-900">
                                {{ format_ksh($sale->total) }}
                            </td>

                            <td class="px-3 py-2">
                                <x-payment-badge :method="$sale->payment_method" />
                            </td>

                            <td class="px-3 py-2">
                                <x-sale-status-badge :status="$sale->status" />
                            </td>

                            <td class="px-3 py-2">
                                <div class="flex items-center justify-end gap-1">
                                    <a
                                        href="{{ route('sales.show', $sale) }}"
                                        class="rounded p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                        title="View sale"
                                    >
                                        <x-icon name="eye" class="h-4 w-4" />
                                        <span class="sr-only">View {{ $sale->invoice_number }}</span>
                                    </a>

                                    <a
                                        href="{{ route('sales.receipt', $sale) }}"
                                        class="rounded p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                        title="Receipt"
                                    >
                                        <x-icon name="printer" class="h-4 w-4" />
                                        <span class="sr-only">Receipt for {{ $sale->invoice_number }}</span>
                                    </a>

                                    @can('cancel', $sale)
                                        <form
                                            method="POST"
                                            action="{{ route('sales.cancel', $sale) }}"
                                            data-confirm="Cancel {{ $sale->invoice_number }}? Its stock will be returned and any debt removed."
                                            onsubmit="return confirm(this.dataset.confirm)"
                                        >
                                            @csrf

                                            <button
                                                type="submit"
                                                class="rounded p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                                title="Cancel sale"
                                            >
                                                <x-icon name="x-mark" class="h-4 w-4" />
                                                <span class="sr-only">Cancel {{ $sale->invoice_number }}</span>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-empty-state
                                    icon="shopping-cart"
                                    title="No sales match that filter"
                                    description="Clear the filters, or ring up a new sale at the till."
                                >
                                    <x-slot name="actions">
                                        <x-link-button :href="route('sales.create')">
                                            <x-icon name="plus" class="h-4 w-4" />
                                            New sale
                                        </x-link-button>
                                    </x-slot>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    <div class="mt-4">
        {{ $sales->links() }}
    </div>

    <p class="mt-2 text-xs text-slate-500">
        Showing {{ $sales->firstItem() ?? 0 }} to {{ $sales->lastItem() ?? 0 }} of {{ $sales->total() }} sales.
    </p>
</x-app-layout>
