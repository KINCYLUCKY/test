@extends('layouts.app')

@section('title', 'Order Confirmed')

@section('content')
    <section class="section">
        <div class="container">
            <div class="success-wrap">

                <div class="success-icon">✓</div>
                <h1 style="font-size:clamp(1.6rem,4vw,2.2rem);">Thank you, {{ $order->customer_name }}!</h1>
                <p style="color:var(--ink-soft);max-width:520px;margin-inline:auto;">
                    Your order has been received and is being processed.
                    A confirmation summary has been recorded for <strong>{{ $order->customer_email }}</strong>.
                </p>

                <div class="order-number">{{ $order->order_number }}</div>

                <div class="panel" style="text-align:left;">
                    <div class="summary-line">
                        <span>Order number</span>
                        <strong>{{ $order->order_number }}</strong>
                    </div>
                    <div class="summary-line">
                        <span>Placed on</span>
                        <strong>{{ $order->created_at->format('d M Y, H:i') }}</strong>
                    </div>
                    <div class="summary-line">
                        <span>Items ordered</span>
                        <strong>{{ $order->items->sum('quantity') }}</strong>
                    </div>
                    <div class="summary-line">
                        <span>Status</span>
                        <strong style="color:var(--warning);">{{ $order->status }}</strong>
                    </div>
                    <div class="summary-line">
                        <span>Delivery address</span>
                        <strong>{{ $order->delivery_address }}, {{ $order->city }}</strong>
                    </div>
                    <div class="summary-line">
                        <span>Phone</span>
                        <strong>{{ $order->customer_phone }}</strong>
                    </div>
                    <div class="summary-line">
                        <span>Estimated delivery</span>
                        <strong>1 – 3 working days</strong>
                    </div>
                    <div class="summary-total">
                        <span>Total Paid</span>
                        <span class="amount">{{ format_price($order->total_amount) }}</span>
                    </div>
                </div>

                {{-- Items in this order --}}
                <div class="panel" style="text-align:left;margin-top:20px;">
                    <h2>Order Items</h2>

                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Unit Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td data-label="Product">
                                        <div class="cart-product">
                                            <span>
                                                <span class="name">{{ $item->product?->name ?? 'Product' }}</span>
                                            </span>
                                        </div>
                                    </td>
                                    <td data-label="Unit Price">{{ format_price($item->price) }}</td>
                                    <td data-label="Quantity">{{ $item->quantity }}</td>
                                    <td data-label="Subtotal">
                                        <strong>{{ format_price($item->subtotal) }}</strong>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($order->notes)
                    <div class="alert alert-info" style="margin-top:22px;text-align:left;">
                        <strong>Your notes:</strong><br>
                        {{ $order->notes }}
                    </div>
                @endif

                <div class="alert alert-info" style="margin-top:22px;text-align:left;">
                    <strong>What happens next?</strong><br>
                    Our team will call you to confirm the delivery details, then dispatch your order.
                    Keep your order number safe — you may need it when you contact us.
                </div>

                <div class="success-actions">
                    <a href="{{ route('products.index') }}" class="btn btn-primary">Continue Shopping</a>
                    <a href="{{ route('home') }}" class="btn btn-outline">Back to Home</a>
                    <a href="{{ route('contact.create') }}" class="btn btn-ghost">Contact Support</a>
                </div>

            </div>
        </div>
    </section>
@endsection