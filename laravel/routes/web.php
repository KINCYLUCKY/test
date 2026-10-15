<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductSearchController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockMovementController;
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

    /*
    |--------------------------------------------------------------------------
    | Stock
    |--------------------------------------------------------------------------
    |
    | The stock ledger. These are not a resource: a movement is never edited or
    | deleted, so the ledger stays an honest history. The static "create" route
    | is declared before the product page so the two can never be confused.
    |
    */

    Route::get('/stock/create', [StockMovementController::class, 'create'])->name('stock.create');
    Route::post('/stock', [StockMovementController::class, 'store'])->name('stock.store');
    Route::get('/stock/product/{product}', [StockMovementController::class, 'forProduct'])->name('stock.product');
    Route::get('/stock', [StockMovementController::class, 'index'])->name('stock.index');

    /*
    |--------------------------------------------------------------------------
    | Internal JSON
    |--------------------------------------------------------------------------
    |
    | Small helpers the browser calls while a form is open. They live in the
    | web routes on purpose so the shopkeeper's session already protects them;
    | there is no separate API token to manage for an internal screen.
    |
    */

    Route::get('/api/products/search', ProductSearchController::class)->name('api.products.search');

    /*
    |--------------------------------------------------------------------------
    | Sales
    |--------------------------------------------------------------------------
    |
    | The till and the sales history. A sale is never edited, so this is not a
    | resource: it is rung up, read back and - by an administrator - cancelled.
    | The static "create" route is declared before the sale page so the two can
    | never be confused.
    |
    */

    Route::get('/sales/create', [SaleController::class, 'create'])->name('sales.create');
    Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
    Route::get('/sales/{sale}/receipt', [SaleController::class, 'receipt'])->name('sales.receipt');
    Route::post('/sales/{sale}/cancel', [SaleController::class, 'cancel'])->name('sales.cancel');
    Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');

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
