<header class="site-header" id="siteHeader">
    <div class="container nav-inner">

        {{-- Logo / brand --}}
        <a href="{{ route('home') }}" class="brand">
            <span class="brand-mark">T</span>
            <span class="brand-name">Tech<strong>Store</strong></span>
        </a>

        {{-- Desktop navigation --}}
        <nav class="main-nav" id="mainNav">
            <a href="{{ route('home') }}" class="nav-link{{ request()->routeIs('home') ? ' active' : '' }}">Home</a>
            <a href="{{ route('products.index') }}" class="nav-link{{ request()->routeIs('products.*') ? ' active' : '' }}">Products</a>
            <a href="{{ route('home') }}#categories" class="nav-link">Categories</a>
            <a href="{{ route('about') }}" class="nav-link{{ request()->routeIs('about') ? ' active' : '' }}">About Us</a>
            <a href="{{ route('contact.create') }}" class="nav-link{{ request()->routeIs('contact.*') ? ' active' : '' }}">Contact</a>
        </nav>

        {{-- Search + cart --}}
        <div class="nav-actions">
            <form class="nav-search" action="{{ route('products.index') }}" method="get" role="search">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search products..." aria-label="Search products">
                <button type="submit" aria-label="Search">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                </button>
            </form>

            <a href="{{ route('cart.index') }}" class="cart-btn" aria-label="Shopping cart">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/>
                    <path d="M2 3h3l2.6 12.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.6L21 7H6"/>
                </svg>
                <span class="cart-count">{{ $cartCount ?? 0 }}</span>
            </a>

            <button class="nav-toggle" id="navToggle" aria-label="Open menu" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>

    {{-- Small search box that appears inside the mobile menu --}}
    <div class="mobile-search">
        <form action="{{ route('products.index') }}" method="get" role="search">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search products...">
            <button type="submit">Search</button>
        </form>
    </div>
</header>

@include('partials.toasts')