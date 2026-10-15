<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRequest;
use App\Models\Product;
use App\Services\Cart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly Cart $cart) {}

    /**
     * Show the cart contents.
     */
    public function index(): View
    {
        return view('cart.index', [
            'items' => $this->cart->items(),
            'subtotal' => $this->cart->subtotal(),
        ]);
    }

    /**
     * Add a product to the cart and return the visitor where they came from.
     */
    public function store(StoreRequest $request): RedirectResponse
    {
        $product = Product::findOrFail($request->integer('product_id'));

        $result = $this->cart->add($product, $request->integer('qty'));

        return back()->with('toast', [
            'type' => $result['ok'] ? 'success' : 'error',
            'message' => $result['message'],
        ]);
    }

    /**
     * Set an exact quantity for a cart line.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $result = $this->cart->update($product, $request->integer('qty'));

        return redirect()->route('cart.index')->with('toast', [
            'type' => $result['ok'] ? 'success' : 'error',
            'message' => $result['message'],
        ]);
    }

    /**
     * Remove a single line from the cart.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $this->cart->remove($product->id);

        return redirect()->route('cart.index')
            ->with('toast', ['type' => 'success', 'message' => 'Item removed from your cart.']);
    }
}
