<x-app-layout>
    @php
        // The label encodes the scanned barcode when there is one, and falls
        // back to the SKU so every product can be labelled on day one.
        $barcodeValue = $product->barcode ?: $product->sku;

        // Stamped onto the artwork URL so a browser that cached yesterday's
        // barcode is forced to ask for the new one after an edit.
        $artworkVersion = $product->updated_at?->timestamp;
    @endphp

    <x-page-header :title="$product->name" :description="'SKU '.$product->sku">
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('products.index')">
                <x-icon name="arrow-uturn-left" class="h-4 w-4" />
                All products
            </x-link-button>

            {{-- Send the shopkeeper straight to the stock form with this
                 product already chosen. --}}
            <x-link-button variant="secondary" :href="route('stock.create', ['product' => $product->id])">
                <x-icon name="archive-box" class="h-4 w-4" />
                Adjust stock
            </x-link-button>

            @can('update', $product)
                <x-link-button variant="secondary" :href="route('products.edit', $product)">
                    <x-icon name="pencil-square" class="h-4 w-4" />
                    Edit
                </x-link-button>

                <form method="POST" action="{{ route('products.toggle-active', $product) }}">
                    @csrf
                    @method('PATCH')

                    <x-secondary-button type="submit">
                        <x-icon :name="$product->is_active ? 'archive-box' : 'check'" class="h-4 w-4" />
                        {{ $product->is_active ? 'Deactivate' : 'Activate' }}
                    </x-secondary-button>
                </form>
            @endcan

            @can('delete', $product)
                <form
                    method="POST"
                    action="{{ route('products.destroy', $product) }}"
                    data-confirm="Move {{ $product->name }} to the trash?"
                    onsubmit="return confirm(this.dataset.confirm)"
                >
                    @csrf
                    @method('DELETE')

                    <x-danger-button type="submit">
                        <x-icon name="trash" class="h-4 w-4" />
                        Delete
                    </x-danger-button>
                </form>
            @endcan
        </x-slot>
    </x-page-header>

    {{-- Headline numbers ---------------------------------------------------- --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card
            label="Buying price"
            :value="format_ksh($product->buying_price)"
            icon="banknotes"
            tone="sky"
        />

        <x-stat-card
            label="Selling price"
            :value="format_ksh($product->selling_price)"
            icon="banknotes"
        />

        <x-stat-card
            label="Margin"
            :value="format_ksh($product->margin)"
            icon="arrow-trending-up"
            :tone="$product->margin < 0 ? 'rose' : 'emerald'"
            :hint="number_format($product->margin_percentage, 2).'% on the buying price'"
        />

        <x-stat-card
            label="Stock on hand"
            :value="$product->stock_quantity"
            icon="archive-box"
            :tone="$product->is_out_of_stock ? 'rose' : ($product->is_low_stock ? 'amber' : 'emerald')"
            :hint="'Reorder level '.$product->reorder_level"
        />
    </div>

    {{-- Details and label --------------------------------------------------- --}}
    <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-card title="Product details" class="lg:col-span-2">
            @if ($product->description)
                <p class="mb-4 text-sm text-slate-600">{{ $product->description }}</p>
            @endif

            <dl class="divide-y divide-slate-100">
                <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <dt class="text-sm text-slate-500">SKU</dt>
                    <dd class="font-mono text-sm text-slate-900">{{ $product->sku }}</dd>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <dt class="text-sm text-slate-500">Barcode</dt>
                    <dd class="font-mono text-sm text-slate-900">{{ $product->barcode ?: 'Not set' }}</dd>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <dt class="text-sm text-slate-500">Category</dt>
                    <dd class="text-sm text-slate-900">{{ $product->category?->name ?? 'Uncategorised' }}</dd>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <dt class="text-sm text-slate-500">Supplier</dt>
                    <dd class="text-sm text-slate-900">{{ $product->supplier?->name ?? 'None recorded' }}</dd>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <dt class="text-sm text-slate-500">Status</dt>
                    <dd class="flex flex-wrap items-center gap-2">
                        <x-active-badge :active="$product->is_active" />
                        <x-stock-badge :product="$product" />
                    </dd>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <dt class="text-sm text-slate-500">Added</dt>
                    <dd class="text-sm text-slate-900">{{ $product->created_at?->format('j M Y, H:i') }}</dd>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <dt class="text-sm text-slate-500">Last updated</dt>
                    <dd class="text-sm text-slate-900">{{ $product->updated_at?->diffForHumans() }}</dd>
                </div>
            </dl>
        </x-card>

        <x-card title="Photo and label" description="Scan at the till, or print onto a shelf label.">
            <div class="flex flex-col items-center gap-5">
                @if ($product->image_url)
                    <img
                        src="{{ $product->image_url }}"
                        alt="{{ $product->name }}"
                        class="h-40 w-40 rounded-xl object-cover ring-1 ring-slate-200"
                    >
                @else
                    <span class="flex h-40 w-40 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                        <x-icon name="photo" class="h-10 w-10" />
                    </span>
                @endif

                {{-- Both images are generated on the server by milon/barcode
                     and served as SVG, so they stay crisp at any size. --}}
                <div class="w-full rounded-lg border border-slate-200 bg-white p-3 text-center">
                    <img
                        src="{{ route('products.barcode', $product) }}?v={{ $artworkVersion }}"
                        alt="Barcode for {{ $barcodeValue }}"
                        class="mx-auto h-16 w-auto"
                    >

                    <p class="mt-1 font-mono text-xs text-slate-500">{{ $barcodeValue }}</p>
                </div>

                <div class="rounded-lg border border-slate-200 bg-white p-3">
                    <img
                        src="{{ route('products.qrcode', $product) }}?v={{ $artworkVersion }}"
                        alt="QR code for {{ $barcodeValue }}"
                        class="h-28 w-28"
                    >
                </div>
            </div>
        </x-card>
    </div>

    {{-- Stock movements ----------------------------------------------------- --}}
    <x-card
        title="Stock movement history"
        description="The last {{ $stockMovements->count() }} movements recorded against this product."
        class="mb-6"
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('stock.product', $product)">
                Full history
                <x-icon name="arrow-right" class="h-4 w-4" />
            </x-link-button>
        </x-slot>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[48rem] text-left">
                <thead class="bg-slate-50">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Date</th>
                        <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Type</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Quantity</th>
                        <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Reason</th>
                        <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Reference</th>
                        <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Recorded by</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($stockMovements as $movement)
                        <tr class="border-t border-slate-100">
                            <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-600">
                                {{ $movement->created_at?->format('j M Y, H:i') }}
                            </td>

                            <td class="px-4 py-3">
                                <x-movement-badge :type="$movement->type" />
                            </td>

                            <td class="px-4 py-3 text-right">
                                <x-movement-quantity :movement="$movement" class="text-sm" />
                            </td>

                            <td class="px-4 py-3 text-sm text-slate-600">{{ $movement->reason ?: 'Not stated' }}</td>
                            <td class="px-4 py-3 text-sm text-slate-500">{{ $movement->reference ?: '—' }}</td>
                            <td class="px-4 py-3 text-sm text-slate-600">{{ $movement->user?->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr class="border-t border-slate-100">
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                No stock has moved yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    {{-- Sales history ------------------------------------------------------- --}}
    <x-card
        title="Sales history"
        description="The last {{ $saleItems->count() }} times this product was sold."
    >
        <div class="overflow-x-auto">
            <table class="w-full min-w-[40rem] text-left">
                <thead class="bg-slate-50">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Receipt</th>
                        <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Date</th>
                        <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Customer</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Quantity</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Unit price</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Subtotal</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($saleItems as $item)
                        <tr class="border-t border-slate-100">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600">
                                {{ $item->sale?->invoice_number ?? 'Deleted sale' }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-600">
                                {{ $item->sale?->created_at?->format('j M Y, H:i') }}
                            </td>

                            <td class="px-4 py-3 text-sm text-slate-600">
                                {{ $item->sale?->customer?->name ?? 'Walk-in' }}
                            </td>

                            <td class="px-4 py-3 text-right text-sm tabular-nums text-slate-900">{{ $item->quantity }}</td>

                            <td class="px-4 py-3 text-right text-sm tabular-nums text-slate-600">
                                {{ format_ksh($item->unit_price) }}
                            </td>

                            <td class="px-4 py-3 text-right text-sm font-medium tabular-nums text-slate-900">
                                {{ format_ksh($item->subtotal) }}
                            </td>
                        </tr>
                    @empty
                        <tr class="border-t border-slate-100">
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                This product has not been sold yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</x-app-layout>
