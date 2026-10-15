<x-app-layout>
    <x-page-header
        title="Record a stock movement"
        description="Add stock, take stock out, or correct a level. Every entry is written into the ledger."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('stock.index')">
                <x-icon name="arrow-uturn-left" class="h-4 w-4" />
                Back to stock
            </x-link-button>
        </x-slot>
    </x-page-header>

    <x-card>
        @include('stock.partials.form', [
            'type' => $type,
            'selectedProduct' => $selectedProduct,
            'action' => route('stock.store'),
        ])
    </x-card>
</x-app-layout>
