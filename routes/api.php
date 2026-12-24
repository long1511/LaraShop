<?php

use App\Http\Controllers\Api\V1;
use App\Http\Controllers\Api\V1\Admin;
use Illuminate\Support\Facades\Route;

/*
| REST API v1. All routes are prefixed with /api/v1 and rate limited (see AppServiceProvider).
| Authentication: Bearer token from POST /auth/login (Laravel Sanctum).
*/

Route::prefix('v1')->name('api.')->group(function () {
    // Public
    Route::post('auth/register', [V1\AuthController::class, 'register'])->name('auth.register');
    Route::post('auth/login', [V1\AuthController::class, 'login'])->middleware('throttle:login')->name('auth.login');

    Route::get('categories', [V1\CatalogController::class, 'categories'])->name('categories.index');
    Route::get('products', [V1\CatalogController::class, 'products'])->name('products.index');
    Route::get('products/{slug}', [V1\CatalogController::class, 'product'])->name('products.show');

    // Payment provider callbacks: authenticated by their signature, not by a user token
    Route::post('payments/webhooks/{provider}', V1\PaymentWebhookController::class)
        ->middleware('throttle:webhooks')->whereAlpha('provider')->name('payments.webhook');

    // Signed-in customers
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [V1\AuthController::class, 'logout'])->name('auth.logout');
        Route::get('auth/me', [V1\AuthController::class, 'me'])->name('auth.me');

        Route::get('cart', [V1\CartController::class, 'show'])->name('cart.show');
        Route::post('cart/items', [V1\CartController::class, 'store'])->name('cart.store');
        Route::patch('cart/items/{product}', [V1\CartController::class, 'update'])->name('cart.update');
        Route::delete('cart/items/{product}', [V1\CartController::class, 'destroy'])->name('cart.destroy');
        Route::delete('cart', [V1\CartController::class, 'clear'])->name('cart.clear');

        Route::get('orders', [V1\OrderController::class, 'index'])->name('orders.index');
        Route::post('orders', [V1\OrderController::class, 'store'])->middleware('throttle:checkout')->name('orders.store');
        Route::get('orders/{order}', [V1\OrderController::class, 'show'])->name('orders.show');
        Route::post('orders/{order}/cancel', [V1\OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('orders/{order}/payments', [V1\PaymentController::class, 'store'])
            ->middleware('throttle:checkout')->name('orders.payments.store');

        // Back office: admin + staff
        Route::prefix('admin')->name('admin.')->middleware('role:admin,staff')->group(function () {
            Route::get('dashboard', Admin\DashboardController::class)->name('dashboard');
            Route::apiResource('products', Admin\ProductController::class);
            Route::apiResource('categories', Admin\CategoryController::class)->except('show');
            Route::apiResource('coupons', Admin\CouponController::class);
            Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
            Route::patch('orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');

            // Admin only
            Route::middleware('role:admin')->group(function () {
                Route::get('users', [Admin\UserController::class, 'index'])->name('users.index');
                Route::patch('users/{user}/role', [Admin\UserController::class, 'updateRole'])->name('users.role');
                Route::post('payments/{payment}/refunds', [Admin\RefundController::class, 'store'])->name('payments.refunds.store');
            });
        });
    });
});
