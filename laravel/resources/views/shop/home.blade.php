@extends('layouts.app')

@section('title', 'Home')

@section('content')
    @php
        // Small icon per category
        $categoryIcons = [
            'Laptops' => '💻',
            'Smartphones' => '📱',
            'Tablets' => '▭',
            'Accessories' => '⌨',
            'Networking' => '📡',
            'Printers' => '🖨',
            'Storage' => '💾',
            'Monitors' => '🖥',
        ];
    @endphp

    <!-- ============ HERO ============ -->
    <section class="hero">
        <div class="container hero-inner">
            <div class="hero-content">
                <span class="hero-badge">● Trusted technology shop in Kenya</span>
                <h1>Quality Technology. <span>Simple Shopping.</span></h1>
                <p>
                    Laptops, smartphones, tablets, accessories and networking gear —
                    carefully selected, fairly priced and delivered to your doorstep.
                </p>
                <div class="hero-actions">
                    <a href="{{ route('products.index') }}" class="btn btn-primary btn-lg">Shop Products</a>
                    <a href="{{ route('about') }}" class="btn btn-outline btn-lg">Learn More</a>
                </div>
                <div class="hero-stats">
                    <div><strong>{{ $featuredProducts->count() }}+</strong><span>Products available</span></div>
                    <div><strong>{{ $categories->count() }}+</strong><span>Categories</span></div>
                    <div><strong>24/7</strong><span>Online ordering</span></div>
                </div>
            </div>

            <!-- Decorative, purely CSS dashboard illustration -->
            <div class="hero-visual" aria-hidden="true">
                <div class="hero-screen">
                    <div class="dots"><i></i><i></i><i></i></div>
                    <div class="bar accent"></div>
                    <div class="bar"></div>
                    <div class="bar short"></div>
                    <div class="bar"></div>
                    <div class="bar short"></div>
                </div>
                <div class="hero-card hc-1"><strong>KSh 1,500</strong>Wireless Mouse</div>
                <div class="hero-card hc-2"><strong>Free delivery</strong>Orders over KSh 10,000</div>
            </div>
        </div>
    </section>

    <!-- ============ POPULAR PRODUCTS ============ -->
    <section class="section">
        <div class="container">
            <div class="section-head">
                <div>
                    <h2 class="section-title">Popular Products</h2>
                    <p class="section-sub">Hand-picked best sellers our customers love.</p>
                </div>
                <a href="{{ route('products.index') }}" class="btn btn-outline">View All Products</a>
            </div>

            @if ($featuredProducts->isEmpty())
                <div class="empty-state">
                    <div class="icon">📦</div>
                    <h3>No products yet</h3>
                    <p>Products will appear here once they are added in the admin dashboard.</p>
                </div>
            @else
                <div class="product-grid">
                    @foreach ($featuredProducts as $p)
                        @include('partials.product-card', ['product' => $p])
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <!-- ============ CATEGORIES ============ -->
    <section class="section section-alt" id="categories">
        <div class="container">
            <div class="section-head">
                <div>
                    <h2 class="section-title">Shop By Category</h2>
                    <p class="section-sub">Find exactly what you are looking for, faster.</p>
                </div>
            </div>

            @if ($categories->isEmpty())
                <div class="empty-state">
                    <div class="icon">🗂</div>
                    <h3>No categories yet</h3>
                    <p>Add categories from the admin dashboard.</p>
                </div>
            @else
                <div class="category-grid">
                    @foreach ($categories as $category)
                        <a class="category-card" href="{{ route('products.index', ['category' => $category->id]) }}">
                            <div class="category-emoji">{{ $categoryIcons[$category->name] ?? '⬢' }}</div>
                            <h3>{{ $category->name }}</h3>
                            <span>{{ $category->products()->count() }} product{{ $category->products()->count() === 1 ? '' : 's' }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <!-- ============ LATEST ARRIVALS ============ -->
    <section class="section">
        <div class="container">
            <div class="section-head">
                <div>
                    <h2 class="section-title">Latest Arrivals</h2>
                    <p class="section-sub">The newest additions to our catalogue.</p>
                </div>
                <a href="{{ route('products.index', ['sort' => 'latest']) }}" class="btn btn-outline">Browse Everything</a>
            </div>

            @if ($latestProducts->isEmpty())
                <div class="empty-state">
                    <div class="icon">📦</div>
                    <h3>No products yet</h3>
                    <p>New products will appear here as soon as they are stocked.</p>
                </div>
            @else
                <div class="product-grid">
                    @foreach ($latestProducts as $p)
                        @include('partials.product-card', ['product' => $p])
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <!-- ============ WHY CHOOSE US ============ -->
    <section class="section">
        <div class="container">
            <div class="text-center">
                <h2 class="section-title">Why Choose Us?</h2>
                <p class="section-sub" style="margin-inline:auto;">Four simple reasons thousands of customers shop with TechStore.</p>
            </div>

            <div class="feature-grid">
                <div class="feature-card">
                    <div class="feature-icon">✔</div>
                    <h3>Quality Products</h3>
                    <p>Every item is tested and sourced from trusted suppliers, so you only get reliable technology.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">₭</div>
                    <h3>Affordable Prices</h3>
                    <p>Honest, competitive pricing in Kenyan Shillings with regular deals and bundle discounts.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">☏</div>
                    <h3>Reliable Support</h3>
                    <p>Real people ready to help before, during and after your purchase — by phone, email or chat.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🚚</div>
                    <h3>Fast Delivery</h3>
                    <p>Same-day dispatch within Nairobi and 1–3 days countrywide, carefully packed and tracked.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ CTA ============ -->
    <section class="section" style="padding-top:0;">
        <div class="container">
            <div class="cta-banner">
                <div>
                    <h2>Ready to upgrade your technology?</h2>
                    <p>Browse the full catalogue and order in a few clicks.</p>
                </div>
                <a href="{{ route('products.index') }}" class="btn btn-lg">Shop Now</a>
            </div>
        </div>
    </section>
@endsection