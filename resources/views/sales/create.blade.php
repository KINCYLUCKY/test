<x-app-layout>
    <x-page-header
        title="Point of sale"
        description="Add items, take payment and print a receipt."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('sales.index')">
                <x-icon name="clock" class="h-4 w-4" />
                Sales history
            </x-link-button>
        </x-slot>
    </x-page-header>

    {{-- Server-side errors from the last attempt (a line ran out of stock, the
         cash was short, a credit sale had no customer) are shown above the
         till so nothing is silently lost. --}}
    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
            <p class="font-semibold">The sale was not completed:</p>
            <ul class="mt-1 list-inside list-disc space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        id="pos-form"
        method="POST"
        action="{{ route('sales.store') }}"
        x-data="pos(@js($config))"
        @keydown.window.f2.prevent="focusSearch()"
        @keydown.window.f9.prevent="submit()"
    >
        @csrf

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-10">
            {{-- Left: the product grid --------------------------------------- --}}
            <section class="lg:col-span-7">
                <x-card>
                    {{-- Search --}}
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <x-icon name="magnifying-glass" class="h-5 w-5" />
                        </span>

                        <x-text-input
                            id="pos-search"
                            type="search"
                            class="block w-full pl-10 text-base"
                            placeholder="Search a product or scan a barcode… (F2)"
                            autocomplete="off"
                            x-ref="search"
                            x-model="search"
                            x-on:keydown.enter.prevent="addFirstResult()"
                            x-on:keydown.escape.prevent="search = ''"
                        />
                    </div>

                    {{-- Category chips --}}
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="rounded-full px-3 py-1 text-xs font-medium ring-1 ring-inset transition"
                            x-bind:class="category === '' ? 'bg-emerald-600 text-white ring-emerald-600' : 'bg-white text-slate-600 ring-slate-300 hover:bg-slate-50'"
                            x-on:click="category = ''"
                        >
                            All
                        </button>

                        <template x-for="chip in categories" :key="chip.id">
                            <button
                                type="button"
                                class="rounded-full px-3 py-1 text-xs font-medium ring-1 ring-inset transition"
                                x-bind:class="String(chip.id) === String(category) ? 'bg-emerald-600 text-white ring-emerald-600' : 'bg-white text-slate-600 ring-slate-300 hover:bg-slate-50'"
                                x-on:click="category = chip.id"
                                x-text="chip.name"
                            ></button>
                        </template>
                    </div>

                    {{-- The grid --}}
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                        <template x-for="product in filteredProducts" :key="product.id">
                            <button
                                type="button"
                                class="flex h-full flex-col justify-between gap-3 rounded-lg border border-slate-200 bg-white p-3 text-left transition hover:border-emerald-400 hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-40"
                                x-bind:disabled="product.out"
                                x-on:click="addProduct(product)"
                            >
                                <span class="block">
                                    <span class="block text-sm font-medium leading-snug text-slate-900" x-text="product.name"></span>
                                    <span class="mt-0.5 block font-mono text-[11px] text-slate-400" x-text="product.sku"></span>
                                </span>

                                <span class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-bold text-emerald-700" x-text="product.price_label"></span>
                                    <span
                                        class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                                        x-bind:class="product.out ? 'bg-rose-100 text-rose-800 ring-rose-600/20' : (product.low ? 'bg-amber-100 text-amber-800 ring-amber-600/20' : 'bg-emerald-100 text-emerald-800 ring-emerald-600/20')"
                                    >
                                        <span x-text="product.stock"></span>
                                    </span>
                                </span>
                            </button>
                        </template>
                    </div>

                    <p x-cloak x-show="filteredProducts.length === 0" class="mt-6 text-center text-sm text-slate-500">
                        No products match that search.
                    </p>
                </x-card>
            </section>

            {{-- Right: the cart --------------------------------------------- --}}
            <aside class="lg:col-span-3">
                <div class="space-y-4 lg:sticky lg:top-24">
                    <x-card>
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-semibold text-slate-900">Cart</h2>
                            <span class="text-xs text-slate-500">
                                <span x-text="itemCount"></span> item<span x-show="itemCount === 1"> </span><span x-show="itemCount !== 1">s</span>
                            </span>
                        </div>

                        {{-- Empty state --}}
                        <p x-cloak x-show="items.length === 0" class="mt-4 rounded-lg border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-500">
                            Tap a product to start the sale.
                        </p>

                        {{-- Lines --}}
                        <div class="mt-3 space-y-2">
                            <template x-for="(item, index) in items" :key="item.product_id">
                                <div class="rounded-lg border border-slate-200 p-2">
                                    {{-- The values the server reads. --}}
                                    <input type="hidden" x-bind:name="'items[' + index + '][product_id]'" x-bind:value="item.product_id">
                                    <input type="hidden" x-bind:name="'items[' + index + '][quantity]'" x-bind:value="item.quantity">

                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-medium text-slate-900" x-text="item.name"></p>
                                            <p class="text-xs text-slate-500">
                                                <span x-text="money(item.price)"></span> each
                                            </p>
                                        </div>

                                        <button
                                            type="button"
                                            class="rounded p-1 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                            x-on:click="removeItem(item)"
                                            x-bind:aria-label="'Remove ' + item.name"
                                        >
                                            <x-icon name="x-mark" class="h-4 w-4" />
                                        </button>
                                    </div>

                                    <div class="mt-2 flex items-center justify-between">
                                        <div class="flex items-center gap-1">
                                            <button
                                                type="button"
                                                class="flex h-6 w-6 items-center justify-center rounded border border-slate-300 text-slate-600 transition hover:bg-slate-50"
                                                x-on:click="decrement(item)"
                                                x-bind:aria-label="'Reduce ' + item.name"
                                            >
                                                <x-icon name="minus" class="h-3.5 w-3.5" />
                                            </button>

                                            <span class="w-8 text-center text-sm font-semibold tabular-nums" x-text="item.quantity"></span>

                                            <button
                                                type="button"
                                                class="flex h-6 w-6 items-center justify-center rounded border border-slate-300 text-slate-600 transition hover:bg-slate-50 disabled:opacity-40"
                                                x-on:click="increment(item)"
                                                x-bind:disabled="item.quantity >= item.stock"
                                                x-bind:aria-label="'Add another ' + item.name"
                                            >
                                                <x-icon name="plus" class="h-3.5 w-3.5" />
                                            </button>
                                        </div>

                                        <span class="text-sm font-semibold tabular-nums text-slate-900" x-text="money(lineTotal(item))"></span>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- Customer --}}
                        <div class="mt-4 border-t border-slate-200 pt-4">
                            <x-input-label value="Customer" />

                            <div class="relative mt-1" x-on:click.outside="customerOpen = false">
                                <input type="hidden" name="customer_id" x-bind:value="customerId">

                                <x-text-input
                                    type="text"
                                    class="block w-full"
                                    placeholder="Walk-in customer"
                                    autocomplete="off"
                                    x-model="customerQuery"
                                    x-on:focus="customerOpen = true"
                                    x-on:input="customerOpen = true"
                                    x-on:keydown.enter.prevent="filteredCustomers.length && chooseCustomer(filteredCustomers[0])"
                                />

                                <div
                                    x-cloak
                                    x-show="customerOpen"
                                    class="absolute z-30 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg"
                                >
                                    <button
                                        type="button"
                                        class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left text-sm text-slate-700 transition hover:bg-slate-50"
                                        x-on:click="clearCustomer()"
                                    >
                                        Walk-in customer
                                    </button>

                                    <template x-for="customer in filteredCustomers" :key="customer.id">
                                        <button
                                            type="button"
                                            class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left transition hover:bg-slate-50"
                                            x-on:click="chooseCustomer(customer)"
                                        >
                                            <span class="truncate text-sm text-slate-900" x-text="customer.name"></span>
                                            <span class="shrink-0 text-xs text-slate-500" x-text="customer.phone"></span>
                                        </button>
                                    </template>

                                    <p x-show="filteredCustomers.length === 0" class="px-3 py-2 text-sm text-slate-500">
                                        No customers match.
                                    </p>
                                </div>
                            </div>

                            <p x-cloak x-show="needsCustomer && customerId === ''" class="mt-1 text-xs font-medium text-rose-600">
                                A credit sale needs a customer, not a walk-in.
                            </p>

                            <x-input-error :messages="$errors->get('customer_id')" class="mt-1" />
                        </div>

                        {{-- Discount --}}
                        <div class="mt-4 border-t border-slate-200 pt-4">
                            <x-input-label value="Discount" />

                            <div class="mt-1 grid grid-cols-2 gap-2">
                                <x-select-input name="discount_type" class="block w-full" x-model="discountType">
                                    <option value="none">None</option>
                                    <option value="fixed">Amount (KSh)</option>
                                    <option value="percent">Percent (%)</option>
                                </x-select-input>

                                <x-text-input
                                    name="discount_value"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="block w-full"
                                    placeholder="0"
                                    x-model="discountValue"
                                    x-bind:disabled="discountType === 'none'"
                                />
                            </div>
                        </div>

                        {{-- Payment --}}
                        <div class="mt-4 border-t border-slate-200 pt-4">
                            <x-input-label value="Payment method" />

                            <input type="hidden" name="payment_method" x-bind:value="payment">

                            <div class="mt-1 grid grid-cols-3 gap-2">
                                <template x-for="option in [['cash', 'Cash'], ['mpesa', 'M-Pesa'], ['credit', 'Credit']]" :key="option[0]">
                                    <button
                                        type="button"
                                        class="rounded-lg border px-2 py-2 text-xs font-semibold transition"
                                        x-bind:class="payment === option[0] ? 'border-emerald-500 bg-emerald-50 text-emerald-700 ring-1 ring-emerald-500' : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50'"
                                        x-on:click="setPayment(option[0])"
                                        x-text="option[1]"
                                    ></button>
                                </template>
                            </div>

                            {{-- Cash: what was handed over and the change. --}}
                            <div x-cloak x-show="payment === 'cash'" class="mt-3">
                                <x-input-label for="amount_paid" value="Amount paid" />

                                <x-text-input
                                    id="amount_paid"
                                    name="amount_paid"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="mt-1 block w-full"
                                    placeholder="0.00"
                                    x-model="amountPaid"
                                />

                                <p class="mt-1 text-sm" x-show="shortfall === 0">
                                    Change: <span class="font-semibold text-slate-900" x-text="money(change)"></span>
                                </p>

                                <p x-cloak x-show="shortfall > 0" class="mt-1 text-xs font-medium text-rose-600">
                                    Short by <span x-text="money(shortfall)"></span>.
                                </p>

                                <x-input-error :messages="$errors->get('amount_paid')" class="mt-1" />
                            </div>

                            <p x-cloak x-show="payment === 'credit'" class="mt-2 text-xs text-slate-500">
                                Nothing is paid now; the full total is added to the customer's debt.
                            </p>

                            <p x-cloak x-show="payment === 'mpesa'" class="mt-2 text-xs text-slate-500">
                                Confirm the M-Pesa payment has landed before completing the sale.
                            </p>
                        </div>

                        {{-- VAT --}}
                        <div x-cloak x-show="vatRegistered" class="mt-4 border-t border-slate-200 pt-4">
                            <label class="flex cursor-pointer items-center gap-2">
                                <input
                                    type="checkbox"
                                    name="apply_vat"
                                    value="1"
                                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                    x-model="applyVat"
                                >
                                <span class="text-sm text-slate-700">
                                    Add VAT (<span x-text="vatRate"></span>%)
                                </span>
                            </label>
                        </div>

                        {{-- Note --}}
                        <div class="mt-4 border-t border-slate-200 pt-4">
                            <x-input-label for="sale-note" value="Note (optional)" />

                            <x-text-input
                                id="sale-note"
                                name="notes"
                                type="text"
                                class="mt-1 block w-full"
                                placeholder="Anything worth remembering about this sale"
                                x-model="notes"
                            />
                        </div>

                        {{-- Totals --}}
                        <div class="mt-4 space-y-1 border-t border-slate-200 pt-4 text-sm">
                            <div class="flex justify-between text-slate-600">
                                <span>Subtotal</span>
                                <span class="tabular-nums" x-text="money(subtotal)"></span>
                            </div>

                            <div class="flex justify-between text-slate-600" x-cloak x-show="discount > 0">
                                <span>Discount</span>
                                <span class="tabular-nums">-<span x-text="money(discount)"></span></span>
                            </div>

                            <div class="flex justify-between text-slate-600" x-cloak x-show="vatRegistered && applyVat">
                                <span>VAT</span>
                                <span class="tabular-nums" x-text="money(vat)"></span>
                            </div>

                            <div class="mt-2 flex items-baseline justify-between border-t border-slate-200 pt-2">
                                <span class="text-sm font-medium text-slate-700">Total</span>
                                <span class="text-2xl font-bold tracking-tight text-slate-900" x-text="money(total)"></span>
                            </div>
                        </div>

                        {{-- Complete --}}
                        <button
                            type="submit"
                            class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            x-bind:disabled="! canComplete"
                        >
                            Complete sale
                            <kbd class="rounded border border-white/40 px-1.5 text-[10px] font-semibold">F9</kbd>
                        </button>

                        <p class="mt-2 text-center text-[11px] text-slate-400">
                            F2 search &middot; Enter adds the first match &middot; F9 completes
                        </p>
                    </x-card>
                </div>
            </aside>
        </div>
    </form>
</x-app-layout>
