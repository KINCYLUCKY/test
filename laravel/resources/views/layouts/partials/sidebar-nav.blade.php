@php
    // Every entry in the Balsheet sidebar. Items flagged "adminOnly" are
    // hidden from staff here and blocked again by the "admin" middleware on
    // the matching route.
    $navigation = [
        ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'home', 'active' => 'dashboard'],
        ['label' => 'Products', 'route' => 'products.index', 'icon' => 'cube', 'active' => 'products.*'],
        ['label' => 'Stock', 'route' => 'stock.index', 'icon' => 'archive-box', 'active' => 'stock.*'],
        ['label' => 'Sales', 'route' => 'sales.index', 'icon' => 'shopping-cart', 'active' => 'sales.*'],
        ['label' => 'Customers', 'route' => 'customers.index', 'icon' => 'users', 'active' => 'customers.*'],
        ['label' => 'Debts', 'route' => 'debts.index', 'icon' => 'banknotes', 'active' => 'debts.*'],
        ['label' => 'Suppliers', 'route' => 'suppliers.index', 'icon' => 'truck', 'active' => 'suppliers.*', 'adminOnly' => true],
        ['label' => 'Reports', 'route' => 'reports.index', 'icon' => 'chart-bar', 'active' => 'reports.*'],
        ['label' => 'Help', 'route' => 'help.index', 'icon' => 'chat-bubble-left', 'active' => 'help.*'],
        ['label' => 'Settings', 'route' => 'settings.index', 'icon' => 'cog', 'active' => 'settings.*', 'adminOnly' => true],
    ];
@endphp

<div class="flex grow flex-col gap-1 overflow-y-auto p-3">
    {{-- Brand --}}
    <a href="{{ route('dashboard') }}" class="mb-2 flex items-center gap-3 rounded-lg px-2 py-2">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-base font-bold text-white">B</span>

        <span class="min-w-0">
            <span class="block truncate text-sm font-bold text-slate-900">{{ config('app.name', 'Balsheet') }}</span>
            <span class="block truncate text-xs text-slate-500">Inventory &amp; Sales</span>
        </span>
    </a>

    <nav class="flex flex-1 flex-col gap-1" aria-label="Main navigation">
        @foreach ($navigation as $item)
            @continue(($item['adminOnly'] ?? false) && ! auth()->user()->isAdmin())

            <x-nav-item
                :route="$item['route']"
                :icon="$item['icon']"
                :active="request()->routeIs($item['active'])"
            >
                {{ $item['label'] }}
            </x-nav-item>
        @endforeach
    </nav>

    <div class="mt-2 rounded-lg bg-emerald-50 p-3">
        <p class="text-xs font-semibold text-emerald-900">Balsheet</p>
        <p class="mt-0.5 text-xs text-emerald-700">Prices in Kenyan Shillings (KSh).</p>
    </div>
</div>
