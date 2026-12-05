<x-app-layout>
    <x-page-header
        :title="'Edit '.$product->name"
        description="Prices are locked for staff accounts; everything else is free to change."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('products.show', $product)">
                Back to product
            </x-link-button>
        </x-slot>
    </x-page-header>

    <x-card>
        @include('products.partials.form', [
            'product' => $product,
            'categories' => $categories,
            'suppliers' => $suppliers,
            'action' => route('products.update', $product),
            'method' => 'PUT',
        ])
    </x-card>
</x-app-layout>
