<x-app-layout>
    <x-page-header
        title="Edit supplier"
        description="Update the contact details for {{ $supplier->name }}."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('suppliers.show', $supplier)">
                <x-icon name="arrow-uturn-left" class="h-4 w-4" />
                Back to supplier
            </x-link-button>
        </x-slot>
    </x-page-header>

    <x-card>
        @include('suppliers.partials.form', [
            'supplier' => $supplier,
            'action' => route('suppliers.update', $supplier),
            'method' => 'PUT',
        ])
    </x-card>
</x-app-layout>
