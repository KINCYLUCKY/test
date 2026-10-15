<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Models\Product;
use App\Services\Cart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CheckoutController extends Controller
{
    /**
     * Session key holding the id of the order just placed.
     */
    private const LAST_ORDER_KEY = 'last_order_id';

    public function __construct(private readonly Cart $cart) {}

    /**
     * Show the checkout form and the order summary.
     */
    public function create(): View|RedirectResponse
    {
        if ($this->cart->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('toast', [
                    'type' => 'warning',
                    'message' => 'Your shopping cart is empty. Please add a product first.',
                ]);
        }

        return view('checkout.create', [
            'items' => $this->cart->items(),
            'subtotal' => $this->cart->subtotal(),
        ]);
    }

    /**
     * Validate the delivery details and store the order.
     */
    public function store(CheckoutRequest $request): RedirectResponse
    {
        $items = $this->cart->items();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('toast', [
                    'type' => 'error',
                    'message' => 'Your shopping cart is empty. Please add a product first.',
                ]);
        }

        try {
            $order = DB::transaction(function () use ($request, $items): Order {
                $order = Order::create([
                    'order_number' => 'TMP-'.Str::random(16),
                    'customer_name' => $request->string('name')->toString(),
                    'customer_email' => $request->string('email')->toString(),
                    'customer_phone' => $request->string('phone')->toString(),
                    'delivery_address' => $request->string('address')->toString(),
                    'city' => $request->string('city')->toString(),
                    'notes' => $request->input('notes'),
                    'total_amount' => $this->cart->subtotal(),
                    'status' => Order::STATUS_PENDING,
                ]);

                foreach ($items as $item) {
                    /** @var Product $product */
                    $product = $item['product'];
                    $price = (float) $product->price;

                    $order->items()->create([
                        'product_id' => $product->id,
                        'quantity' => $item['quantity'],
                        'price' => $price,
                        'subtotal' => $item['subtotal'],
                    ]);

                    $affected = Product::query()
                        ->whereKey($product->id)
                        ->where('stock', '>=', $item['quantity'])
                        ->decrement('stock', $item['quantity']);

                    if ($affected === 0) {
                        throw new RuntimeException("Stock changed for \"{$product->name}\".");
                    }
                }

                $order->update(['order_number' => Order::formatOrderNumber($order->id)]);

                return $order;
            });
        } catch (RuntimeException $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors(['cart' => 'We could not complete your order. Please try again.']);
        }

        $this->cart->clear();
        $request->session()->put(self::LAST_ORDER_KEY, $order->id);

        return redirect()->route('checkout.success', $order)
            ->with('toast', ['type' => 'success', 'message' => 'Your order has been placed successfully!']);
    }

    /**
     * Show the confirmation page for the order just placed.
     */
    public function success(Request $request, Order $order): View|RedirectResponse
    {
        if ($request->session()->pull(self::LAST_ORDER_KEY) !== $order->id) {
            return redirect()->route('home');
        }

        $order->load('items.product');

        return view('checkout.success', [
            'order' => $order,
        ]);
    }
}
