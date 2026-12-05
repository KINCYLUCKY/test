<x-app-layout>
    <x-page-header
        title="Add a product"
        description="An SKU is generated for you if you leave that box empty."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('products.index')">
                Back to products
            </x-link-button>
        </x-slot>
    </x-page-header>

    <x-card>
        @include('products.partials.form', [
            'product' => $product,
            'categories' => $categories,
            'suppliers' => $suppliers,
            'action' => route('products.store'),
            'method' => 'POST',
        ])
    </x-card>
</x-app-layout>
