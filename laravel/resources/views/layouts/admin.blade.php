<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') | TechStore Admin</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="admin-body">

<div class="admin-shell" id="adminShell">

    {{-- ============ SIDEBAR ============ --}}
    <aside class="admin-sidebar" id="adminSidebar">
        <a href="{{ route('home') }}" class="admin-brand">
            <span class="brand-mark">T</span>
            <span class="brand-name">Tech<strong>Store</strong></span>
        </a>

        <nav class="admin-nav">
            <a href="{{ route('admin.dashboard') }}"
               class="admin-nav-link{{ request()->routeIs('admin.dashboard') ? ' active' : '' }}">
                <span class="ico">▦</span>
                Dashboard
            </a>
            <a href="{{ route('admin.products.index') }}"
               class="admin-nav-link{{ request()->routeIs('admin.products.*') ? ' active' : '' }}">
                <span class="ico">▣</span>
                Products
            </a>
            <a href="{{ route('admin.categories.index') }}"
               class="admin-nav-link{{ request()->routeIs('admin.categories.*') ? ' active' : '' }}">
                <span class="ico">🗂</span>
                Categories
            </a>
            <a href="{{ route('admin.orders.index') }}"
               class="admin-nav-link{{ request()->routeIs('admin.orders.*') ? ' active' : '' }}">
                <span class="ico">☰</span>
                Orders
            </a>
            <a href="{{ route('admin.messages.index') }}"
               class="admin-nav-link{{ request()->routeIs('admin.messages.*') ? ' active' : '' }}">
                <span class="ico">✉</span>
                Messages
            </a>

            <div class="admin-nav-sep"></div>

            <a href="{{ route('home') }}" class="admin-nav-link" target="_blank">
                <span class="ico">↗</span> View Website
            </a>
            <form action="{{ route('admin.logout') }}" method="post">
                @csrf
                <button type="submit" class="admin-nav-link danger" style="width:100%;border:0;background:transparent;cursor:pointer;text-align:left;"
                        data-confirm="Sign out of the admin dashboard?">
                    <span class="ico">⏻</span> Logout
                </button>
            </form>
        </nav>

        <div class="admin-sidebar-foot">
            Signed in as<br><strong>{{ Auth::guard('admin')->user()?->username }}</strong>
        </div>
    </aside>

    {{-- ============ MAIN AREA ============ --}}
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="admin-burger" id="adminBurger" type="button" aria-label="Toggle sidebar">☰</button>
            <div class="admin-topbar-title">@yield('title', 'Admin')</div>
            <div class="admin-topbar-right">
                <a href="{{ route('home') }}" class="btn btn-outline btn-sm" target="_blank">View Store</a>
                <span class="admin-avatar">{{ strtoupper(substr(Auth::guard('admin')->user()?->username ?? 'A', 0, 1)) }}</span>
            </div>
        </header>

        <div class="admin-content">
            {{-- ============ FLASH TOASTS ============ --}}
            @if (session('toast'))
                <div class="toast-stack" id="toastStack">
                    <div class="toast toast-{{ session('toast')['type'] ?? 'success' }}">
                        <span>{{ session('toast')['message'] ?? '' }}</span>
                        <button type="button" class="toast-close" aria-label="Dismiss">&times;</button>
                    </div>
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</div>

<script src="{{ asset('js/script.js') }}"></script>
<script>
    // Sidebar toggle (mobile)
    (function () {
        var burger = document.getElementById('adminBurger');
        var shell = document.getElementById('adminShell');
        if (burger && shell) {
            burger.addEventListener('click', function () {
                shell.classList.toggle('sidebar-open');
            });
        }
    })();
</script>
</body>
</html>
