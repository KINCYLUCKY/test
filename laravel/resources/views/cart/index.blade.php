@extends('layouts.app')

@section('title', 'Shopping Cart')

@section('content')
    @php
        $itemCount = $items->sum('quantity');
    @endphp

    <section class="page-head">
        <div class="container">
            <div class="breadcrumb">
                <a href="{{ route('home') }}">Home</a> <span>/</span> <span>Shopping Cart</span>
            </div>
            <h1>Shopping Cart</h1>
            <p>Review your items, adjust the quantities and continue to checkout.</p>
        </div>
    </section>

    <section class="section">
        <div class="container">

            @if ($items->isEmpty())
                <!-- ============ EMPTY CART ============ -->
                <div class="empty-state">
                    <div class="icon">🛒</div>
                    <h3>Your shopping cart is empty</h3>
                    <p>Add some products and they will appear here.</p>
                    <a href="{{ route('products.index') }}" class="btn btn-primary" style="margin-top:14px;">Browse Products</a>
                </div>

            @else
                <div class="cart-layout">

                    <!-- ============ CART TABLE ============ -->
                    <div class="panel" style="padding:22px 14px;">
                        <table class="cart-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Unit Price</th>
                                    <th>Quantity</th>
                                    <th>Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $item)
                                    @php($p = $item['product'])
                                    <tr>
                                        {{-- Product --}}
                                        <td data-label="Product">
                                            <div class="cart-product">
                                                <a href="{{ route('products.show', $p) }}">
                                                    <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}">
                                                </a>
                                                <span>
                                                    <a class="name" href="{{ route('products.show', $p) }}">{{ $p->name }}</a>
                                                    <span class="cat">{{ $p->category?->name ?? 'Category' }}</span>
                                                </span>
                                            </div>
                                        </td>

                                        {{-- Unit price --}}
                                        <td data-label="Unit Price">{{ format_price($p->price) }}</td>

                                        {{-- Quantity --}}
                                        <td data-label="Quantity">
                                            <form action="{{ route('cart.update', $p) }}" method="post"
                                                  data-autosubmit data-live-update data-price="{{ (float) $p->price }}">
                                                @csrf
                                                @method('PATCH')
                                                <div class="cart-qty qty-control">
                                                    <button type="button" data-qty-step="-1" aria-label="Decrease">−</button>
                                                    <input type="number" name="qty" value="{{ $item['quantity'] }}"
                                                           min="1" max="{{ max(1, (int) $p->stock) }}" aria-label="Quantity">
                                                    <button type="button" data-qty-step="1" aria-label="Increase">+</button>
                                                </div>
                                                <button type="submit" class="btn btn-outline btn-sm" style="margin-left:8px;">Update</button>
                                            </form>
                                        </td>

                                        {{-- Subtotal --}}
                                        <td data-label="Subtotal">
                                            <strong data-line-total data-value="{{ (float) $item['subtotal'] }}">
                                                {{ format_price($item['subtotal']) }}
                                            </strong>
                                        </td>

                                        {{-- Remove --}}
                                        <td data-label="">
                                            <form action="{{ route('cart.destroy', $p) }}" method="post">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="icon-btn" title="Remove item"
                                                        data-confirm-click="Remove {{ $p->name }} from your cart?">✕</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:18px;padding:0 12px;">
                            <a href="{{ route('products.index') }}" class="btn btn-ghost">← Continue Shopping</a>
                        </div>
                    </div>

                    <!-- ============ ORDER SUMMARY ============ -->
                    <aside class="panel">
                        <h2>Order Summary</h2>

                        {{-- Friendly stock warning if an item sold out while in the cart --}}
                        @foreach ($items as $item)
                            @if ($item['quantity'] > (int) $item['product']->stock)
                                <div class="alert alert-error">
                                    Only {{ (int) $item['product']->stock }} unit(s) of
                                    {{ $item['product']->name }} are still available.
                                </div>
                            @endif
                        @endforeach

                        <div class="summary-line">
                            <span>Items ({{ $itemCount }})</span>
                            <span>{{ format_price($subtotal) }}</span>
                        </div>
                        <div class="summary-line">
                            <span>Delivery</span>
                            <span>Free</span>
                        </div>
                        <div class="summary-total">
                            <span>Total</span>
                            <span class="amount" id="cartSubtotal">{{ format_price($subtotal) }}</span>
                        </div>

                        <div class="panel-actions">
                            <a href="{{ route('checkout.create') }}" class="btn btn-primary btn-lg btn-block">Proceed to Checkout</a>
                            <a href="{{ route('products.index') }}" class="btn btn-outline btn-block">Continue Shopping</a>
                        </div>

                        <p class="small muted" style="margin-top:16px;">
                            Secure checkout · Pay on delivery available · Prices include VAT
                        </p>
                    </aside>
                </div>
            @endif

        </div>
    </section>
@endsection