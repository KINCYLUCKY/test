@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')

    {{-- ============ STATS ============ --}}
    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-ico">▣</div>
            <div class="stat-value">{{ $totalProducts }}</div>
            <div class="stat-label">Total Products</div>
        </div>
        <div class="stat-card purple">
            <div class="stat-ico">🗂</div>
            <div class="stat-value">{{ $totalCategories }}</div>
            <div class="stat-label">Total Categories</div>
        </div>
        <div class="stat-card">
            <div class="stat-ico">☰</div>
            <div class="stat-value">{{ $totalOrders }}</div>
            <div class="stat-label">Total Orders</div>
        </div>
        <div class="stat-card amber">
            <div class="stat-ico">◷</div>
            <div class="stat-value">{{ $orderCounts->get(\App\Models\Order::STATUS_PENDING, 0) }}</div>
            <div class="stat-label">Pending Orders</div>
        </div>
        <div class="stat-card green">
            <div class="stat-ico">✓</div>
            <div class="stat-value">{{ $orderCounts->get(\App\Models\Order::STATUS_COMPLETED, 0) }}</div>
            <div class="stat-label">Completed Orders</div>
        </div>
    </div>

    {{-- Extra summary row --}}
    <div class="stat-grid" style="grid-template-columns:repeat(3,1fr);">
        <div class="stat-card green">
            <div class="stat-ico">₭</div>
            <div class="stat-value">{{ format_price($revenue) }}</div>
            <div class="stat-label">Revenue (excluding cancelled)</div>
        </div>
        <div class="stat-card">
            <div class="stat-ico">✉</div>
            <div class="stat-value">{{ $unreadMessages }}</div>
            <div class="stat-label">Customer Messages</div>
        </div>
        <div class="stat-card amber">
            <div class="stat-ico">⚠</div>
            <div class="stat-value">{{ $lowStockProducts->count() }}</div>
            <div class="stat-label">Low / Out of Stock Items</div>
        </div>
    </div>

    {{-- ============ RECENT ORDERS + LOW STOCK ============ --}}
    <div class="admin-grid">

        <div class="table-wrap">
            <div class="panel-head">
                <h2>Recent Orders</h2>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-outline btn-sm">View all</a>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentOrders as $order)
                        <tr>
                            <td class="num">{{ $order->order_number }}</td>
                            <td>
                                <strong>{{ $order->customer_name }}</strong><br>
                                <small class="muted">{{ $order->customer_email }}</small>
                            </td>
                            <td class="num">{{ format_price($order->total_amount) }}</td>
                            <td><span class="pill pill-{{ strtolower($order->status) }} {{ order_status_class($order->status) }}">{{ $order->status }}</span></td>
                            <td>{{ $order->created_at->format('d M Y') }}</td>
                            <td class="row-actions">
                                <a class="btn btn-outline btn-sm" href="{{ route('admin.orders.show', $order) }}">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">No orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            <div class="table-wrap">
                <div class="panel-head">
                    <h2>Low Stock</h2>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-outline btn-sm">View all</a>
                </div>
                <table class="data-table" style="min-width:0;">
                    <tbody>
                        @forelse ($lowStockProducts as $product)
                            <tr>
                                <td>
                                    <div class="cell-product">
                                        <img class="thumb-sm" src="{{ $product->imageUrl() }}" alt="">
                                        <span>
                                            <strong>{{ $product->name }}</strong>
                                            <small>{{ $product->category?->name ?? 'No category' }}</small>
                                        </span>
                                    </div>
                                </td>
                                <td class="num">
                                    @if ($product->isOutOfStock())
                                        <span class="pill pill-out">Out</span>
                                    @else
                                        <span class="pill pill-low">{{ $product->stock }} left</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td class="muted">All products are well stocked. 🎉</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

@endsection
