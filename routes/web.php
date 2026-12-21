<?php

use App\Http\Controllers\Web;
use App\Http\Controllers\Web\Admin;
use Illuminate\Support\Facades\Route;

// Storefront (public)
Route::get('/', [Web\ShopController::class, 'index'])->name('shop.index');
Route::get('/products/{product:slug}', [Web\ShopController::class, 'show'])->name('shop.show');

// Guests
Route::middleware('guest')->group(function () {
    Route::get('/login', [Web\AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [Web\AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [Web\AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [Web\AuthController::class, 'register']);
});

// Signed-in customers
Route::middleware('auth')->group(function () {
    Route::post('/logout', [Web\AuthController::class, 'logout'])->name('logout');

    Route::get('/cart', [Web\CartController::class, 'show'])->name('cart.show');
    Route::post('/cart', [Web\CartController::class, 'store'])->name('cart.store');
    Route::patch('/cart/{product}', [Web\CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{product}', [Web\CartController::class, 'destroy'])->name('cart.destroy');

    Route::get('/checkout', [Web\CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [Web\CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');

    Route::get('/orders', [Web\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [Web\OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [Web\OrderController::class, 'cancel'])->name('orders.cancel');
});

// Back office
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin,staff'])->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::resource('products', Admin\ProductController::class)->except('show');
    Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
});
