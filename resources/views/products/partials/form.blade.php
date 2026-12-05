@php
    /** @var \App\Models\Product $product */
    $isEdit = $product->exists;

    // Staff may set a price when they add a product, but they may not change
    // it afterwards. The boxes go read only, and UpdateProductRequest rejects a
    // changed price even if someone edits the HTML and re-enables them.
    $lockPrices = $isEdit && ! auth()->user()->isAdmin();
@endphp

<form
    method="POST"
    action="{{ $action }}"
    enctype="multipart/form-data"
    class="space-y-6"
    x-data="{
        buying: {{ (float) old('buying_price', $product->buying_price) }},
        selling: {{ (float) old('selling_price', $product->selling_price) }},

        // Same shape as format_ksh() on the server: KSh 1,250.00
        money(value) {
            return 'KSh ' + Number(value || 0).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        // Live margin, worked out the same way as the Product model does:
        // profit over the buying price.
        get margin() {
            return (Number(this.selling) || 0) - (Number(this.buying) || 0);
        },

        get marginPercent() {
            return Number(this.buying) > 0 ? (this.margin / Number(this.buying)) * 100 : 0;
        },

        get belowCost() {
            return Number(this.selling) > 0 && Number(this.buying) > 0 && Number(this.selling) < Number(this.buying);
        },

        // A valid EAN-13: twelve digits plus the check digit the scanner
        // verifies. The 200 prefix marks it as an in-store barcode.
        generateBarcode() {
            let digits = '200';

            for (let i = 0; i < 9; i++) {
                digits += Math.floor(Math.random() * 10);
            }

            let sum = 0;

            for (let i = 0; i < 12; i++) {
                sum += Number(digits[i]) * (i % 2 === 0 ? 1 : 3);
            }

            return digits + ((10 - (sum % 10)) % 10);
        }
    }"
>
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    {{-- Identity ------------------------------------------------------------ --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="sku" value="SKU" />

            <x-text-input
                id="sku"
                name="sku"
                type="text"
                class="mt-1 block w-full"
                :value="old('sku', $product->sku)"
                placeholder="Leave empty to generate"
            />

            <p class="mt-1 text-xs text-slate-500">The internal stock code, for example PRD-0001.</p>

            <x-input-error :messages="$errors->get('sku')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="name" value="Product name" />

            <x-text-input
                id="name"
                name="name"
                type="text"
                class="mt-1 block w-full"
                :value="old('name', $product->name)"
                required
                autofocus
            />

            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="description" value="Description" />

            <x-textarea-input
                id="description"
                name="description"
                rows="3"
                class="mt-1 block w-full"
            >{{ old('description', $product->description) }}</x-textarea-input>

            <x-input-error :messages="$errors->get('description')" class="mt-2" />
        </div>
    </div>

    {{-- Where it belongs ---------------------------------------------------- --}}
    <div class="grid grid-cols-1 gap-5 border-t border-slate-200 pt-6 sm:grid-cols-2">
        <div>
            <x-input-label for="category_id" value="Category" />

            <x-select-input id="category_id" name="category_id" class="mt-1 block w-full">
                <option value="">Uncategorised</option>

                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </x-select-input>

            <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="supplier_id" value="Supplier" />

            <x-select-input id="supplier_id" name="supplier_id" class="mt-1 block w-full">
                <option value="">No usual supplier</option>

                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $product->supplier_id) === (string) $supplier->id)>
                        {{ $supplier->name }}
                    </option>
                @endforeach
            </x-select-input>

            <x-input-error :messages="$errors->get('supplier_id')" class="mt-2" />
        </div>
    </div>

    {{-- Pricing ------------------------------------------------------------- --}}
    <div class="border-t border-slate-200 pt-6">
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="buying_price" value="Buying price (KSh)" />

                <x-text-input
                    id="buying_price"
                    name="buying_price"
                    type="number"
                    step="0.01"
                    min="0.01"
                    class="mt-1 block w-full disabled:bg-slate-100"
                    :readonly="$lockPrices"
                    value="{{ old('buying_price', $product->buying_price) }}"
                    x-on:input="buying = $event.target.value"
                    required
                />

                <x-input-error :messages="$errors->get('buying_price')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="selling_price" value="Selling price (KSh)" />

                <x-text-input
                    id="selling_price"
                    name="selling_price"
                    type="number"
                    step="0.01"
                    min="0.01"
                    class="mt-1 block w-full disabled:bg-slate-100"
                    :readonly="$lockPrices"
                    value="{{ old('selling_price', $product->selling_price) }}"
                    x-on:input="selling = $event.target.value"
                    required
                />

                <x-input-error :messages="$errors->get('selling_price')" class="mt-2" />
            </div>
        </div>

        @if ($lockPrices)
            <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                Only an administrator can change a price.
            </p>
        @endif

        {{-- Live margin preview, recalculated as the two prices are typed. --}}
        <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg bg-slate-50 px-4 py-3">
            <p class="text-sm text-slate-600">
                Margin:
                <span class="font-semibold text-slate-900" x-text="money(margin)"></span>
                (<span class="font-semibold text-slate-900" x-text="marginPercent.toFixed(2)"></span>% on cost)
            </p>

            <p x-cloak x-show="belowCost" class="text-sm font-medium text-rose-600">
                Warning: the selling price is below the buying price, so every sale loses money.
            </p>
        </div>
    </div>

    {{-- Stock --------------------------------------------------------------- --}}
    <div class="grid grid-cols-1 gap-5 border-t border-slate-200 pt-6 sm:grid-cols-2">
        @if ($isEdit)
            <div>
                <x-input-label value="Stock on hand" />

                <div class="mt-1 flex items-center gap-3">
                    <x-stock-badge :product="$product" />

                    <p class="text-xs text-slate-500">
                        Stock only changes through stock movements, so there is nothing to edit here.
                    </p>
                </div>
            </div>
        @else
            <div>
                <x-input-label for="stock_quantity" value="Opening stock" />

                <x-text-input
                    id="stock_quantity"
                    name="stock_quantity"
                    type="number"
                    min="0"
                    step="1"
                    class="mt-1 block w-full"
                    :value="old('stock_quantity', $product->stock_quantity)"
                    required
                />

                <p class="mt-1 text-xs text-slate-500">How many are on the shelf today.</p>

                <x-input-error :messages="$errors->get('stock_quantity')" class="mt-2" />
            </div>
        @endif

        <div>
            <x-input-label for="reorder_level" value="Reorder level" />

            <x-text-input
                id="reorder_level"
                name="reorder_level"
                type="number"
                min="0"
                step="1"
                class="mt-1 block w-full"
                :value="old('reorder_level', $product->reorder_level)"
                required
            />

            <p class="mt-1 text-xs text-slate-500">At or below this, the product is flagged as low stock.</p>

            <x-input-error :messages="$errors->get('reorder_level')" class="mt-2" />
        </div>
    </div>

    {{-- Barcode and photo --------------------------------------------------- --}}
    <div class="grid grid-cols-1 gap-5 border-t border-slate-200 pt-6 sm:grid-cols-2">
        <div>
            <x-input-label for="barcode" value="Barcode" />

            <div class="mt-1 flex gap-2">
                <x-text-input
                    id="barcode"
                    name="barcode"
                    type="text"
                    class="block w-full"
                    x-ref="barcode"
                    :value="old('barcode', $product->barcode)"
                    placeholder="Scan, type or generate"
                />

                <x-secondary-button type="button" x-on:click="$refs.barcode.value = generateBarcode()">
                    Generate
                </x-secondary-button>
            </div>

            <p class="mt-1 text-xs text-slate-500">Leave empty to use the SKU on the printed label.</p>

            <x-input-error :messages="$errors->get('barcode')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="image" value="Photo" />

            <div class="mt-1 flex items-start gap-4">
                <img
                    x-ref="preview"
                    @if ($product->image_url) src="{{ $product->image_url }}" @endif
                    alt=""
                    class="h-20 w-20 shrink-0 rounded-lg border border-slate-200 bg-slate-50 object-cover {{ $product->image_url ? '' : 'hidden' }}"
                >

                <div class="min-w-0 flex-1">
                    <input
                        id="image"
                        name="image"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-emerald-700 hover:file:bg-emerald-100"
                        x-on:change="$refs.preview.src = $event.target.files.length ? URL.createObjectURL($event.target.files[0]) : $refs.preview.src; $refs.preview.classList.remove('hidden');"
                    >

                    <p class="mt-1 text-xs text-slate-500">JPG, PNG or WebP, up to 2 MB.</p>
                </div>
            </div>

            <x-input-error :messages="$errors->get('image')" class="mt-2" />
        </div>
    </div>

    {{-- Status -------------------------------------------------------------- --}}
    <div class="border-t border-slate-200 pt-6">
        {{-- A hidden field of the same name means "off" is always submitted, so
             the box comes back ticked or unticked exactly as it was left. --}}
        <input type="hidden" name="is_active" value="0">

        <label for="is_active" class="flex items-center gap-3">
            <input
                id="is_active"
                name="is_active"
                type="checkbox"
                value="1"
                class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                @checked(old('is_active', $product->is_active))
            >

            <span class="text-sm text-slate-700">Available for sale</span>
        </label>

        <p class="mt-1 text-xs text-slate-500">An inactive product stays on file but is hidden from the till.</p>
    </div>

    {{-- Actions ------------------------------------------------------------- --}}
    <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-5">
        <x-link-button variant="secondary" :href="$isEdit ? route('products.show', $product) : route('products.index')">
            Cancel
        </x-link-button>

        <x-primary-button>
            {{ $isEdit ? 'Save changes' : 'Add product' }}
        </x-primary-button>
    </div>
</form>
