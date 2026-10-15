@extends('layouts.app')

@section('title', $product->name)

@section('content')
    @php
        $maxQty = max(1, (int) $product->stock);
    @endphp

    <section class="section">
        <div class="container">

            <div class="breadcrumb">
                <a href="{{ route('home') }}">Home</a> <span>/</span>
                <a href="{{ route('products.index') }}">Products</a> <span>/</span>
                @if ($product->category)
                    <a href="{{ route('products.index', ['category' => $product->category->id]) }}">{{ $product->category->name }}</a>
                    <span>/</span>
                @endif
                <span>{{ $product->name }}</span>
            </div>

            <!-- ============ MAIN PRODUCT ============ -->
            <div class="product-detail">
                <div class="detail-image">
                    <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}">
                </div>

                <div class="detail-info">
                    <div class="product-category">{{ $product->category?->name ?? 'Uncategorised' }}</div>
                    <h1>{{ $product->name }}</h1>

                    <div class="detail-price">{{ format_price($product->price) }}</div>

                    <div class="detail-meta">
                        <div class="meta-box">
                            <span>Category</span>
                            <strong>{{ $product->category?->name ?? '—' }}</strong>
                        </div>
                        <div class="meta-box">
                            <span>Availability</span>
                            <strong>{{ $product->isOutOfStock() ? 'Out of stock' : $product->stock.' in stock' }}</strong>
                        </div>
                        <div class="meta-box">
                            <span>Product code</span>
                            <strong>TS-{{ str_pad((string) $product->id, 4, '0', STR_PAD_LEFT) }}</strong>
                        </div>
                        <div class="meta-box">
                            <span>Delivery</span>
                            <strong>1 – 3 days countrywide</strong>
                        </div>
                    </div>

                    <p class="detail-desc">{{ $product->description ?? '' }}</p>

                    {{-- Quantity + add to cart --}}
                    <form action="{{ route('cart.store') }}" method="post">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                        <div class="qty-row">
                            <label class="small" for="detailQty" style="font-weight:600;">Quantity</label>
                            <div class="qty-control">
                                <button type="button" data-qty-step="-1" aria-label="Decrease quantity">−</button>
                                <input type="number" id="detailQty" name="qty" value="1"
                                       min="1" max="{{ $maxQty }}" aria-label="Quantity">
                                <button type="button" data-qty-step="1" aria-label="Increase quantity">+</button>
                            </div>

                            @if ($product->isOutOfStock())
                                <span class="stock-pill out">Out of stock</span>
                            @elseif ($product->isLowStock())
                                <span class="stock-pill low">Only {{ $product->stock }} left</span>
                            @else
                                <span class="stock-pill">● In stock</span>
                            @endif
                        </div>

                        <div class="detail-actions">
                            <button type="submit" class="btn btn-primary btn-lg" @disabled($product->isOutOfStock())>
                                {{ $product->isOutOfStock() ? 'Out of Stock' : 'Add to Cart' }}
                            </button>
                            <a href="{{ route('cart.index') }}" class="btn btn-outline btn-lg">View Cart</a>
                            <a href="{{ route('products.index') }}" class="btn btn-ghost btn-lg">Continue Shopping</a>
                        </div>
                    </form>

                    <ul class="trust-list">
                        <li>100% genuine products with warranty support</li>
                        <li>Pay on delivery available within Nairobi</li>
                        <li>Free technical support after your purchase</li>
                    </ul>
                </div>
            </div>

            <!-- ============ RELATED PRODUCTS ============ -->
            @if ($relatedProducts->isNotEmpty())
                <div class="section-head" style="margin-top:64px;">
                    <div>
                        <h2 class="section-title">Related Products</h2>
                        <p class="section-sub">More items from {{ $product->category?->name ?? 'this category' }}.</p>
                    </div>
                </div>

                <div class="product-grid">
                    @foreach ($relatedProducts as $related)
                        @include('partials.product-card', ['product' => $related])
                    @endforeach
                </div>
            @endif

        </div>
    </section>
@endsection