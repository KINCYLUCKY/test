<?php

use App\Http\Controllers\DashboardController;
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

    Route::view('/products', 'products.index')->name('products.index');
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
