<x-app-layout>
    <x-page-header
        title="{{ $supplier->name }}"
        description="The products you buy from this supplier, and what has been delivered."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('suppliers.index')">
                <x-icon name="arrow-uturn-left" class="h-4 w-4" />
                All suppliers
            </x-link-button>

            <x-link-button :href="route('suppliers.edit', $supplier)">
                <x-icon name="pencil-square" class="h-4 w-4" />
                Edit
            </x-link-button>
        </x-slot>
    </x-page-header>

    {{-- This supplier in numbers ------------------------------------------- --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card
            label="Products supplied"
            :value="number_format($products->count())"
            icon="cube"
            tone="sky"
            hint="Products filed under this supplier"
        />

        <x-stat-card
            label="Purchases to date"
            :value="format_ksh($purchasesValue)"
            icon="banknotes"
            tone="emerald"
            hint="Value of stock received from them"
        />

        <x-stat-card
            label="Units on hand"
            :value="number_format($products->sum('stock_quantity'))"
            icon="archive-box"
            :tone="$products->where('is_low_stock', true)->count() > 0 ? 'amber' : 'sky'"
            hint="Current stock across their products"
        />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- What they supply, and recent deliveries ------------------------ --}}
        <div class="space-y-6 lg:col-span-2">
            <x-card
                title="Products supplied"
                :description="$products->isEmpty() ? null : 'Everything currently linked to this supplier.'"
            >
                @if ($products->isEmpty())
                    <p class="text-sm text-slate-500">
                        No products are linked to this supplier yet. Choose them on a product's
                        edit page to link the two.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead>
                                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <th class="px-3 py-2">Product</th>
                                    <th class="px-3 py-2 text-right">Stock</th>
                                    <th class="px-3 py-2 text-right">Buying</th>
                                    <th class="px-3 py-2 text-right">Selling</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @foreach ($products as $product)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-3 py-2">
                                            <a href="{{ route('products.show', $product) }}" class="font-medium text-slate-900 hover:text-emerald-700">
                                                {{ $product->name }}
                                            </a>
                                            <p class="text-xs text-slate-500">{{ $product->sku }}</p>
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-2 text-right">
                                            <x-stock-badge :product="$product" />
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-slate-600">
                                            {{ format_ksh($product->buying_price) }}
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums text-slate-900">
                                            {{ format_ksh($product->selling_price) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>

            <x-card
                title="Recent deliveries"
                :description="$stockIns->isEmpty() ? null : 'The latest stock received from this supplier.'"
            >
                @if ($stockIns->isEmpty())
                    <p class="text-sm text-slate-500">
                        No stock has been received from this supplier yet.
                        <a href="{{ route('stock.create', ['type' => 'in']) }}" class="font-medium text-emerald-700 hover:text-emerald-800">Record a delivery &rarr;</a>
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead>
                                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <th class="px-3 py-2">Date</th>
                                    <th class="px-3 py-2">Product</th>
                                    <th class="px-3 py-2 text-right">Quantity</th>
                                    <th class="px-3 py-2">Reference</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @foreach ($stockIns as $movement)
                                    <tr class="hover:bg-slate-50">
                                        <td class="whitespace-nowrap px-3 py-2 text-slate-600">
                                            {{ $movement->created_at->format('d M Y') }}
                                        </td>

                                        <td class="px-3 py-2">
                                            <span class="font-medium text-slate-900">{{ $movement->product?->name ?? 'Deleted product' }}</span>
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-emerald-700">
                                            +{{ $movement->quantity }}
                                        </td>

                                        <td class="px-3 py-2 text-slate-600">
                                            {{ $movement->reference ?: '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

        {{-- Contact details ------------------------------------------------- --}}
        <div class="space-y-6">
            <x-card title="Contact details">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-start gap-3">
                        <x-icon name="phone" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Phone</dt>
                            <dd class="text-slate-900">{{ $supplier->phone }}</dd>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <x-icon name="envelope" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Email</dt>
                            <dd class="text-slate-900">{{ $supplier->email ?: 'Not given' }}</dd>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <x-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Address</dt>
                            <dd class="text-slate-900">{{ $supplier->address ?: 'Not given' }}</dd>
                        </div>
                    </div>

                    @if ($supplier->notes)
                        <div class="border-t border-slate-200 pt-3">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Notes</dt>
                            <dd class="mt-0.5 whitespace-pre-line text-slate-700">{{ $supplier->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </x-card>

            @can('delete', $supplier)
                <x-card title="Remove supplier">
                    @if ($products->isEmpty())
                        <p class="text-xs text-slate-500">
                            This supplier is not linked to any products, so it can be removed.
                        </p>

                        <form
                            method="POST"
                            action="{{ route('suppliers.destroy', $supplier) }}"
                            class="mt-3"
                            data-confirm="Remove {{ $supplier->name }}? This cannot be undone."
                            onsubmit="return confirm(this.dataset.confirm)"
                        >
                            @csrf
                            @method('DELETE')

                            <x-danger-button type="submit" class="w-full justify-center">
                                <x-icon name="trash" class="h-4 w-4" />
                                Remove supplier
                            </x-danger-button>
                        </form>
                    @else
                        <p class="text-xs text-slate-500">
                            This supplier still supplies {{ $products->count() }}
                            {{ \Illuminate\Support\Str::plural('product', $products->count()) }}.
                            Reassign them to another supplier before removing this one.
                        </p>
                    @endif
                </x-card>
            @endcan
        </div>
    </div>
</x-app-layout>
