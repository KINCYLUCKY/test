<x-app-layout>
    <x-page-header
        title="Products"
        description="Everything the shop sells, with its buying price, selling price, margin and stock on hand."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('products.export', request()->except('page'))">
                <x-icon name="arrow-down-tray" class="h-4 w-4" />
                Export CSV
            </x-link-button>

            <x-link-button :href="route('products.create')">
                <x-icon name="plus" class="h-4 w-4" />
                Add product
            </x-link-button>
        </x-slot>
    </x-page-header>

    {{-- Filters ------------------------------------------------------------- --}}
    <x-card class="mb-6">
        <form method="GET" action="{{ route('products.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {{-- Carried through so filtering never throws away the sort order. --}}
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="direction" value="{{ $direction }}">

            <div class="sm:col-span-2">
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
                        :value="$filters['search']"
                        placeholder="Name, SKU or barcode"
                    />
                </div>
            </div>

            <div>
                <x-input-label for="filter-category" value="Category" />

                <x-select-input id="filter-category" name="category" class="mt-1 block w-full">
                    <option value="">All categories</option>

                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($filters['category'] === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </x-select-input>
            </div>

            <div>
                <x-input-label for="filter-supplier" value="Supplier" />

                <x-select-input id="filter-supplier" name="supplier" class="mt-1 block w-full">
                    <option value="">All suppliers</option>

                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected($filters['supplier'] === (string) $supplier->id)>
                            {{ $supplier->name }}
                        </option>
                    @endforeach
                </x-select-input>
            </div>

            <div>
                <x-input-label for="filter-stock" value="Stock" />

                <x-select-input id="filter-stock" name="stock" class="mt-1 block w-full">
                    <option value="">Any stock level</option>
                    <option value="in" @selected($filters['stock'] === 'in')>In stock</option>
                    <option value="low" @selected($filters['stock'] === 'low')>Low or out of stock</option>
                    <option value="out" @selected($filters['stock'] === 'out')>Out of stock</option>
                </x-select-input>
            </div>

            {{-- Only administrators can see the trash, and the controller
                 ignores the flag for everyone else. --}}
            @if (auth()->user()->isAdmin())
                <div>
                    <x-input-label for="filter-trashed" value="Show" />

                    <x-select-input id="filter-trashed" name="trashed" class="mt-1 block w-full">
                        <option value="">The catalogue</option>
                        <option value="1" @selected($filters['trashed'] === '1')>Deleted products</option>
                    </x-select-input>
                </div>
            @endif

            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-1">
                <x-primary-button type="submit">
                    <x-icon name="funnel" class="h-4 w-4" />
                    Filter
                </x-primary-button>

                <x-link-button variant="secondary" :href="route('products.index')">Clear</x-link-button>
            </div>
        </form>
    </x-card>

    {{-- Catalogue ----------------------------------------------------------- --}}
    {{-- One Alpine scope wraps the toolbar and the rows so "selected" is
         shared between them. The bulk form itself sits outside the table so
         the per-row delete forms are not nested inside it. --}}
    <div x-data="{ selected: [] }">
        <form id="bulk-form" method="POST" action="{{ route('products.bulk') }}">
            @csrf
        </form>

        <x-card :title="$filters['trashed'] ? 'Deleted products' : 'Catalogue'">
            <x-slot name="actions">
                <span class="text-xs text-slate-500" x-text="selected.length + ' selected'"></span>

                @unless ($filters['trashed'])
                    <x-secondary-button type="submit" form="bulk-form" name="action" value="activate" x-bind:disabled="selected.length === 0">
                        Activate
                    </x-secondary-button>

                    <x-secondary-button type="submit" form="bulk-form" name="action" value="deactivate" x-bind:disabled="selected.length === 0">
                        Deactivate
                    </x-secondary-button>

                    @can('deleteAny', App\Models\Product::class)
                        <x-danger-button
                            type="submit"
                            form="bulk-form"
                            name="action"
                            value="delete"
                            data-confirm="Move the selected products to the trash?"
                            onclick="return confirm(this.dataset.confirm)"
                            x-bind:disabled="selected.length === 0"
                        >
                            Delete
                        </x-danger-button>
                    @endcan
                @endunless
            </x-slot>

            {{-- Scrolls sideways on a phone rather than squashing the columns. --}}
            <div class="overflow-x-auto">
                <table class="w-full min-w-[64rem] text-left">
                    <thead class="bg-slate-50">
                        <tr>
                            @unless ($filters['trashed'])
                                <th scope="col" class="w-10 px-4 py-3">
                                    <input
                                        type="checkbox"
                                        class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                        aria-label="Select every product on this page"
                                        x-on:change="
                                            const boxes = Array.from($el.closest('table').querySelectorAll('.js-row'));
                                            boxes.forEach(box => { box.checked = $event.target.checked; });
                                            selected = $event.target.checked ? boxes.map(box => box.value) : [];
                                        "
                                    >
                                </th>
                            @endunless

                            <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Image</th>
                            <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">SKU</th>

                            <x-sortable-th column="name" label="Name" :sort="$sort" :direction="$direction" />

                            <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Category</th>
                            <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Buying</th>

                            <x-sortable-th column="selling_price" label="Selling" :sort="$sort" :direction="$direction" class="text-right" />
                            <x-sortable-th column="margin" label="Margin %" :sort="$sort" :direction="$direction" class="text-right" />
                            <x-sortable-th column="stock_quantity" label="Stock" :sort="$sort" :direction="$direction" />

                            <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($products as $product)
                            <tr class="border-t border-slate-100 align-middle hover:bg-slate-50">
                                @unless ($filters['trashed'])
                                    <td class="px-4 py-3">
                                        <input
                                            type="checkbox"
                                            class="js-row h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                            form="bulk-form"
                                            name="ids[]"
                                            value="{{ $product->id }}"
                                            aria-label="Select {{ $product->name }}"
                                            x-model="selected"
                                        >
                                    </td>
                                @endunless

                                <td class="px-4 py-3">
                                    @if ($product->image_url)
                                        <img
                                            src="{{ $product->image_url }}"
                                            alt="{{ $product->name }}"
                                            class="h-10 w-10 rounded-lg object-cover ring-1 ring-slate-200"
                                        >
                                    @else
                                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-400">
                                            <x-icon name="photo" class="h-5 w-5" />
                                        </span>
                                    @endif
                                </td>

                                <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $product->sku }}</td>

                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('products.show', $product) }}" class="font-medium text-slate-900 hover:text-emerald-700">
                                            {{ $product->name }}
                                        </a>

                                        @unless ($product->is_active)
                                            <x-active-badge :active="false" />
                                        @endunless
                                    </div>

                                    @if ($product->trashed())
                                        <p class="mt-0.5 text-xs text-slate-400">
                                            Deleted {{ $product->deleted_at->diffForHumans() }}
                                        </p>
                                    @endif
                                </td>

                                <td class="px-4 py-3 text-sm text-slate-600">
                                    {{ $product->category?->name ?? 'Uncategorised' }}
                                </td>

                                <td class="px-4 py-3 text-right text-sm tabular-nums text-slate-600">
                                    {{ format_ksh($product->buying_price) }}
                                </td>

                                <td class="px-4 py-3 text-right text-sm font-medium tabular-nums text-slate-900">
                                    {{ format_ksh($product->selling_price) }}
                                </td>

                                <td class="px-4 py-3 text-right text-sm tabular-nums {{ $product->margin < 0 ? 'text-rose-600' : 'text-slate-600' }}">
                                    {{ number_format($product->margin_percentage, 2) }}%
                                </td>

                                <td class="px-4 py-3">
                                    <x-stock-badge :product="$product" />
                                </td>

                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <a
                                            href="{{ route('products.show', $product) }}"
                                            class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                        >
                                            <x-icon name="eye" class="h-4 w-4" />
                                            <span class="sr-only">View {{ $product->name }}</span>
                                        </a>

                                        @if ($product->trashed())
                                            @can('restore', $product)
                                                <form method="POST" action="{{ route('products.restore', $product) }}">
                                                    @csrf
                                                    @method('PATCH')

                                                    <button
                                                        type="submit"
                                                        class="rounded-lg p-2 text-slate-400 transition hover:bg-emerald-50 hover:text-emerald-700"
                                                    >
                                                        <x-icon name="arrow-uturn-left" class="h-4 w-4" />
                                                        <span class="sr-only">Restore {{ $product->name }}</span>
                                                    </button>
                                                </form>
                                            @endcan
                                        @else
                                            <a
                                                href="{{ route('products.edit', $product) }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                            >
                                                <x-icon name="pencil-square" class="h-4 w-4" />
                                                <span class="sr-only">Edit {{ $product->name }}</span>
                                            </a>

                                            @can('delete', $product)
                                                <form
                                                    method="POST"
                                                    action="{{ route('products.destroy', $product) }}"
                                                    data-confirm="Move {{ $product->name }} to the trash?"
                                                    onsubmit="return confirm(this.dataset.confirm)"
                                                >
                                                    @csrf
                                                    @method('DELETE')

                                                    <button
                                                        type="submit"
                                                        class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                                    >
                                                        <x-icon name="trash" class="h-4 w-4" />
                                                        <span class="sr-only">Delete {{ $product->name }}</span>
                                                    </button>
                                                </form>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-slate-100">
                                <td colspan="{{ $filters['trashed'] ? 9 : 10 }}">
                                    <x-empty-state
                                        icon="cube"
                                        title="No products here yet"
                                        description="Add your first product, or change the filters above to see more."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <div class="mt-4">
            {{ $products->links() }}
        </div>

        <p class="mt-2 text-xs text-slate-500">
            Showing {{ $products->firstItem() ?? 0 }} to {{ $products->lastItem() ?? 0 }} of {{ $products->total() }} products.
        </p>
    </div>
</x-app-layout>
