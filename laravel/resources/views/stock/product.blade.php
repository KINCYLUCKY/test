<x-app-layout>
    <x-page-header
        :title="'Stock history: '.$product->name"
        :description="'SKU '.$product->sku"
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('stock.index')">
                <x-icon name="arrow-uturn-left" class="h-4 w-4" />
                All stock
            </x-link-button>

            <x-link-button variant="secondary" :href="route('products.show', $product)">
                <x-icon name="eye" class="h-4 w-4" />
                Product
            </x-link-button>

            <x-link-button :href="route('stock.create', ['product' => $product->id])">
                <x-icon name="plus" class="h-4 w-4" />
                Record movement
            </x-link-button>
        </x-slot>
    </x-page-header>

    {{-- This product at a glance ------------------------------------------ --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card
            label="Stock on hand"
            :value="$product->stock_quantity"
            icon="archive-box"
            :tone="$product->is_out_of_stock ? 'rose' : ($product->is_low_stock ? 'amber' : 'emerald')"
            :hint="'Reorder level '.$product->reorder_level"
        />

        <x-stat-card
            label="Stock in this month"
            :value="number_format($summary['in'])"
            icon="arrow-down-tray"
            tone="emerald"
        />

        <x-stat-card
            label="Stock out this month"
            :value="number_format($summary['out'])"
            icon="arrow-up-tray"
            tone="rose"
        />

        <x-stat-card
            label="Net change this month"
            :value="($summary['net'] > 0 ? '+' : '').number_format($summary['net'])"
            icon="arrows-right-left"
            :tone="$summary['net'] < 0 ? 'rose' : 'sky'"
        />
    </div>

    <x-card
        title="Movements"
        :description="'Showing '.$movements->total().' '.\Illuminate\Support\Str::plural('movement', $movements->total()).' for this product.'"
    >
        @include('stock.partials.table', ['movements' => $movements, 'showProduct' => false])
    </x-card>

    <div class="mt-4">
        {{ $movements->links() }}
    </div>

    <p class="mt-2 text-xs text-slate-500">
        Showing {{ $movements->firstItem() ?? 0 }} to {{ $movements->lastItem() ?? 0 }} of {{ $movements->total() }} movements.
    </p>
</x-app-layout>
