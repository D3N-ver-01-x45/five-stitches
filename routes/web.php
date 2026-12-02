<?php

use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SalesController;
use App\Http\Controllers\Admin\ShopSettingsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\CheckoutController;
use App\Http\Controllers\Shop\OrderController as ShopOrderController;
use App\Http\Controllers\Shop\ShopController;
use Illuminate\Support\Facades\Route;

// Shop (Figma B1–B3) — open to everyone, logged in or not.
Route::get('/', [ShopController::class, 'index'])->name('home');
Route::get('/products/{product}', [ShopController::class, 'show'])->name('products.show');
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [CartController::class, 'store'])->middleware('throttle:60,1')->name('cart.store');
Route::patch('/cart/{product}', [CartController::class, 'update'])->middleware('throttle:60,1')->name('cart.update');
Route::delete('/cart/{product}', [CartController::class, 'destroy'])->name('cart.destroy');

// Checkout (Figma B4) and the buyer's own order (B5 + receipt). Order pages use the
// secret token in the link, not the guessable FS-001 number.
Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::get('/order/{order:access_token}', [ShopOrderController::class, 'thanks'])->name('orders.thanks');
Route::post('/order/{order:access_token}/payment', [ShopOrderController::class, 'submitPayment'])->middleware('throttle:10,1')->name('orders.payment');
Route::get('/order/{order:access_token}/receipt', [ShopOrderController::class, 'receipt'])->name('orders.receipt');

// After login everyone lands here: the team goes to the orders dashboard,
// buyers go to the shop.
Route::get('/dashboard', function () {
    return request()->user()->isStaff()
        ? redirect()->route('admin.sales')
        : redirect('/');
})->middleware(['auth', 'verified'])->name('dashboard');

// Shop admin (admin + sellers). Each action is also checked by OrderPolicy.
Route::middleware(['auth', 'verified'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Sales — the landing page for the team.
        Route::get('/', [SalesController::class, 'index'])->name('sales');
        Route::get('/sales/export', [SalesController::class, 'export'])->name('sales.export');

        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/receipt', [OrderController::class, 'receipt'])->name('orders.receipt');
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');

        // Product & price (inventory). Each action is checked by ProductPolicy.
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::patch('/products/{product}/quick', [ProductController::class, 'quickUpdate'])->name('products.quick');
        Route::patch('/products/{product}/visibility', [ProductController::class, 'toggleVisibility'])->name('products.visibility');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::patch('/products/{product}/restore', [ProductController::class, 'restore'])->withTrashed()->name('products.restore');

        // Shop settings (admin only, "manage-settings" gate).
        Route::get('/settings', [ShopSettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [ShopSettingsController::class, 'update'])->name('settings.update');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
