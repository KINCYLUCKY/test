@php
    use App\Enums\StockMovementType;

    /** @var StockMovementType $type */

    // The form opens on the type from the URL, then keeps whatever the user
    // last chose if the save bounced back with errors.
    $currentType = old('type', $type->value);
    $currentMode = old('mode', 'delta');

    $initialProduct = $selectedProduct ? [
        'id' => $selectedProduct->id,
        'name' => $selectedProduct->name,
        'sku' => $selectedProduct->sku,
        'stock_quantity' => $selectedProduct->stock_quantity,
        'selling_price' => (float) $selectedProduct->selling_price,
        'price' => format_ksh($selectedProduct->selling_price),
    ] : null;

    $commonReasons = [
        'Restock from supplier',
        'Damaged in the shop',
        'Returned by a customer',
        'Stocktake correction',
        'Expired goods',
        'Theft or loss',
    ];
@endphp

<form
    method="POST"
    action="{{ $action }}"
    class="space-y-6"
    x-data="{
        endpoint: @js(route('api.products.search')),
        type: @js($currentType),
        mode: @js($currentMode),
        quantity: @js((string) old('quantity', '')),

        // The searchable product box below.
        query: '',
        open: false,
        loading: false,
        results: [],
        selected: null,

        init() {
            const initial = @js($initialProduct);

            if (initial && initial.id) {
                this.selected = initial;
                this.query = initial.name;
            }
        },

        // How many of the chosen product are on the shelf right now.
        get available() {
            return this.selected ? Number(this.selected.stock_quantity) : 0;
        },

        // The signed change this movement will make, worked out the same way
        // the service will: out removes, in adds, and an adjustment either
        // sets the level or moves it by the typed amount.
        get change() {
            const qty = Number(this.quantity || 0);

            if (this.type === 'in') {
                return Math.abs(qty);
            }

            if (this.type === 'out') {
                return -Math.abs(qty);
            }

            return this.mode === 'set' ? qty - this.available : qty;
        },

        get resulting() {
            return this.available + this.change;
        },

        get tooMany() {
            return this.type === 'out' && Number(this.quantity || 0) > this.available;
        },

        async search() {
            this.loading = true;

            try {
                const response = await fetch(this.endpoint + '?q=' + encodeURIComponent(this.query), {
                    headers: { 'Accept': 'application/json' },
                });

                const payload = await response.json();
                this.results = payload.results || [];
            } catch (error) {
                this.results = [];
            } finally {
                this.loading = false;
            }
        },

        choose(product) {
            this.selected = product;
            this.query = product.name;
            this.open = false;
        },

        clear() {
            this.selected = null;
            this.query = '';
            this.results = [];
        },
    }"
>
    @csrf

    {{-- What kind of movement ------------------------------------------------- --}}
    <fieldset>
        <legend class="text-sm font-medium text-slate-700">What is happening?</legend>

        <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-3">
            @foreach (StockMovementType::manual() as $option)
                <label
                    class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-300 p-4 transition"
                    x-bind:class="type === @js($option->value) ? 'border-emerald-500 ring-1 ring-emerald-500 bg-emerald-50' : 'hover:bg-slate-50'"
                >
                    <input
                        type="radio"
                        name="type"
                        value="{{ $option->value }}"
                        class="mt-1 h-4 w-4 border-slate-300 text-emerald-600 focus:ring-emerald-500"
                        x-model="type"
                        @checked($currentType === $option->value)
                        required
                    >

                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-slate-900">{{ $option->label() }}</span>
                        <span class="block text-xs text-slate-500">{{ $option->description() }}</span>
                    </span>
                </label>
            @endforeach
        </div>

        <x-input-error :messages="$errors->get('type')" class="mt-2" />
    </fieldset>

    {{-- Which product --------------------------------------------------------- --}}
    <div class="border-t border-slate-200 pt-6" x-on:click.outside="open = false">
        <x-input-label for="product-search" value="Product" />

        <div class="mt-1 flex gap-2">
            <div class="relative flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <x-icon name="magnifying-glass" class="h-5 w-5" />
                </span>

                <x-text-input
                    id="product-search"
                    type="text"
                    class="block w-full pl-10"
                    placeholder="Type a name, SKU or scan a barcode"
                    autocomplete="off"
                    x-model="query"
                    x-on:input.debounce.300ms="search()"
                    x-on:focus="open = true; search()"
                    x-on:keydown.escape.prevent="open = false"
                />
            </div>

            <x-secondary-button type="button" x-cloak x-show="selected" x-on:click="clear()">
                <x-icon name="x-mark" class="h-4 w-4" />
                Clear
            </x-secondary-button>
        </div>

        {{-- The id that actually gets submitted. --}}
        <input type="hidden" name="product_id" :value="selected ? selected.id : ''" value="{{ old('product_id', $selectedProduct?->id) }}">

        {{-- The dropdown of matches. Alpine fills it from /api/products/search. --}}
        <div
            x-cloak
            x-show="open"
            class="relative z-20 mt-1 max-h-64 overflow-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg"
        >
            <template x-for="product in results" :key="product.id">
                <button
                    type="button"
                    class="flex w-full items-center justify-between gap-3 px-4 py-2 text-left transition hover:bg-slate-50"
                    x-on:click="choose(product)"
                >
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-medium text-slate-900" x-text="product.name"></span>
                        <span class="block truncate font-mono text-xs text-slate-500" x-text="product.sku"></span>
                    </span>

                    <span class="shrink-0 text-right">
                        <span class="block text-xs text-slate-500">Stock <span x-text="product.stock_quantity"></span></span>
                        <span class="block text-xs tabular-nums text-slate-400" x-text="product.price"></span>
                    </span>
                </button>
            </template>

            <p x-show="loading" class="px-4 py-3 text-sm text-slate-500">Searching…</p>
            <p x-show="!loading && results.length === 0" class="px-4 py-3 text-sm text-slate-500">No products match that search.</p>
        </div>

        <p class="mt-2 text-xs text-slate-500" x-cloak x-show="selected">
            <span class="font-medium text-slate-700" x-text="selected ? selected.name : ''"></span>
            currently has <span class="font-medium text-slate-700" x-text="available"></span> in stock.
        </p>

        <x-input-error :messages="$errors->get('product_id')" class="mt-2" />
    </div>

    {{-- How much -------------------------------------------------------------- --}}
    <div class="border-t border-slate-200 pt-6">
        {{-- An adjustment can set the level or move it. The two radios are only
             meaningful for an adjustment, so they are hidden for in and out. --}}
        <div x-cloak x-show="type === 'adjustment'" class="mb-5">
            <x-input-label value="How should the level change?" />

            <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-300 p-3">
                    <input type="radio" name="mode" value="delta" class="h-4 w-4 border-slate-300 text-emerald-600 focus:ring-emerald-500" x-model="mode" @checked($currentMode === 'delta')>
                    <span class="text-sm text-slate-700">Add to or subtract from the level</span>
                </label>

                <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-300 p-3">
                    <input type="radio" name="mode" value="set" class="h-4 w-4 border-slate-300 text-emerald-600 focus:ring-emerald-500" x-model="mode" @checked($currentMode === 'set')>
                    <span class="text-sm text-slate-700">Set the level to a fixed number</span>
                </label>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="quantity" value="Quantity" />

                <x-text-input
                    id="quantity"
                    name="quantity"
                    type="number"
                    step="1"
                    class="mt-1 block w-full"
                    x-model="quantity"
                    x-bind:min="type === 'adjustment' ? (mode === 'set' ? 0 : -1000000) : 1"
                    x-bind:max="type === 'out' ? available : 1000000"
                    required
                />

                <p class="mt-1 text-xs text-slate-500" x-cloak x-show="type === 'in'">How many arrived.</p>
                <p class="mt-1 text-xs text-slate-500" x-cloak x-show="type === 'out'">How many are leaving the shop.</p>
                <p class="mt-1 text-xs text-slate-500" x-cloak x-show="type === 'adjustment' && mode === 'delta'">A positive number adds stock, a negative number removes it.</p>
                <p class="mt-1 text-xs text-slate-500" x-cloak x-show="type === 'adjustment' && mode === 'set'">The new number of items on the shelf.</p>

                <p class="mt-1 text-xs font-medium text-rose-600" x-cloak x-show="tooMany">
                    More than the <span x-text="available"></span> in stock.
                </p>

                <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
            </div>

            {{-- A live preview of the level the shelf will be left at. --}}
            <div class="flex items-end">
                <div x-cloak x-show="selected" class="w-full rounded-lg bg-slate-50 px-4 py-3">
                    <p class="text-xs text-slate-500">Stock after this movement</p>
                    <p
                        class="mt-1 text-lg font-bold tabular-nums"
                        x-bind:class="resulting < 0 ? 'text-rose-600' : 'text-slate-900'"
                        x-text="resulting"
                    ></p>
                </div>
            </div>
        </div>
    </div>

    {{-- Why and what it refers to -------------------------------------------- --}}
    <div class="grid grid-cols-1 gap-5 border-t border-slate-200 pt-6 sm:grid-cols-2">
        <div>
            <x-input-label for="reason" value="Reason" />

            <x-text-input
                id="reason"
                name="reason"
                type="text"
                list="common-reasons"
                class="mt-1 block w-full"
                :value="old('reason')"
                placeholder="Restock from supplier"
            />

            <datalist id="common-reasons">
                @foreach ($commonReasons as $reason)
                    <option value="{{ $reason }}"></option>
                @endforeach
            </datalist>

            <p class="mt-1 text-xs text-slate-500">A short note explaining the movement.</p>

            <x-input-error :messages="$errors->get('reason')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="reference" value="Reference (optional)" />

            <x-text-input
                id="reference"
                name="reference"
                type="text"
                class="mt-1 block w-full"
                :value="old('reference')"
                placeholder="Supplier invoice #, receipt, etc."
            />

            <x-input-error :messages="$errors->get('reference')" class="mt-2" />
        </div>
    </div>

    {{-- Actions --------------------------------------------------------------- --}}
    <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-5">
        <x-link-button variant="secondary" :href="route('stock.index')">Cancel</x-link-button>

        <x-primary-button x-bind:disabled="! selected || tooMany">
            Record movement
        </x-primary-button>
    </div>
</form>
