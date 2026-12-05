@php
    // The product column is dropped on a single product's page, where it would
    // repeat the same name on every row.
    $showProduct = $showProduct ?? true;

    $columns = $showProduct ? 7 : 6;
@endphp

<div class="overflow-x-auto">
    <table class="w-full min-w-[56rem] text-left">
        <thead class="bg-slate-50">
            <tr>
                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Date</th>

                @if ($showProduct)
                    <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Product</th>
                @endif

                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Type</th>
                <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Qty</th>
                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Reason</th>
                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Recorded by</th>
                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Reference</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($movements as $movement)
                <tr class="border-t border-slate-100 hover:bg-slate-50">
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-600">
                        {{ $movement->created_at?->format('j M Y, H:i') }}
                    </td>

                    @if ($showProduct)
                        <td class="px-4 py-3">
                            @if ($movement->product && ! $movement->product->trashed())
                                <a href="{{ route('products.show', $movement->product) }}" class="font-medium text-slate-900 hover:text-emerald-700">
                                    {{ $movement->product->name }}
                                </a>
                            @else
                                <span class="font-medium text-slate-500">{{ $movement->product?->name ?? 'Deleted product' }}</span>
                            @endif

                            <p class="font-mono text-xs text-slate-400">{{ $movement->product?->sku }}</p>
                        </td>
                    @endif

                    <td class="px-4 py-3">
                        <x-movement-badge :type="$movement->type" />
                    </td>

                    <td class="px-4 py-3 text-right">
                        <x-movement-quantity :movement="$movement" class="text-sm" />
                    </td>

                    <td class="px-4 py-3 text-sm text-slate-600">{{ $movement->reason ?: 'Not stated' }}</td>
                    <td class="px-4 py-3 text-sm text-slate-600">{{ $movement->user?->name ?? 'System' }}</td>
                    <td class="px-4 py-3 text-sm text-slate-500">{{ $movement->reference ?: '—' }}</td>
                </tr>
            @empty
                <tr class="border-t border-slate-100">
                    <td colspan="{{ $columns }}">
                        <x-empty-state
                            icon="archive-box"
                            title="No stock movements"
                            description="Every movement you record will be listed here, newest first."
                        />
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
