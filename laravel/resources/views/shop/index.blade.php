@extends('layouts.app')

@section('title', 'Our Products')

@section('content')
    @php
        $sortOptions = [
            'latest' => 'Latest',
            'price_low' => 'Price: Low to High',
            'price_high' => 'Price: High to Low',
            'name' => 'Name (A-Z)',
        ];
        $sortLink = function (string $sort) {
            return route('products.index', array_merge(request()->query(), ['sort' => $sort]));
        };
    @endphp

    <!-- ============ PAGE HEADER ============ -->
    <section class="page-head">
        <div class="container">
            <div class="breadcrumb">
                <a href="{{ route('home') }}">Home</a> <span>/</span>
                <span>Products</span>
                @if ($activeCategory)
                    <span>/</span> <span>{{ $activeCategory->name }}</span>
                @endif
            </div>
            <h1>Our Products</h1>
            <p>
                Browse the full TechStore catalogue.
                @if ($activeCategory)
                    Currently showing <strong>{{ $activeCategory->name }}</strong>.
                @else
                    Search, filter by category and order in a few clicks.
                @endif
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container">

            <!-- ============ SEARCH + FILTERS ============ -->
            <div class="filter-bar">
                <form class="search-box" action="{{ route('products.index') }}" method="get">
                    @if ($activeCategory)
                        <input type="hidden" name="category" value="{{ $activeCategory->id }}">
                    @endif
                    <input type="search" name="search" value="{{ $search }}"
                           placeholder="Search by name, category or description...">
                    <button type="submit" class="btn btn-primary">Search</button>
                </form>

                <div class="filter-chips">
                    <a class="chip{{ ! $activeCategory && $search === '' ? ' active' : '' }}"
                       href="{{ route('products.index') }}">All</a>

                    @foreach ($categories as $category)
                        <a class="chip{{ $activeCategory?->id === $category->id ? ' active' : '' }}"
                           href="{{ route('products.index', ['category' => $category->id]) }}">
                            {{ $category->name }}
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Sort options, keeping the current search / category filters --}}
            <div class="filter-bar" style="margin-bottom:18px;">
                <div class="filter-chips">
                    @foreach ($sortOptions as $value => $label)
                        <a class="chip{{ $sort === $value ? ' active' : '' }}" href="{{ $sortLink($value) }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <p class="results-meta">
                {{ $products->total() }} product{{ $products->total() === 1 ? '' : 's' }}
                @if ($search !== '') found for &ldquo;{{ $search }}&rdquo;@endif
                @if ($activeCategory) in {{ $activeCategory->name }}@endif
            </p>

            <!-- ============ PRODUCT GRID ============ -->
            @if ($products->isEmpty())
                <div class="empty-state">
                    <div class="icon">🔍</div>
                    <h3>No products found</h3>
                    <p>Try a different search term or browse all categories.</p>
                    <a href="{{ route('products.index') }}" class="btn btn-primary" style="margin-top:14px;">Show All Products</a>
                </div>
            @else
                <div class="product-grid">
                    @foreach ($products as $product)
                        @include('partials.product-card', ['product' => $product])
                    @endforeach
                </div>

                <!-- ============ PAGINATION ============ -->
                @if ($products->hasPages())
                    <style>
                        /* Make Laravel's default paginator match the storefront buttons. */
                        .pagination { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; margin-top: 40px; }
                        .pagination nav { display: flex; gap: 8px; flex-wrap: wrap; }
                        .pagination a, .pagination span {
                            display: inline-flex; align-items: center; justify-content: center;
                            min-width: 38px; height: 38px; padding: 0 14px;
                            border: 1px solid var(--border, #e2e8f0); border-radius: 10px;
                            background: #fff; color: var(--ink-soft, #475569);
                            font-size: .88rem; font-weight: 500; text-decoration: none; transition: .15s;
                        }
                        .pagination a:hover { border-color: var(--accent, #2563eb); color: var(--accent, #2563eb); }
                        .pagination span[aria-current="page"],
                        .pagination .active span {
                            background: var(--accent, #2563eb); border-color: var(--accent, #2563eb);
                            color: #fff; font-weight: 600; box-shadow: 0 6px 14px rgba(37, 99, 235, .25);
                        }
                        .pagination span[aria-disabled="true"] { opacity: .45; }
                        .pagination svg { width: 16px; height: 16px; }
                    </style>
                    <div class="pagination">
                        {!! $products->links() !!}
                    </div>
                @endif
            @endif

        </div>
    </section>
@endsection