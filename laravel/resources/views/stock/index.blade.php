<x-app-layout>
    <x-page-header
        title="Stock ledger"
        description="Every change to stock, who made it and why. Nothing moves without a movement recorded here."
    >
        <x-slot name="actions">
            <x-link-button :href="route('stock.create')">
                <x-icon name="plus" class="h-4 w-4" />
                Record movement
            </x-link-button>
        </x-slot>
    </x-page-header>

    {{-- This month at a glance -------------------------------------------- --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card
            label="Stock in this month"
            :value="number_format($summary['in'])"
            icon="arrow-down-tray"
            tone="emerald"
            hint="Deliveries, returns and upward corrections"
        />

        <x-stat-card
            label="Stock out this month"
            :value="number_format($summary['out'])"
            icon="arrow-up-tray"
            tone="rose"
            hint="Withdrawals, sales and downward corrections"
        />

        <x-stat-card
            label="Net change this month"
            :value="($summary['net'] > 0 ? '+' : '').number_format($summary['net'])"
            icon="arrows-right-left"
            :tone="$summary['net'] < 0 ? 'rose' : 'sky'"
            hint="Stock in minus stock out"
        />
    </div>

    {{-- Filters ----------------------------------------------------------- --}}
    <x-card class="mb-6">
        <form method="GET" action="{{ route('stock.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <x-input-label for="filter-product" value="Product" />

                <x-select-input id="filter-product" name="product" class="mt-1 block w-full">
                    <option value="">All products</option>

                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected($filters['product'] === (string) $product->id)>
                            {{ $product->name }} ({{ $product->sku }})
                        </option>
                    @endforeach
                </x-select-input>
            </div>

            <div>
                <x-input-label for="filter-type" value="Type" />

                <x-select-input id="filter-type" name="type" class="mt-1 block w-full">
                    <option value="">All types</option>

                    @foreach (App\Enums\StockMovementType::cases() as $movementType)
                        <option value="{{ $movementType->value }}" @selected($filters['type'] === $movementType->value)>
                            {{ $movementType->label() }}
                        </option>
                    @endforeach
                </x-select-input>
            </div>

            <div>
                <x-input-label for="filter-user" value="Recorded by" />

                <x-select-input id="filter-user" name="user" class="mt-1 block w-full">
                    <option value="">Anyone</option>

                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected($filters['user'] === (string) $user->id)>
                            {{ $user->name }}
                        </option>
                    @endforeach
                </x-select-input>
            </div>

            <div>
                <x-input-label for="filter-from" value="From" />

                <x-text-input
                    id="filter-from"
                    name="from"
                    type="date"
                    class="mt-1 block w-full"
                    :value="$filters['from']"
                />
            </div>

            <div>
                <x-input-label for="filter-to" value="To" />

                <x-text-input
                    id="filter-to"
                    name="to"
                    type="date"
                    class="mt-1 block w-full"
                    :value="$filters['to']"
                />
            </div>

            <div class="flex items-end gap-2">
                <x-primary-button type="submit">
                    <x-icon name="funnel" class="h-4 w-4" />
                    Filter
                </x-primary-button>

                <x-link-button variant="secondary" :href="route('stock.index')">Clear</x-link-button>
            </div>
        </form>
    </x-card>

    {{-- The ledger -------------------------------------------------------- --}}
    <x-card title="Movements" :description="'Showing '.$movements->total().' matching '.\Illuminate\Support\Str::plural('movement', $movements->total()).'.'">
        @include('stock.partials.table', ['movements' => $movements])
    </x-card>

    <div class="mt-4">
        {{ $movements->links() }}
    </div>

    <p class="mt-2 text-xs text-slate-500">
        Showing {{ $movements->firstItem() ?? 0 }} to {{ $movements->lastItem() ?? 0 }} of {{ $movements->total() }} movements.
    </p>
</x-app-layout>
