<x-app-layout>
    <x-page-header
        title="Dashboard"
        description="A snapshot of today's trading. Figures are placeholders until the sales module is wired up."
    />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Today's Sales" :value="format_ksh(0)" icon="shopping-cart" tone="emerald" />
        <x-stat-card label="Profit Today" :value="format_ksh(0)" icon="chart-bar" tone="sky" />
        <x-stat-card label="Transactions" :value="0" icon="banknotes" tone="amber" />
        <x-stat-card label="Low Stock Items" :value="0" icon="exclamation-triangle" tone="rose" />
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-card
            title="Low stock alerts"
            description="Products at or below their reorder level."
            class="lg:col-span-2"
        >
            <x-placeholder
                icon="exclamation-triangle"
                title="No stock records yet"
                description="Once products and stock movements exist, anything running low will be listed here."
            />
        </x-card>

        <x-card title="Your account">
            <dl class="space-y-4 text-sm">
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-500">Signed in as</dt>
                    <dd class="font-medium text-slate-900">{{ auth()->user()->name }}</dd>
                </div>

                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-500">Role</dt>
                    <dd><x-role-badge :role="auth()->user()->role" /></dd>
                </div>

                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-500">Email</dt>
                    <dd class="truncate font-medium text-slate-900">{{ auth()->user()->email }}</dd>
                </div>
            </dl>

            @unless (auth()->user()->isAdmin())
                <p class="mt-4 rounded-lg bg-amber-50 p-3 text-xs text-amber-800">
                    Staff accounts can record sales and stock, but cannot change prices, delete records, or open Settings.
                </p>
            @endunless
        </x-card>
    </div>
</x-app-layout>
