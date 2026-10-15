<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * Show the admin dashboard summary.
     */
    public function index(): View
    {
        return view('admin.dashboard', [
            'totalProducts' => Product::query()->count(),
            'totalCategories' => Category::query()->count(),
            'lowStockProducts' => Product::query()
                ->whereBetween('stock', [1, 3])
                ->orderBy('stock')
                ->limit(5)
                ->get(),
            'orderCounts' => Order::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'totalOrders' => Order::query()->count(),
            'revenue' => (float) Order::query()
                ->whereNotIn('status', [Order::STATUS_CANCELLED])
                ->sum('total_amount'),
            'recentOrders' => Order::query()->latest()->take(5)->get(),
            'unreadMessages' => ContactMessage::query()->count(),
        ]);
    }
}
