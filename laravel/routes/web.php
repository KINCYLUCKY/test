<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Root
|--------------------------------------------------------------------------
|
| Sends signed-in users to the dashboard and everyone else to the login
| screen, so there is no separate marketing page to maintain.
|
*/

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
})->name('home');

/*
|--------------------------------------------------------------------------
| Shop
|--------------------------------------------------------------------------
|
| Every section below is scaffolded as a placeholder view for now. When a
| feature is built, swap its Route::view() call for a resource controller.
|
*/

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Products
    |--------------------------------------------------------------------------
    |
    | The catalogue. The extra routes are declared before the resource so that
    | "/products/export" is not mistaken for the product whose id is "export".
    |
    */

    Route::get('/products/export', [ProductController::class, 'export'])->name('products.export');
    Route::post('/products/bulk', [ProductController::class, 'bulk'])->name('products.bulk');

    // withTrashed() lets the route find a product that is sitting in the trash.
    Route::patch('/products/{product}/restore', [ProductController::class, 'restore'])
        ->name('products.restore')
        ->withTrashed();

    Route::patch('/products/{product}/toggle-active', [ProductController::class, 'toggleActive'])
        ->name('products.toggle-active');

    // Printable label artwork, served as SVG images.
    Route::get('/products/{product}/barcode', [ProductController::class, 'barcode'])->name('products.barcode');
    Route::get('/products/{product}/qrcode', [ProductController::class, 'qrcode'])->name('products.qrcode');

    Route::resource('products', ProductController::class);

    Route::view('/stock', 'stock.index')->name('stock.index');
    Route::view('/sales', 'sales.index')->name('sales.index');
    Route::view('/customers', 'customers.index')->name('customers.index');
    Route::view('/debts', 'debts.index')->name('debts.index');
    Route::view('/reports', 'reports.index')->name('reports.index');

    // Administrator-only areas. The "admin" alias is registered in
    // bootstrap/app.php and resolves to EnsureUserIsAdmin.
    Route::middleware('admin')->group(function (): void {
        Route::view('/suppliers', 'suppliers.index')->name('suppliers.index');
        Route::view('/settings', 'settings.index')->name('settings.index');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
