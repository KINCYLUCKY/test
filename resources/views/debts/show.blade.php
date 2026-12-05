<x-app-layout>
    <x-page-header
        title="Debt for {{ $debt->customer?->name ?? 'a deleted customer' }}"
        description="Raised on {{ $debt->created_at->format('d M Y') }}. Payments are recorded here and go straight onto the customer's balance."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('debts.index')">
                <x-icon name="arrow-uturn-left" class="h-4 w-4" />
                All debts
            </x-link-button>

            @if ($debt->sale)
                <x-link-button variant="secondary" :href="route('sales.receipt', $debt->sale)">
                    <x-icon name="printer" class="h-4 w-4" />
                    Original receipt
                </x-link-button>
            @endif
        </x-slot>
    </x-page-header>

    @if ($debt->status === \App\Enums\DebtStatus::Paid)
        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
            This debt is settled in full. Nothing is owed on it any more.
        </div>
    @elseif ($debt->isOverdue())
        <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
            This debt is overdue: it was due on {{ $debt->due_date?->format('d M Y') }}, {{ $debt->ageInDays() }} days ago.
        </div>
    @endif

    {{-- This debt in numbers --------------------------------------------- --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card
            label="Original amount"
            :value="format_ksh($debt->original_amount)"
            icon="banknotes"
            tone="sky"
            hint="What was owed to begin with"
        />

        <x-stat-card
            label="Paid so far"
            :value="format_ksh($debt->amount_paid)"
            icon="arrow-down-tray"
            tone="emerald"
            hint="Across {{ $debt->debtPayments->count() }} {{ \Illuminate\Support\Str::plural('payment', $debt->debtPayments->count()) }}"
        />

        <x-stat-card
            label="Balance"
            :value="format_ksh($debt->balance)"
            icon="exclamation-triangle"
            :tone="$debt->balance > 0 ? 'rose' : 'emerald'"
            hint="Still owed today"
        />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Payments --}}
        <div class="space-y-6 lg:col-span-2">
            @if ($debt->status !== \App\Enums\DebtStatus::Paid)
                <x-card title="Record a payment">
                    <form method="POST" action="{{ route('debts.payments.store', $debt) }}" class="space-y-4">
                        @csrf

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <x-input-label for="amount" value="Amount (KSh)" />
                                <x-text-input
                                    id="amount"
                                    name="amount"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    max="{{ $debt->balance }}"
                                    class="mt-1 block w-full"
                                    :value="old('amount')"
                                    placeholder="0.00"
                                    required
                                />
                                <p class="mt-1 text-xs text-slate-500">
                                    Up to {{ format_ksh($debt->balance) }}.
                                    <button
                                        type="button"
                                        class="font-medium text-emerald-700 hover:text-emerald-800"
                                        onclick="document.getElementById('amount').value = '{{ $debt->balance }}'"
                                    >
                                        Pay the full balance
                                    </button>
                                </p>
                                <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="payment_method" value="How it was paid" />
                                <x-select-input id="payment_method" name="payment_method" class="mt-1 block w-full">
                                    @foreach ($methods as $method)
                                        <option value="{{ $method->value }}" @selected(old('payment_method') === $method->value)>
                                            {{ $method->label() }}
                                        </option>
                                    @endforeach
                                </x-select-input>
                                <x-input-error :messages="$errors->get('payment_method')" class="mt-1" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="notes" value="Notes (optional)" />
                            <x-textarea-input id="notes" name="notes" rows="2" class="mt-1 block w-full" placeholder="e.g. balance cleared in full">{{ old('notes') }}</x-textarea-input>
                            <x-input-error :messages="$errors->get('notes')" class="mt-1" />
                        </div>

                        <div class="flex justify-end">
                            <x-primary-button type="submit">
                                <x-icon name="check" class="h-4 w-4" />
                                Record payment
                            </x-primary-button>
                        </div>
                    </form>
                </x-card>
            @endif

            <x-card title="Payment history">
                @if ($debt->debtPayments->isEmpty())
                    <p class="text-sm text-slate-500">No payments have been taken against this debt yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead>
                                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <th class="px-3 py-2">Date</th>
                                    <th class="px-3 py-2">Method</th>
                                    <th class="px-3 py-2">Received by</th>
                                    <th class="px-3 py-2">Notes</th>
                                    <th class="px-3 py-2 text-right">Amount</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @foreach ($debt->debtPayments->sortByDesc('created_at') as $payment)
                                    <tr>
                                        <td class="whitespace-nowrap px-3 py-2 text-slate-600">
                                            {{ $payment->created_at->format('d M Y, H:i') }}
                                        </td>

                                        <td class="px-3 py-2">
                                            <x-payment-badge :method="$payment->payment_method" />
                                        </td>

                                        <td class="px-3 py-2 text-slate-600">{{ $payment->user?->name ?? '—' }}</td>

                                        <td class="px-3 py-2 text-slate-500">{{ $payment->notes ?: '—' }}</td>

                                        <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums text-emerald-700">
                                            {{ format_ksh($payment->amount) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

        {{-- Customer and debt details --}}
        <div class="space-y-6">
            <x-card title="Customer">
                @if ($debt->customer)
                    <dl class="space-y-2 text-sm">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Name</dt>
                            <dd class="text-slate-900">
                                <a href="{{ route('customers.show', $debt->customer) }}" class="hover:text-emerald-700">
                                    {{ $debt->customer->name }}
                                </a>
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Phone</dt>
                            <dd class="text-slate-900">{{ $debt->customer->phone }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Owes in total</dt>
                            <dd class="mt-0.5"><x-money-badge :amount="$debt->customer->credit_balance" /></dd>
                        </div>
                    </dl>

                    @if ($debt->customer->owesMoney() && $debt->customer->smsPhone() !== '')
                        <div class="mt-4">
                            <x-link-button variant="secondary" :href="$debt->customer->smsReminderUrl($businessName)" class="w-full">
                                <x-icon name="chat-bubble-left" class="h-4 w-4" />
                                Send SMS reminder
                            </x-link-button>
                        </div>
                    @endif
                @else
                    <p class="text-sm text-slate-500">This customer has since been removed.</p>
                @endif
            </x-card>

            <x-card title="Debt details">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Status</dt>
                        <dd><x-debt-status-badge :status="$debt->status" /></dd>
                    </div>

                    <div class="flex justify-between">
                        <dt class="text-slate-500">Due date</dt>
                        <dd class="{{ $debt->isOverdue() ? 'font-medium text-rose-600' : 'text-slate-900' }}">
                            {{ $debt->due_date?->format('d M Y') ?? 'Not set' }}
                        </dd>
                    </div>

                    <div class="flex justify-between">
                        <dt class="text-slate-500">Age</dt>
                        <dd class="text-slate-900">{{ $debt->ageInDays() }} days</dd>
                    </div>

                    <div class="flex justify-between">
                        <dt class="text-slate-500">Original sale</dt>
                        <dd>
                            @if ($debt->sale)
                                <a href="{{ route('sales.show', $debt->sale) }}" class="font-mono text-xs text-emerald-700 hover:text-emerald-800">
                                    {{ $debt->sale->invoice_number }}
                                </a>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </x-card>
        </div>
    </div>
</x-app-layout>
