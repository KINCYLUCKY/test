@extends('layouts.admin')

@section('title', 'Orders')

@section('content')

    <div class="admin-page-head">
        <div>
            <h1>Customer Orders</h1>
            <p>
                {{ $orders->total() }} order{{ $orders->total() === 1 ? '' : 's' }}
                @if ($activeStatus !== '')
                    with status &ldquo;{{ $activeStatus }}&rdquo;
                @endif
                .
            </p>
        </div>
    </div>

    {{-- Status filter --}}
    <div class="filter-row">
        <a class="chip{{ $activeStatus === '' ? ' active' : '' }}" href="{{ route('admin.orders.index') }}">All</a>
        @foreach ($statuses as $status)
            <a class="chip{{ $activeStatus === $status ? ' active' : '' }}"
               href="{{ route('admin.orders.index', ['status' => $status]) }}">{{ $status }}</a>
        @endforeach
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order Number</th>
                    <th>Customer</th>
                    <th>Delivery</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td class="num">{{ $order->order_number }}</td>
                        <td>
                            <strong>{{ $order->customer_name }}</strong><br>
                            <small class="muted">{{ $order->customer_email }}</small>
                        </td>
                        <td>{{ $order->city }}</td>
                        <td class="num">{{ $order->items_count }}</td>
                        <td class="num">{{ format_price($order->total_amount) }}</td>
                        <td><span class="pill pill-{{ strtolower($order->status) }} {{ order_status_class($order->status) }}">{{ $order->status }}</span></td>
                        <td>{{ $order->created_at->format('d M Y, H:i') }}</td>
                        <td>
                            <div class="row-actions">
                                <a class="btn btn-outline btn-sm" href="{{ route('admin.orders.show', $order) }}">View Details</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty-state" style="border:0;padding:40px 10px;">
                                <div class="icon">🧾</div>
                                <h3>No orders found</h3>
                                <p>Orders placed through the website will appear here.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:18px;">
        {!! $orders->links() !!}
    </div>

@endsection
