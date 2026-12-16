<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    Route::get('/storefront', [StorefrontController::class, 'home']);
    Route::get('/products', [StorefrontController::class, 'products']);
    Route::get('/products/{slug}', [StorefrontController::class, 'product']);
    Route::get('/categories/{slug}', [StorefrontController::class, 'category']);
    Route::get('/articles', [StorefrontController::class, 'articles']);
    Route::get('/articles/{slug}', [StorefrontController::class, 'article']);
    Route::get('/account/me', [AccountController::class, 'me']);
});

Route::middleware('admin.origin')->prefix('api')->group(function () {
    Route::post('/orders', [CheckoutController::class, 'createOrder'])->middleware('throttle:10,1');
    Route::post('/reviews', [CheckoutController::class, 'submitReview'])->middleware('throttle:5,1');
    Route::post('/coupons/validate', [CheckoutController::class, 'validateCoupon'])->middleware('throttle:20,1');
    Route::post('/account/register', [AccountController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/account/login', [AccountController::class, 'login'])->middleware('throttle:8,15');
    Route::post('/account/forgot', [AccountController::class, 'forgot'])->middleware('throttle:5,1');
    Route::post('/account/reset', [AccountController::class, 'reset'])->middleware('throttle:5,1');
    Route::post('/account/logout', [AccountController::class, 'logout']);
});

Route::middleware('admin.origin')->prefix('api/admin')->group(function () {
    Route::post('/login', [AdminController::class, 'login'])->middleware('throttle:8,15');
    Route::get('/me', [AdminController::class, 'me'])->middleware('admin');
    Route::post('/logout', [AdminController::class, 'logout'])->middleware('admin');

    Route::middleware('admin')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard']);
        Route::post('/media', [AdminController::class, 'uploadMedia']);
        Route::post('/instagram/sync', [AdminController::class, 'syncInstagram']);
        Route::put('/settings', [AdminController::class, 'updateSettings']);
        Route::patch('/orders/{id}', [AdminController::class, 'updateOrder'])->whereNumber('id');
        Route::patch('/reviews/{id}', [AdminController::class, 'updateReview'])->whereNumber('id');
        Route::post('/{entity}', [AdminController::class, 'store'])
            ->whereIn('entity', ['products', 'categories', 'bundles', 'articles', 'slides', 'announcements', 'promos', 'reels', 'customers', 'reviews']);
        Route::put('/{entity}/{id}', [AdminController::class, 'update'])
            ->whereIn('entity', ['products', 'categories', 'bundles', 'articles', 'slides', 'announcements', 'promos', 'reels', 'customers', 'reviews'])
            ->whereNumber('id');
        Route::delete('/{entity}/{id}', [AdminController::class, 'hide'])
            ->whereIn('entity', ['products', 'categories', 'bundles', 'articles', 'slides', 'announcements', 'promos', 'reels'])
            ->whereNumber('id');
    });
});

Route::get('/', fn () => view('welcome'));
