<x-app-layout>
    <x-page-header
        title="Edit {{ $customer->name }}"
        description="Changes here never touch what the customer has already bought or still owes."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('customers.show', $customer)">
                Back to customer
            </x-link-button>
        </x-slot>
    </x-page-header>

    <x-card>
        @include('customers.partials.form', [
            'customer' => $customer,
            'action' => route('customers.update', $customer),
            'method' => 'PUT',
        ])
    </x-card>
</x-app-layout>
