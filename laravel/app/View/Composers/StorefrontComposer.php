<?php

namespace App\View\Composers;

use App\Models\Category;
use App\Services\Cart;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Shares the data the shared storefront partials need: the cart badge,
 * the footer category links and the signed in admin.
 */
class StorefrontComposer
{
    public function __construct(private readonly Cart $cart) {}

    /**
     * Bind data to the view.
     */
    public function compose(View $view): void
    {
        $view->with([
            'cartCount' => $this->cart->count(),
            'navCategories' => Category::query()->orderBy('name')->limit(5)->get(),
            'currentAdmin' => Auth::guard('admin')->user(),
        ]);
    }
}
