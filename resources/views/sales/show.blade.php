<x-app-layout>
    <x-page-header
        title="Sale {{ $sale->invoice_number }}"
        :description="$sale->created_at->format('l, j F Y \a\t H:i')"
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('sales.index')">
                <x-icon name="arrow-uturn-left" class="h-4 w-4" />
                All sales
            </x-link-button>

            <x-link-button :href="route('sales.receipt', $sale)">
                <x-icon name="printer" class="h-4 w-4" />
                Receipt
            </x-link-button>

            @can('cancel', $sale)
                <form
                    method="POST"
                    action="{{ route('sales.cancel', $sale) }}"
                    data-confirm="Cancel {{ $sale->invoice_number }}? Its stock will be returned and any debt removed."
                    onsubmit="return confirm(this.dataset.confirm)"
                >
                    @csrf

                    <x-danger-button type="submit">
                        <x-icon name="x-mark" class="h-4 w-4" />
                        Cancel sale
                    </x-danger-button>
                </form>
            @endcan
        </x-slot>
    </x-page-header>

    @if ($sale->isCancelled())
        <div role="status" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
            This sale was cancelled. Its stock has been returned and it no longer counts towards takings.
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Items and totals --}}
        <div class="space-y-6 lg:col-span-2">
            <x-card title="Items sold">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <th class="px-3 py-2">Product</th>
                                <th class="px-3 py-2 text-center">Qty</th>
                                <th class="px-3 py-2 text-right">Unit price</th>
                                <th class="px-3 py-2 text-right">Subtotal</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach ($sale->saleItems as $item)
                                <tr>
                                    <td class="px-3 py-2">
                                        <span class="font-medium text-slate-900">{{ $item->product_name }}</span>
                                    </td>

                                    <td class="px-3 py-2 text-center tabular-nums text-slate-600">{{ $item->quantity }}</td>

                                    <td class="px-3 py-2 text-right tabular-nums text-slate-600">{{ format_ksh($item->unit_price) }}</td>

                                    <td class="px-3 py-2 text-right font-medium tabular-nums text-slate-900">{{ format_ksh($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>

            <x-card title="Totals">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-slate-600">Subtotal</dt>
                        <dd class="tabular-nums text-slate-900">{{ format_ksh($sale->subtotal) }}</dd>
                    </div>

                    @if ((float) $sale->discount > 0)
                        <div class="flex justify-between">
                            <dt class="text-slate-600">Discount</dt>
                            <dd class="tabular-nums text-rose-600">-{{ format_ksh($sale->discount) }}</dd>
                        </div>
                    @endif

                    @if ((float) $sale->vat_amount > 0)
                        <div class="flex justify-between">
                            <dt class="text-slate-600">VAT</dt>
                            <dd class="tabular-nums text-slate-900">{{ format_ksh($sale->vat_amount) }}</dd>
                        </div>
                    @endif

                    <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-bold">
                        <dt class="text-slate-900">Total</dt>
                        <dd class="tabular-nums text-slate-900">{{ format_ksh($sale->total) }}</dd>
                    </div>

                    <div class="flex justify-between pt-1">
                        <dt class="text-slate-600">Amount paid</dt>
                        <dd class="tabular-nums text-slate-900">{{ format_ksh($sale->amount_paid) }}</dd>
                    </div>

                    <div class="flex justify-between">
                        <dt class="text-slate-600">Change given</dt>
                        <dd class="tabular-nums text-slate-900">{{ format_ksh($sale->change_given) }}</dd>
                    </div>
                </dl>
            </x-card>
        </div>

        {{-- Details and debt --}}
        <div class="space-y-6">
            <x-card title="Details">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Customer</dt>
                        <dd class="mt-0.5 text-slate-900">{{ $sale->customer?->name ?? 'Walk-in customer' }}</dd>
                        @if ($sale->customer)
                            <dd class="text-xs text-slate-500">{{ $sale->customer->phone }}</dd>
                        @endif
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Served by</dt>
                        <dd class="mt-0.5 text-slate-900">{{ $sale->user?->name ?? 'Unknown' }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Payment</dt>
                        <dd class="mt-1"><x-payment-badge :method="$sale->payment_method" /></dd>
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Status</dt>
                        <dd class="mt-1"><x-sale-status-badge :status="$sale->status" /></dd>
                    </div>

                    @if ($sale->notes)
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Note</dt>
                            <dd class="mt-0.5 text-slate-900">{{ $sale->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </x-card>

            @if ($sale->debt)
                <x-card title="Credit raised">
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-slate-600">Amount owed</dt>
                            <dd class="tabular-nums text-slate-900">{{ format_ksh($sale->debt->original_amount) }}</dd>
                        </div>

                        <div class="flex justify-between">
                            <dt class="text-slate-600">Paid so far</dt>
                            <dd class="tabular-nums text-slate-900">{{ format_ksh($sale->debt->amount_paid) }}</dd>
                        </div>

                        <div class="flex justify-between border-t border-slate-200 pt-2 font-semibold">
                            <dt class="text-slate-900">Balance</dt>
                            <dd class="tabular-nums text-rose-600">{{ format_ksh($sale->debt->balance) }}</dd>
                        </div>
                    </dl>

                    <div class="mt-3">
                        <x-link-button variant="secondary" :href="route('debts.show', $sale->debt)" class="w-full">
                            <x-icon name="banknotes" class="h-4 w-4" />
                            View this debt
                        </x-link-button>
                    </div>
                </x-card>
            @endif
        </div>
    </div>
</x-app-layout>
