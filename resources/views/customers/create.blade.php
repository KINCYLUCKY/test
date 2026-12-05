<x-app-layout>
    <x-page-header
        title="Add a customer"
        description="Customers are usually added at the counter, so only a name and a phone number are required."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('customers.index')">
                Back to customers
            </x-link-button>
        </x-slot>
    </x-page-header>

    <x-card>
        @include('customers.partials.form', [
            'customer' => $customer,
            'action' => route('customers.store'),
            'method' => 'POST',
        ])
    </x-card>
</x-app-layout>
