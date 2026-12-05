<x-app-layout title="Settings">
    @php
        // Which card should be open when the page loads? If a form failed
        // validation, reopen the tab that owns the field that failed, so the
        // shopkeeper is not left staring at a blank-looking screen.
        $openTab = 'business';

        $sections = [
            'business' => ['business_name', 'business_email', 'business_address', 'business_phone', 'logo'],
            'tax' => ['vat_rate', 'vat_registered'],
            'inventory' => ['low_stock_threshold', 'default_reorder_level'],
            'receipt' => ['receipt_footer', 'receipt_show_logo'],
            'users' => ['role', 'is_active'],
            'bulk' => ['ids', 'bulk'],
        ];

        $failedFields = $errors->getBag('default')->keys();

        foreach ($sections as $section => $fields) {
            if (array_intersect($fields, $failedFields) !== []) {
                $openTab = $section;
                break;
            }
        }

        // Reopen the bulk delete tab when we arrived here from a delete, a
        // page of its list or its filter, so the shopkeeper lands back where
        // they were instead of on the first card.
        if (request('tab') === 'bulk' || request()->filled('bulk')) {
            $openTab = 'bulk';
        }
    @endphp

    <x-page-header
        title="Settings"
        description="Business details, tax, stock alerts, receipts, user accounts and backups."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('settings.backup')" data-confirm="Download a full backup of the database now?">
                <x-icon name="arrow-down-tray" class="h-4 w-4" />
                Download database
            </x-link-button>
        </x-slot>
    </x-page-header>

    {{-- The whole screen is one Alpine scope. "tab" remembers which card is
         open; nothing is sent to the server until a form is submitted. --}}
    <div x-data="{ tab: @js($openTab) }">
        <div role="tablist" class="mb-4 flex flex-wrap gap-1 rounded-xl border border-slate-200 bg-white p-1 shadow-sm">
            @foreach ([
                'business' => 'Business',
                'tax' => 'Tax',
                'inventory' => 'Inventory',
                'receipt' => 'Receipt',
                'users' => 'Users',
                'bulk' => 'Bulk delete',
                'backup' => 'Backup',
            ] as $key => $label)
                <button
                    type="button"
                    role="tab"
                    @click="tab = '{{ $key }}'"
                    :aria-selected="tab === '{{ $key }}'"
                    :class="tab === '{{ $key }}' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                    class="rounded-lg px-3 py-2 text-xs font-semibold transition"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- Business ------------------------------------------------------- --}}
        <div x-show="tab === 'business'" x-cloak>
            <x-card title="Business details" description="These details print at the top of every receipt.">
                <form
                    method="POST"
                    action="{{ route('settings.business') }}"
                    enctype="multipart/form-data"
                    class="grid grid-cols-1 gap-5 sm:grid-cols-2"
                >
                    @csrf
                    @method('PATCH')

                    <div class="sm:col-span-2">
                        <x-input-label for="business_name" value="Business name" />
                        <x-text-input
                            id="business_name"
                            name="business_name"
                            type="text"
                            class="mt-1 block w-full"
                            :value="old('business_name', $settings['business_name'])"
                            required
                            maxlength="255"
                        />
                        <x-input-error :messages="$errors->get('business_name')" class="mt-1" />
                    </div>

                    <div class="sm:col-span-2">
                        <x-input-label for="business_address" value="Address" />
                        <x-text-input
                            id="business_address"
                            name="business_address"
                            type="text"
                            class="mt-1 block w-full"
                            :value="old('business_address', $settings['business_address'])"
                            maxlength="255"
                        />
                        <x-input-error :messages="$errors->get('business_address')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="business_phone" value="Phone" />
                        <x-text-input
                            id="business_phone"
                            name="business_phone"
                            type="text"
                            class="mt-1 block w-full"
                            :value="old('business_phone', $settings['business_phone'])"
                            maxlength="50"
                        />
                        <x-input-error :messages="$errors->get('business_phone')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="business_email" value="Email" />
                        <x-text-input
                            id="business_email"
                            name="business_email"
                            type="email"
                            class="mt-1 block w-full"
                            :value="old('business_email', $settings['business_email'])"
                            maxlength="255"
                        />
                        <x-input-error :messages="$errors->get('business_email')" class="mt-1" />
                    </div>

                    <div class="sm:col-span-2">
                        <x-input-label for="logo" value="Logo" />

                        <div class="mt-1 flex flex-wrap items-center gap-4">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="Current logo" class="h-12 w-auto max-w-[10rem] rounded border border-slate-200 bg-white object-contain p-1">
                            @else
                                <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-slate-100 text-slate-400">
                                    <x-icon name="photo" class="h-6 w-6" />
                                </span>
                            @endif

                            <input
                                id="logo"
                                name="logo"
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                class="block text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-emerald-700 hover:file:bg-emerald-100"
                            >
                        </div>

                        <p class="mt-1 text-xs text-slate-500">PNG, JPG or WebP, up to 2 MB. Leave empty to keep the current logo.</p>
                        <x-input-error :messages="$errors->get('logo')" class="mt-1" />
                    </div>

                    <div class="sm:col-span-2">
                        <x-primary-button>Save business details</x-primary-button>
                    </div>
                </form>
            </x-card>
        </div>

        {{-- Tax ------------------------------------------------------------ --}}
        <div x-show="tab === 'tax'" x-cloak>
            <x-card title="Tax" description="Kenya's standard VAT rate is 16%.">
                <form method="POST" action="{{ route('settings.tax') }}" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    @csrf
                    @method('PATCH')

                    <div>
                        <x-input-label for="vat_rate" value="VAT rate (%)" />
                        <x-text-input
                            id="vat_rate"
                            name="vat_rate"
                            type="number"
                            step="0.01"
                            min="0"
                            max="100"
                            class="mt-1 block w-full"
                            :value="old('vat_rate', $settings['vat_rate'])"
                            required
                        />
                        <x-input-error :messages="$errors->get('vat_rate')" class="mt-1" />
                    </div>

                    <div class="flex items-start sm:items-center">
                        <label class="inline-flex items-center gap-2">
                            <input type="hidden" name="vat_registered" value="0">
                            <input
                                type="checkbox"
                                name="vat_registered"
                                value="1"
                                class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                @checked(old('vat_registered', $settings['vat_registered']))
                            >
                            <span class="text-sm text-slate-700">This shop is VAT-registered</span>
                        </label>
                    </div>

                    <div class="sm:col-span-2">
                        <x-primary-button>Save tax settings</x-primary-button>
                    </div>
                </form>
            </x-card>
        </div>

        {{-- Inventory ------------------------------------------------------ --}}
        <div x-show="tab === 'inventory'" x-cloak>
            <x-card title="Inventory" description="When the shop should warn you that stock is running out.">
                <form method="POST" action="{{ route('settings.inventory') }}" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    @csrf
                    @method('PATCH')

                    <div>
                        <x-input-label for="default_reorder_level" value="Default reorder level" />
                        <x-text-input
                            id="default_reorder_level"
                            name="default_reorder_level"
                            type="number"
                            min="0"
                            max="1000000"
                            class="mt-1 block w-full"
                            :value="old('default_reorder_level', $settings['default_reorder_level'])"
                            required
                        />
                        <p class="mt-1 text-xs text-slate-500">Pre-filled on the "add product" form.</p>
                        <x-input-error :messages="$errors->get('default_reorder_level')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="low_stock_threshold" value="Low stock threshold" />
                        <x-text-input
                            id="low_stock_threshold"
                            name="low_stock_threshold"
                            type="number"
                            min="0"
                            max="1000000"
                            class="mt-1 block w-full"
                            :value="old('low_stock_threshold', $settings['low_stock_threshold'])"
                            required
                        />
                        <p class="mt-1 text-xs text-slate-500">A shop-wide alert line. A product warns you at whichever is higher: this number or its own reorder level.</p>
                        <x-input-error :messages="$errors->get('low_stock_threshold')" class="mt-1" />
                    </div>

                    <div class="sm:col-span-2">
                        <x-primary-button>Save inventory settings</x-primary-button>
                    </div>
                </form>
            </x-card>
        </div>

        {{-- Receipt -------------------------------------------------------- --}}
        <div x-show="tab === 'receipt'" x-cloak>
            <x-card title="Receipt" description="What appears at the bottom of a printed receipt.">
                <form method="POST" action="{{ route('settings.receipt') }}" class="space-y-5">
                    @csrf
                    @method('PATCH')

                    <div>
                        <x-input-label for="receipt_footer" value="Footer message" />
                        <x-textarea-input
                            id="receipt_footer"
                            name="receipt_footer"
                            rows="3"
                            maxlength="500"
                            class="mt-1 block w-full"
                        >{{ old('receipt_footer', $settings['receipt_footer']) }}</x-textarea-input>
                        <x-input-error :messages="$errors->get('receipt_footer')" class="mt-1" />
                    </div>

                    <label class="inline-flex items-center gap-2">
                        <input type="hidden" name="receipt_show_logo" value="0">
                        <input
                            type="checkbox"
                            name="receipt_show_logo"
                            value="1"
                            class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                            @checked(old('receipt_show_logo', $settings['receipt_show_logo']))
                        >
                        <span class="text-sm text-slate-700">Show the business logo on receipts</span>
                    </label>

                    <div>
                        <x-primary-button>Save receipt settings</x-primary-button>
                    </div>
                </form>
            </x-card>
        </div>

        {{-- Users ---------------------------------------------------------- --}}
        <div x-show="tab === 'users'" x-cloak>
            <x-card title="User accounts" description="Change a role or switch an account off. Old sales keep the person's name either way.">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] text-left text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Name</th>
                                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Email</th>
                                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Current</th>
                                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Role</th>
                                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Status</th>
                                <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <span class="sr-only">Save</span>
                                </th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($users as $user)
                                <tr class="border-t border-slate-100 align-middle">
                                    <td class="px-4 py-3 font-medium text-slate-900">
                                        {{ $user->name }}
                                        @if ($user->is(auth()->user()))
                                            <span class="ml-1 text-xs font-normal text-slate-400">(you)</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $user->email }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-1.5">
                                            <x-role-badge :role="$user->role" />
                                            <x-active-badge :active="$user->is_active" />
                                        </div>
                                    </td>

                                    {{-- Each row is its own form, so one save never touches another account. --}}
                                    <td class="px-4 py-3" colspan="3">
                                        <form
                                            method="POST"
                                            action="{{ route('settings.users.update', $user) }}"
                                            class="flex flex-wrap items-center justify-end gap-2"
                                            data-confirm="Save changes to {{ $user->name }}?"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <x-select-input name="role" class="text-sm">
                                                @foreach (App\Enums\UserRole::cases() as $role)
                                                    <option value="{{ $role->value }}" @selected($user->role === $role)>
                                                        {{ $role->label() }}
                                                    </option>
                                                @endforeach
                                            </x-select-input>

                                            <label class="inline-flex items-center gap-1.5 text-xs text-slate-600">
                                                <input type="hidden" name="is_active" value="0">
                                                <input
                                                    type="checkbox"
                                                    name="is_active"
                                                    value="1"
                                                    class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                    @checked($user->is_active)
                                                >
                                                Active
                                            </label>

                                            <x-secondary-button type="submit">Save</x-secondary-button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        {{-- Bulk delete --------------------------------------------------- --}}
        @include('settings.partials.bulk-delete')

        {{-- Backup --------------------------------------------------------- --}}
        <div x-show="tab === 'backup'" x-cloak>
            <x-card title="Database backup" description="Keep a copy somewhere safe, or hand it to a developer if something goes wrong.">
                <div class="space-y-4">
                    <p class="text-sm text-slate-600">
                        This builds a complete SQL dump of every table - products, sales, customers, debts and settings - and downloads it to your computer. The copy on the server is removed as soon as the download starts.
                    </p>

                    <div class="rounded-lg bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Prefer the command line?</p>
                        <p class="mt-1 text-sm text-slate-600">
                            The same backup can be written to the server with
                            <code class="rounded bg-white px-1.5 py-0.5 font-mono text-xs text-slate-800 ring-1 ring-slate-200">php artisan balsheet:backup</code>.
                        </p>
                    </div>

                    <x-link-button :href="route('settings.backup')" data-confirm="Download a full backup of the database now?">
                        <x-icon name="arrow-down-tray" class="h-4 w-4" />
                        Download database
                    </x-link-button>
                </div>
            </x-card>
        </div>
    </div>
</x-app-layout>
