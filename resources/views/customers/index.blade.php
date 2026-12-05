<x-app-layout>
    <x-page-header
        title="Customers"
        description="Everyone who buys from the shop, with what they owe and what they have spent."
    >
        <x-slot name="actions">
            <x-link-button :href="route('customers.create')">
                <x-icon name="plus" class="h-4 w-4" />
                Add customer
            </x-link-button>
        </x-slot>
    </x-page-header>

    {{-- The customer book at a glance ------------------------------------- --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card
            label="Customers"
            :value="number_format($summary['customers'])"
            icon="users"
            tone="sky"
            hint="People on the books"
        />

        <x-stat-card
            label="Owing money"
            :value="number_format($summary['owing'])"
            icon="banknotes"
            tone="amber"
            hint="Customers with a balance to settle"
        />

        <x-stat-card
            label="Total owed"
            :value="format_ksh($summary['owed'])"
            icon="exclamation-triangle"
            tone="rose"
            hint="Across every customer"
        />
    </div>

    {{-- Search ------------------------------------------------------------ --}}
    <x-card class="mb-6">
        <form method="GET" action="{{ route('customers.index') }}" class="flex flex-col gap-4 sm:flex-row sm:items-end">
            <div class="flex-1">
                <x-input-label for="search" value="Search" />

                <div class="relative mt-1">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <x-icon name="magnifying-glass" class="h-5 w-5" />
                    </span>

                    <x-text-input
                        id="search"
                        name="search"
                        type="search"
                        class="block w-full pl-10"
                        :value="$search"
                        placeholder="Name, phone number or email"
                    />
                </div>
            </div>

            <div class="flex items-center gap-2">
                <x-primary-button type="submit">
                    <x-icon name="magnifying-glass" class="h-4 w-4" />
                    Search
                </x-primary-button>

                @if ($search !== '')
                    <x-link-button variant="secondary" :href="route('customers.index')">Clear</x-link-button>
                @endif
            </div>
        </form>
    </x-card>

    {{-- The list ---------------------------------------------------------- --}}
    <x-card
        title="Customer book"
        :description="'Showing '.$customers->total().' '.\Illuminate\Support\Str::plural('customer', $customers->total()).'.'"
    >
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <th class="px-3 py-2">Customer</th>
                        <th class="px-3 py-2">Phone</th>
                        <th class="px-3 py-2">Credit balance</th>
                        <th class="px-3 py-2 text-right">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($customers as $customer)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2">
                                <a href="{{ route('customers.show', $customer) }}" class="font-medium text-slate-900 hover:text-emerald-700">
                                    {{ $customer->name }}
                                </a>
                                @if ($customer->email)
                                    <p class="text-xs text-slate-500">{{ $customer->email }}</p>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-3 py-2 text-slate-600">
                                {{ $customer->phone }}
                            </td>

                            <td class="px-3 py-2">
                                <x-money-badge :amount="$customer->credit_balance" />
                            </td>

                            <td class="px-3 py-2">
                                <div class="flex items-center justify-end gap-1">
                                    <a
                                        href="{{ route('customers.show', $customer) }}"
                                        class="rounded p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                        title="View customer"
                                    >
                                        <x-icon name="eye" class="h-4 w-4" />
                                        <span class="sr-only">View {{ $customer->name }}</span>
                                    </a>

                                    <a
                                        href="{{ route('customers.edit', $customer) }}"
                                        class="rounded p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                        title="Edit customer"
                                    >
                                        <x-icon name="pencil-square" class="h-4 w-4" />
                                        <span class="sr-only">Edit {{ $customer->name }}</span>
                                    </a>

                                    @can('delete', $customer)
                                        <form
                                            method="POST"
                                            action="{{ route('customers.destroy', $customer) }}"
                                            data-confirm="Archive {{ $customer->name }}? Their sales history is kept."
                                            onsubmit="return confirm(this.dataset.confirm)"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="rounded p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                                title="Archive customer"
                                            >
                                                <x-icon name="trash" class="h-4 w-4" />
                                                <span class="sr-only">Archive {{ $customer->name }}</span>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <x-empty-state
                                    icon="users"
                                    :title="$search !== '' ? 'No customers match your search' : 'No customers yet'"
                                    :description="$search !== '' ? 'Try a different name or phone number.' : 'Add the first customer to start selling on credit.'"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    <div class="mt-4">
        {{ $customers->links() }}
    </div>
</x-app-layout>
