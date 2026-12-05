<x-app-layout>
    <x-page-header
        title="{{ $customer->name }}"
        description="Everything this customer has bought, and everything they still owe."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('customers.index')">
                <x-icon name="arrow-uturn-left" class="h-4 w-4" />
                All customers
            </x-link-button>

            @if ($customer->owesMoney() && $customer->smsPhone() !== '')
                <x-link-button variant="secondary" :href="$customer->smsReminderUrl($businessName)">
                    <x-icon name="chat-bubble-left" class="h-4 w-4" />
                    Send reminder
                </x-link-button>
            @endif

            <x-link-button :href="route('customers.edit', $customer)">
                <x-icon name="pencil-square" class="h-4 w-4" />
                Edit
            </x-link-button>
        </x-slot>
    </x-page-header>

    {{-- This customer in numbers ------------------------------------------- --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card
            label="Total spent"
            :value="format_ksh($totalSpent)"
            icon="banknotes"
            tone="emerald"
            hint="Cancelled sales are left out"
        />

        <x-stat-card
            label="Outstanding"
            :value="format_ksh($outstanding)"
            icon="exclamation-triangle"
            :tone="$outstanding > 0 ? 'rose' : 'sky'"
            hint="Still owed across unpaid debts"
        />

        <x-stat-card
            label="Customer since"
            :value="$customer->created_at->format('d M Y')"
            icon="clock"
            tone="sky"
            hint="When they were added to the book"
        />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- History --}}
        <div class="space-y-6 lg:col-span-2">
            <x-card
                title="Purchase history"
                :description="$sales->count() > 0 ? 'The most recent sales to this customer.' : null"
            >
                @if ($sales->isEmpty())
                    <p class="text-sm text-slate-500">This customer has not bought anything yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead>
                                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <th class="px-3 py-2">Invoice</th>
                                    <th class="px-3 py-2">Date</th>
                                    <th class="px-3 py-2 text-center">Items</th>
                                    <th class="px-3 py-2 text-right">Total</th>
                                    <th class="px-3 py-2">Payment</th>
                                    <th class="px-3 py-2">Status</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @foreach ($sales as $sale)
                                    <tr class="hover:bg-slate-50">
                                        <td class="whitespace-nowrap px-3 py-2 font-mono text-xs font-medium">
                                            <a href="{{ route('sales.show', $sale) }}" class="text-slate-900 hover:text-emerald-700">
                                                {{ $sale->invoice_number }}
                                            </a>
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-2 text-slate-600">
                                            {{ $sale->created_at->format('d M Y') }}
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
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3 text-right">
                        <a href="{{ route('sales.index', ['customer' => $customer->id]) }}" class="text-xs font-medium text-emerald-700 hover:text-emerald-800">
                            See every sale &rarr;
                        </a>
                    </div>
                @endif
            </x-card>

            <x-card title="Debt history">
                @if ($debts->isEmpty())
                    <p class="text-sm text-slate-500">This customer has never bought on credit.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead>
                                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <th class="px-3 py-2">Raised</th>
                                    <th class="px-3 py-2 text-right">Original</th>
                                    <th class="px-3 py-2 text-right">Balance</th>
                                    <th class="px-3 py-2">Due</th>
                                    <th class="px-3 py-2">Status</th>
                                    <th class="px-3 py-2 text-right">Actions</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @foreach ($debts as $debt)
                                    <tr class="hover:bg-slate-50">
                                        <td class="whitespace-nowrap px-3 py-2 text-slate-600">
                                            {{ $debt->created_at->format('d M Y') }}
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-slate-600">
                                            {{ format_ksh($debt->original_amount) }}
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums text-slate-900">
                                            {{ format_ksh($debt->balance) }}
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-2 {{ $debt->isOverdue() ? 'font-medium text-rose-600' : 'text-slate-600' }}">
                                            {{ $debt->due_date?->format('d M Y') ?? '—' }}
                                        </td>

                                        <td class="px-3 py-2">
                                            <x-debt-status-badge :status="$debt->status" />
                                        </td>

                                        <td class="px-3 py-2 text-right">
                                            <a href="{{ route('debts.show', $debt) }}" class="text-xs font-medium text-emerald-700 hover:text-emerald-800">
                                                View
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3 text-right">
                        <a href="{{ route('debts.index', ['customer' => $customer->id]) }}" class="text-xs font-medium text-emerald-700 hover:text-emerald-800">
                            See every debt &rarr;
                        </a>
                    </div>
                @endif
            </x-card>
        </div>

        {{-- Contact details --}}
        <div class="space-y-6">
            <x-card title="Contact details">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-start gap-3">
                        <x-icon name="phone" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Phone</dt>
                            <dd class="text-slate-900">{{ $customer->phone }}</dd>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <x-icon name="envelope" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Email</dt>
                            <dd class="text-slate-900">{{ $customer->email ?: 'Not given' }}</dd>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <x-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Address</dt>
                            <dd class="text-slate-900">{{ $customer->address ?: 'Not given' }}</dd>
                        </div>
                    </div>

                    @if ($customer->notes)
                        <div class="border-t border-slate-200 pt-3">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Notes</dt>
                            <dd class="mt-0.5 whitespace-pre-line text-slate-700">{{ $customer->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </x-card>

            @if ($customer->owesMoney())
                <x-card title="What they owe">
                    <p class="text-sm text-slate-600">
                        Outstanding balance
                    </p>
                    <p class="mt-1 text-2xl font-bold tracking-tight text-rose-600">
                        {{ format_ksh($customer->credit_balance) }}
                    </p>

                    @if ($customer->smsPhone() !== '')
                        <div class="mt-4">
                            <x-link-button variant="secondary" :href="$customer->smsReminderUrl($businessName)" class="w-full">
                                <x-icon name="chat-bubble-left" class="h-4 w-4" />
                                Send SMS reminder
                            </x-link-button>
                            <p class="mt-2 text-center text-xs text-slate-500">
                                Opens your messaging app with the message ready to send.
                            </p>
                        </div>
                    @endif
                </x-card>
            @endif

            @can('delete', $customer)
                <x-card title="Archive">
                    <p class="text-xs text-slate-500">
                        Archiving hides the customer from the list but keeps their sales history.
                    </p>

                    <form
                        method="POST"
                        action="{{ route('customers.destroy', $customer) }}"
                        class="mt-3"
                        data-confirm="Archive {{ $customer->name }}? Their sales history is kept."
                        onsubmit="return confirm(this.dataset.confirm)"
                    >
                        @csrf
                        @method('DELETE')

                        <x-danger-button type="submit" class="w-full justify-center">
                            <x-icon name="trash" class="h-4 w-4" />
                            Archive customer
                        </x-danger-button>
                    </form>
                </x-card>
            @endcan
        </div>
    </div>
</x-app-layout>
