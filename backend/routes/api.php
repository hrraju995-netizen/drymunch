<?php

use App\Http\Controllers\Api\V1\Admin\AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\AdminOrderController;
use App\Http\Controllers\Api\V1\Admin\AdminProductController;
use App\Http\Controllers\Api\V1\Admin\AdminReviewController;
use App\Http\Controllers\Api\V1\Admin\AdminVoucherController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\CourierWebhookController;
use App\Http\Controllers\Api\V1\FaqController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\OtpController;
use App\Http\Controllers\Api\V1\PaymentCallbackController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\SiteConfigController;
use App\Http\Controllers\Api\V1\TaxonomyController;
use App\Http\Controllers\Api\V1\WishlistController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json(['status' => 'ok', 'service' => 'Dry Munch API']));
    Route::get('/site-config', [SiteConfigController::class, 'show']);
    Route::get('/pages/{slug}', [SiteConfigController::class, 'page']);
    Route::get('/seo/sitemap-data', [SiteConfigController::class, 'sitemapData']);

    // Auth
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
            Route::patch('/profile', [AuthController::class, 'updateProfile']);
            Route::get('/addresses', [AuthController::class, 'addresses']);
            Route::post('/addresses', [AuthController::class, 'storeAddress']);
            Route::delete('/addresses/{id}', [AuthController::class, 'deleteAddress']);
        });
    });

    // Public Catalog, Reviews & FAQs
    Route::get('/categories', [TaxonomyController::class, 'categories']);
    Route::get('/brands', [TaxonomyController::class, 'brands']);
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{slug}', [ProductController::class, 'show']);
    Route::post('/products/{slug}/reviews', [ReviewController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/reviews/featured', [ReviewController::class, 'featured']);
    Route::get('/faqs', [FaqController::class, 'index']);

    // Wishlist (Authenticated)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/wishlist', [WishlistController::class, 'index']);
        Route::post('/wishlist/toggle', [WishlistController::class, 'toggle']);
    });

    // Cart & Vouchers (Guest via X-Cart-Session OR Authenticated)
    Route::prefix('cart')->middleware('throttle:60,1')->group(function () {
        Route::get('/', [CartController::class, 'show']);
        Route::post('/items', [CartController::class, 'addItem']);
        Route::patch('/items/{itemId}', [CartController::class, 'updateItem']);
        Route::delete('/items/{itemId}', [CartController::class, 'removeItem']);
        Route::delete('/', [CartController::class, 'clear']);
        Route::post('/voucher', [CartController::class, 'applyVoucher']);
        Route::delete('/voucher', [CartController::class, 'removeVoucher']);
        Route::patch('/delivery-zone', [CartController::class, 'updateDeliveryZone']);
    });
    Route::post('/vouchers/validate', [CartController::class, 'validateVoucherCode'])->middleware('throttle:60,1');

    // Phone OTP (SMS / WhatsApp)
    Route::prefix('otp')->middleware('throttle:12,1')->group(function () {
        Route::post('/send', [OtpController::class, 'send']);
        Route::post('/verify', [OtpController::class, 'verify']);
    });

    // Orders, Payments & Courier Webhooks
    Route::get('/orders/track', [OrderController::class, 'track'])->middleware('throttle:20,1');
    Route::get('/orders/{orderRef}/invoice', [OrderController::class, 'invoice'])->middleware('throttle:30,1');
    Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:15,1');
    Route::post('/payments/callback/{gateway}', [PaymentCallbackController::class, 'callback'])->middleware('throttle:30,1');
    Route::post('/webhooks/courier/{provider}', [CourierWebhookController::class, 'handle'])->middleware('throttle:60,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{orderRef}', [OrderController::class, 'show']);
    });

    // Admin APIs
    Route::prefix('admin')->middleware(['auth:sanctum', 'admin'])->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'summary'])->middleware('admin:dashboard.view');

        Route::middleware('admin:products.manage')->group(function () {
            Route::get('/products', [AdminProductController::class, 'index']);
            Route::post('/products', [AdminProductController::class, 'store']);
            Route::patch('/products/{id}', [AdminProductController::class, 'update']);
            Route::delete('/products/{id}', [AdminProductController::class, 'destroy']);
            Route::patch('/variants/{variantId}/stock', [AdminProductController::class, 'updateVariantStock']);
        });

        Route::middleware('admin:orders.manage')->group(function () {
            Route::get('/orders', [AdminOrderController::class, 'index']);
            Route::get('/orders/{id}', [AdminOrderController::class, 'show']);
            Route::patch('/orders/{id}/status', [AdminOrderController::class, 'updateStatus']);
            Route::post('/orders/{id}/dispatch', [AdminOrderController::class, 'dispatchCourier']);
        });

        Route::middleware('admin:promotions.manage')->group(function () {
            Route::get('/vouchers', [AdminVoucherController::class, 'index']);
            Route::post('/vouchers', [AdminVoucherController::class, 'store']);
            Route::patch('/vouchers/{id}', [AdminVoucherController::class, 'update']);
            Route::delete('/vouchers/{id}', [AdminVoucherController::class, 'destroy']);

            Route::get('/reviews', [AdminReviewController::class, 'index']);
            Route::patch('/reviews/{id}', [AdminReviewController::class, 'updateStatus']);
            Route::delete('/reviews/{id}', [AdminReviewController::class, 'destroy']);
        });
    });
});
