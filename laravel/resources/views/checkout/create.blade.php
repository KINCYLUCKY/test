@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
    <section class="page-head">
        <div class="container">
            <div class="breadcrumb">
                <a href="{{ route('home') }}">Home</a> <span>/</span>
                <a href="{{ route('cart.index') }}">Cart</a> <span>/</span> <span>Checkout</span>
            </div>
            <h1>Checkout</h1>
            <p>Fill in your details and we will get your order on the way.</p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="checkout-layout">

                <!-- ============ CHECKOUT FORM ============ -->
                <div class="panel">
                    <h2>Delivery Details</h2>

                    @error('cart')
                        <div class="alert alert-error">{{ $message }}</div>
                    @enderror

                    <form action="{{ route('checkout.store') }}" method="post" data-validate novalidate>
                        @csrf

                        <div class="form-grid">
                            <div class="form-group full">
                                <label for="name">Full Name <span class="req">*</span></label>
                                <input class="form-control" type="text" id="name" name="name"
                                       value="{{ old('name', '') }}" placeholder="Jane Wanjiku"
                                       required minlength="3">
                                @error('name')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="email">Email Address <span class="req">*</span></label>
                                <input class="form-control" type="email" id="email" name="email"
                                       value="{{ old('email', '') }}" placeholder="jane@example.com" required>
                                @error('email')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="phone">Phone Number <span class="req">*</span></label>
                                <input class="form-control" type="tel" id="phone" name="phone"
                                       value="{{ old('phone', '') }}" placeholder="+254 712 345 678" required>
                                @error('phone')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="form-group full">
                                <label for="address">Delivery Address <span class="req">*</span></label>
                                <input class="form-control" type="text" id="address" name="address"
                                       value="{{ old('address', '') }}" placeholder="Building, street, estate" required>
                                @error('address')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="city">City / Town <span class="req">*</span></label>
                                <input class="form-control" type="text" id="city" name="city"
                                       value="{{ old('city', '') }}" placeholder="Nairobi" required>
                                @error('city')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="notes">Additional Notes</label>
                                <input class="form-control" type="text" id="notes" name="notes"
                                       value="{{ old('notes', '') }}" placeholder="Landmark, preferred time...">
                                @error('notes')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        <div style="margin-top:24px;display:flex;gap:12px;flex-wrap:wrap;">
                            <button type="submit" class="btn btn-primary btn-lg">Place Order</button>
                            <a href="{{ route('cart.index') }}" class="btn btn-ghost btn-lg">Back to Cart</a>
                        </div>

                        <p class="small muted" style="margin-top:16px;">
                            By placing an order you agree to our terms of service. We never share your details.
                        </p>
                    </form>
                </div>

                <!-- ============ ORDER SUMMARY ============ -->
                <aside class="panel">
                    <h2>Order Summary</h2>

                    <div class="order-items-mini">
                        @foreach ($items as $item)
                            @php($p = $item['product'])
                            <div class="order-mini-item">
                                <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}">
                                <div class="info">
                                    <strong>{{ $p->name }}</strong>
                                    <span>{{ $item['quantity'] }} × {{ format_price($p->price) }}</span>
                                </div>
                                <div class="price">{{ format_price($item['subtotal']) }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="summary-line">
                        <span>Subtotal</span>
                        <span>{{ format_price($subtotal) }}</span>
                    </div>
                    <div class="summary-line">
                        <span>Delivery</span>
                        <span>Free</span>
                    </div>
                    <div class="summary-total">
                        <span>Total</span>
                        <span class="amount">{{ format_price($subtotal) }}</span>
                    </div>

                    <p class="small muted" style="margin-top:16px;">
                        You will receive an order number (<strong>ORD-{{ now()->year }}-0001</strong>) after submitting.
                    </p>
                </aside>

            </div>
        </div>
    </section>
@endsection