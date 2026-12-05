<x-app-layout>
    <x-page-header
        title="Suppliers"
        description="Who you buy from, and which products they supply."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('reports.purchases')">
                <x-icon name="chart-bar" class="h-4 w-4" />
                Purchases report
            </x-link-button>

            <x-link-button :href="route('suppliers.create')">
                <x-icon name="plus" class="h-4 w-4" />
                Add supplier
            </x-link-button>
        </x-slot>
    </x-page-header>

    {{-- The supplier book at a glance ------------------------------------- --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card
            label="Suppliers"
            :value="number_format($summary['suppliers'])"
            icon="truck"
            tone="sky"
            hint="Businesses on file"
        />

        <x-stat-card
            label="Currently supplying"
            :value="number_format($summary['supplying'])"
            icon="cube"
            tone="emerald"
            hint="Suppliers with at least one product"
        />

        <x-stat-card
            label="Purchases to date"
            :value="format_ksh($summary['purchases'])"
            icon="banknotes"
            tone="amber"
            hint="Value of all stock received"
        />
    </div>

    {{-- Search ------------------------------------------------------------ --}}
    <x-card class="mb-6">
        <form method="GET" action="{{ route('suppliers.index') }}" class="flex flex-col gap-4 sm:flex-row sm:items-end">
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
                    <x-link-button variant="secondary" :href="route('suppliers.index')">Clear</x-link-button>
                @endif
            </div>
        </form>
    </x-card>

    {{-- The list ---------------------------------------------------------- --}}
    <x-card
        title="Supplier book"
        :description="'Showing '.$suppliers->total().' '.\Illuminate\Support\Str::plural('supplier', $suppliers->total()).'.'"
    >
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <th class="px-3 py-2">Supplier</th>
                        <th class="px-3 py-2">Phone</th>
                        <th class="px-3 py-2">Address</th>
                        <th class="px-3 py-2 text-right">Products supplied</th>
                        <th class="px-3 py-2 text-right">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($suppliers as $supplier)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2">
                                <a href="{{ route('suppliers.show', $supplier) }}" class="font-medium text-slate-900 hover:text-emerald-700">
                                    {{ $supplier->name }}
                                </a>
                                @if ($supplier->email)
                                    <p class="text-xs text-slate-500">{{ $supplier->email }}</p>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-3 py-2 text-slate-600">
                                {{ $supplier->phone }}
                            </td>

                            <td class="px-3 py-2 text-slate-600">
                                {{ $supplier->address ?: '—' }}
                            </td>

                            <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums text-slate-900">
                                {{ $supplier->products_count }}
                            </td>

                            <td class="px-3 py-2">
                                <div class="flex items-center justify-end gap-1">
                                    <a
                                        href="{{ route('suppliers.show', $supplier) }}"
                                        class="rounded p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                        title="View supplier"
                                    >
                                        <x-icon name="eye" class="h-4 w-4" />
                                        <span class="sr-only">View {{ $supplier->name }}</span>
                                    </a>

                                    <a
                                        href="{{ route('suppliers.edit', $supplier) }}"
                                        class="rounded p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                        title="Edit supplier"
                                    >
                                        <x-icon name="pencil-square" class="h-4 w-4" />
                                        <span class="sr-only">Edit {{ $supplier->name }}</span>
                                    </a>

                                    {{-- A supplier still attached to products cannot be
                                         removed; only the ones with none offer the bin. --}}
                                    @can('delete', $supplier)
                                        @if ($supplier->products_count === 0)
                                            <form
                                                method="POST"
                                                action="{{ route('suppliers.destroy', $supplier) }}"
                                                data-confirm="Remove {{ $supplier->name }}? This cannot be undone."
                                                onsubmit="return confirm(this.dataset.confirm)"
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="rounded p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                                    title="Remove supplier"
                                                >
                                                    <x-icon name="trash" class="h-4 w-4" />
                                                    <span class="sr-only">Remove {{ $supplier->name }}</span>
                                                </button>
                                            </form>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state
                                    icon="truck"
                                    :title="$search !== '' ? 'No suppliers match your search' : 'No suppliers yet'"
                                    :description="$search !== '' ? 'Try a different name, phone or email.' : 'Add the first supplier to link it to your products.'"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    <div class="mt-4">
        {{ $suppliers->links() }}
    </div>
</x-app-layout>
