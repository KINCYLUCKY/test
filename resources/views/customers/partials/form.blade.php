@php
    /** @var \App\Models\Customer $customer */
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        {{-- Name --}}
        <div>
            <x-input-label for="name" value="Full name" />
            <x-text-input
                id="name"
                name="name"
                type="text"
                class="mt-1 block w-full"
                :value="old('name', $customer->name)"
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
                :value="old('phone', $customer->phone)"
                placeholder="0712 345 678"
                required
            />
            <p class="mt-1 text-xs text-slate-500">The number the shop uses to identify and reach the customer.</p>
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
                :value="old('email', $customer->email)"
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
                :value="old('address', $customer->address)"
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
            placeholder="Anything worth remembering about this customer"
        >{{ old('notes', $customer->notes) }}</x-textarea-input>
        <x-input-error :messages="$errors->get('notes')" class="mt-1" />
    </div>

    <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-6">
        <x-link-button variant="secondary" :href="$customer->exists ? route('customers.show', $customer) : route('customers.index')">
            Cancel
        </x-link-button>

        <x-primary-button type="submit">
            {{ $customer->exists ? 'Save changes' : 'Add customer' }}
        </x-primary-button>
    </div>
</form>
