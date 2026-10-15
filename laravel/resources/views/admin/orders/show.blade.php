@extends('layouts.admin')

@section('title', 'Order '.$order->order_number)

@section('content')

    <div class="admin-page-head">
        <div>
            <h1>{{ $order->order_number }}</h1>
            <p>Placed on {{ $order->created_at->format('d F Y, H:i') }}</p>
        </div>
        <a href="{{ route('admin.orders.index') }}" class="btn btn-outline">&larr; Back to Orders</a>
    </div>

    <div class="admin-grid">

        {{-- ============ ORDER ITEMS ============ --}}
        <div class="table-wrap">
            <div class="panel-head"><h2>Ordered Products</h2></div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Unit Price</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($order->items as $item)
                        <tr>
                            <td>
                                <div class="cell-product">
                                    <img class="thumb-sm" src="{{ $item->product?->imageUrl() ?? asset('images/products/placeholder.svg') }}" alt="">
                                    <span>
                                        <strong>{{ $item->product?->name ?? 'Product removed' }}</strong>
                                        @if ($item->product_id === null)
                                            <small class="muted">This product was deleted from the catalogue</small>
                                        @else
                                            <small>ID: {{ $item->product_id }}</small>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td class="num">{{ format_price($item->price) }}</td>
                            <td class="num">{{ $item->quantity }}</td>
                            <td class="num">{{ format_price($item->subtotal) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">No items recorded for this order.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" style="text-align:right;font-weight:700;">Total</td>
                        <td class="num" style="color:var(--accent);">{{ format_price($order->total_amount) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- ============ CUSTOMER + STATUS ============ --}}
        <div>
            <div class="form-panel">
                <h2>Customer Details</h2>
                <div class="summary-line"><span>Name</span><strong>{{ $order->customer_name }}</strong></div>
                <div class="summary-line"><span>Email</span><strong>{{ $order->customer_email }}</strong></div>
                <div class="summary-line"><span>Phone</span><strong>{{ $order->customer_phone }}</strong></div>
                <div class="summary-line"><span>City</span><strong>{{ $order->city }}</strong></div>
                <div class="summary-line"><span>Address</span><strong style="text-align:right;">{{ $order->delivery_address }}</strong></div>
                <div class="summary-line"><span>Notes</span><strong style="text-align:right;">{{ $order->notes ?: '—' }}</strong></div>
            </div>

            <div class="form-panel">
                <h2>Order Status</h2>

                <p>
                    Current status:
                    <span class="pill pill-{{ strtolower($order->status) }} {{ order_status_class($order->status) }}">{{ $order->status }}</span>
                </p>

                <form action="{{ route('admin.orders.status', $order) }}" method="post">
                    @csrf
                    @method('PATCH')

                    <div class="form-group" style="margin-bottom:16px;">
                        <label for="status">Update status</label>
                        <select class="form-control" id="status" name="status">
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected($order->status === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Save Status</button>
                </form>
            </div>
        </div>

    </div>

@endsection
