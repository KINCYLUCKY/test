<?php

namespace App\Providers;

use App\Services\Cart;
use App\View\Composers\StorefrontComposer;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Cart::class, fn ($app): Cart => new Cart($app->make(Session::class)));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['partials.navbar', 'partials.footer'], StorefrontComposer::class);
    }
}
