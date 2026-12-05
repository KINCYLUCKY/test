<x-app-layout>
    <x-page-header
        title="Add a supplier"
        description="A supplier only needs a name and a phone number to start with."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('suppliers.index')">
                Back to suppliers
            </x-link-button>
        </x-slot>
    </x-page-header>

    <x-card>
        @include('suppliers.partials.form', [
            'supplier' => $supplier,
            'action' => route('suppliers.store'),
            'method' => 'POST',
        ])
    </x-card>
</x-app-layout>
