@php
    /** @var \App\Models\Supplier $supplier */
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        {{-- Name --}}
        <div>
            <x-input-label for="name" value="Supplier name" />
            <x-text-input
                id="name"
                name="name"
                type="text"
                class="mt-1 block w-full"
                :value="old('name', $supplier->name)"
                placeholder="Sahara Technologies"
                required
                autofocus
            />
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>

        {{-- Phone --}}
        <div>
            <x-input-label for="phone" value="Phone number" />
            <x-text-input
                id="phone"
                name="phone"
                type="text"
                class="mt-1 block w-full"
                :value="old('phone', $supplier->phone)"
                placeholder="+254 722 000 101"
                required
            />
            <p class="mt-1 text-xs text-slate-500">The number used to place orders and chase deliveries.</p>
            <x-input-error :messages="$errors->get('phone')" class="mt-1" />
        </div>

        {{-- Email --}}
        <div>
            <x-input-label for="email" value="Email (optional)" />
            <x-text-input
                id="email"
                name="email"
                type="email"
                class="mt-1 block w-full"
                :value="old('email', $supplier->email)"
                placeholder="sales@supplier.co.ke"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        {{-- Address --}}
        <div>
            <x-input-label for="address" value="Address (optional)" />
            <x-text-input
                id="address"
                name="address"
                type="text"
                class="mt-1 block w-full"
                :value="old('address', $supplier->address)"
                placeholder="Luthuli Avenue, Nairobi"
            />
            <x-input-error :messages="$errors->get('address')" class="mt-1" />
        </div>
    </div>

    {{-- Notes --}}
    <div>
        <x-input-label for="notes" value="Notes (optional)" />
        <x-textarea-input
            id="notes"
            name="notes"
            rows="3"
            class="mt-1 block w-full"
            placeholder="Delivery terms, credit period, who to talk to"
        >{{ old('notes', $supplier->notes) }}</x-textarea-input>
        <x-input-error :messages="$errors->get('notes')" class="mt-1" />
    </div>

    <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-6">
        <x-link-button variant="secondary" :href="$supplier->exists ? route('suppliers.show', $supplier) : route('suppliers.index')">
            Cancel
        </x-link-button>

        <x-primary-button type="submit">
            {{ $supplier->exists ? 'Save changes' : 'Add supplier' }}
        </x-primary-button>
    </div>
</form>
