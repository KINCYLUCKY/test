<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderStatusRequest;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * List orders with a status filter.
     */
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');

        $orders = Order::query()
            ->withCount('items')
            ->when(in_array($status, Order::statuses(), true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'statuses' => Order::statuses(),
            'activeStatus' => $status,
        ]);
    }

    /**
     * Show a single order with its items.
     */
    public function show(Order $order): View
    {
        $order->load('items.product');

        return view('admin.orders.show', [
            'order' => $order,
            'statuses' => Order::statuses(),
        ]);
    }

    /**
     * Move an order to a different status.
     */
    public function updateStatus(OrderStatusRequest $request, Order $order): RedirectResponse
    {
        $order->update(['status' => $request->string('status')->toString()]);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Order {$order->order_number} marked as {$order->status}.",
        ]);
    }
}
