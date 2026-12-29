<?php

use App\Http\Controllers\Api\V1\Admin\ActivityLogController as AdminActivityLogController;
use App\Http\Controllers\Api\V1\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Api\V1\Admin\BundleController as AdminBundleController;
use App\Http\Controllers\Api\V1\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\V1\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Api\V1\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\FaqController as AdminFaqController;
use App\Http\Controllers\Api\V1\Admin\FinancialCostController as AdminFinancialCostController;
use App\Http\Controllers\Api\V1\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Api\V1\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\V1\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\V1\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Api\V1\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Api\V1\Storefront\BootstrapController;
use App\Http\Controllers\Api\V1\Storefront\CatalogController;
use App\Http\Controllers\Api\V1\Storefront\ContentController;
use App\Http\Controllers\Api\V1\Storefront\CouponController as StorefrontCouponController;
use App\Http\Controllers\Api\V1\Storefront\OrderController as StorefrontOrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function (): void {
    Route::get('/health', static fn () => response()->json([
        'success' => true,
        'message' => 'Piovera Cosmatics API v1 is healthy',
        'data' => [
            'service' => 'piovera-cosmatics-api',
            'version' => '1.0.0',
            'timestamp' => now()->toISOString(),
        ],
    ]));

    /*
    |--------------------------------------------------------------------------
    | Public Storefront API Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('store')->group(function (): void {
        Route::get('/bootstrap', BootstrapController::class);
        Route::get('/settings', [ContentController::class, 'settings']);

        // Catalog
        Route::get('/categories', [CatalogController::class, 'categories']);
        Route::get('/products', [CatalogController::class, 'products']);
        Route::get('/products/{identifier}', [CatalogController::class, 'showProduct']);
        Route::get('/bundles', [CatalogController::class, 'bundles']);
        Route::get('/bundles/{identifier}', [CatalogController::class, 'showBundle']);

        // Content (Reviews & FAQs)
        Route::get('/reviews', [ContentController::class, 'reviews']);
        Route::post('/reviews', [ContentController::class, 'submitReview']);
        Route::post('/reviews/lookup', [ContentController::class, 'lookupCustomerReview']);
        Route::match(['put', 'patch'], '/reviews/{id}', [ContentController::class, 'updateCustomerReview']);
        Route::get('/faqs', [ContentController::class, 'faqs']);

        // Marketing (Coupons & Gift Box)
        Route::post('/coupons/validate', [StorefrontCouponController::class, 'validateCode']);
        Route::post('/gift-box/unbox', [StorefrontCouponController::class, 'unboxGift']);

        // Orders & Tracking
        Route::post('/orders', [StorefrontOrderController::class, 'store'])->middleware('throttle:checkout');
        Route::get('/orders/track', [StorefrontOrderController::class, 'track']);
        Route::get('/orders/{identifier}', [StorefrontOrderController::class, 'show']);
        Route::post('/orders/{identifier}/add-items', [StorefrontOrderController::class, 'addItems'])->middleware('throttle:checkout');
        Route::post('/orders/{identifier}/review', [ContentController::class, 'upsertOrderReview']);
        Route::post('/orders/{identifier}/confirm-delivery', [StorefrontOrderController::class, 'confirmDelivery']);
        Route::post('/orders/{identifier}/refuse-delivery', [StorefrontOrderController::class, 'refuseDelivery']);
    });

    /*
    |--------------------------------------------------------------------------
    | Admin Authentication Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin/auth')->group(function (): void {
        Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:auth-login');

        Route::middleware(['auth:sanctum', 'admin'])->group(function (): void {
            Route::get('/me', [AdminAuthController::class, 'me']);
            Route::post('/logout', [AdminAuthController::class, 'logout']);
            Route::put('/password', [AdminAuthController::class, 'changePassword']);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Protected Super Admin Dashboard API Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')->middleware(['auth:sanctum', 'admin'])->group(function (): void {
        // Dashboard Analytics
        Route::get('/dashboard/overview', [AdminDashboardController::class, 'overview']);

        // Categories CRUD & Reorder
        Route::get('/categories', [AdminCategoryController::class, 'index']);
        Route::post('/categories', [AdminCategoryController::class, 'store']);
        Route::put('/categories/reorder', [AdminCategoryController::class, 'reorder']);
        Route::match(['put', 'patch'], '/categories/{identifier}', [AdminCategoryController::class, 'update']);
        Route::delete('/categories/{identifier}', [AdminCategoryController::class, 'destroy']);

        // Products CRUD, Inline Pricing & Approval Workflow
        Route::get('/products', [AdminProductController::class, 'index']);
        Route::post('/products', [AdminProductController::class, 'store']);
        Route::get('/products/{identifier}', [AdminProductController::class, 'show']);
        Route::match(['put', 'patch'], '/products/{identifier}', [AdminProductController::class, 'update']);
        Route::patch('/products/{identifier}/price', [AdminProductController::class, 'updatePrice']);
        Route::patch('/products/{identifier}/status', [AdminProductController::class, 'updateStatus']);
        Route::delete('/products/{identifier}', [AdminProductController::class, 'destroy']);

        // Bundles CRUD
        Route::get('/bundles', [AdminBundleController::class, 'index']);
        Route::post('/bundles', [AdminBundleController::class, 'store']);
        Route::get('/bundles/{identifier}', [AdminBundleController::class, 'show']);
        Route::match(['put', 'patch'], '/bundles/{identifier}', [AdminBundleController::class, 'update']);
        Route::delete('/bundles/{identifier}', [AdminBundleController::class, 'destroy']);

        // Orders Review, Workflow Transitions & Excel CSV Export
        Route::get('/orders', [AdminOrderController::class, 'index']);
        Route::get('/orders/export', [AdminOrderController::class, 'exportCsv']);
        Route::get('/orders/{identifier}', [AdminOrderController::class, 'show']);
        Route::patch('/orders/{identifier}/approve', [AdminOrderController::class, 'approve']);
        Route::patch('/orders/{identifier}/ship', [AdminOrderController::class, 'ship']);
        Route::patch('/orders/{identifier}/deliver', [AdminOrderController::class, 'deliver']);
        Route::patch('/orders/{identifier}/reject', [AdminOrderController::class, 'reject']);

        // Coupons CRUD
        Route::get('/coupons', [AdminCouponController::class, 'index']);
        Route::post('/coupons', [AdminCouponController::class, 'store']);
        Route::match(['put', 'patch'], '/coupons/{identifier}', [AdminCouponController::class, 'update']);
        Route::delete('/coupons/{identifier}', [AdminCouponController::class, 'destroy']);

        // Store Payment, Shipping & Gift Box Settings
        Route::get('/settings', [AdminSettingsController::class, 'show']);
        Route::put('/settings/payment', [AdminSettingsController::class, 'updatePayment']);
        Route::put('/settings/shipping', [AdminSettingsController::class, 'updateShipping']);
        Route::put('/settings/gift-box', [AdminSettingsController::class, 'updateGiftBox']);

        // Reviews Moderation CRUD
        Route::get('/reviews', [AdminReviewController::class, 'index']);
        Route::post('/reviews', [AdminReviewController::class, 'store']);
        Route::match(['put', 'patch'], '/reviews/{id}', [AdminReviewController::class, 'update']);
        Route::delete('/reviews/{id}', [AdminReviewController::class, 'destroy']);

        // FAQs CRUD
        Route::get('/faqs', [AdminFaqController::class, 'index']);
        Route::post('/faqs', [AdminFaqController::class, 'store']);
        Route::match(['put', 'patch'], '/faqs/{id}', [AdminFaqController::class, 'update']);
        Route::delete('/faqs/{id}', [AdminFaqController::class, 'destroy']);

        // Audit Activity Logs
        Route::get('/activity-logs', [AdminActivityLogController::class, 'index']);

        // Financial Costs CRUD
        Route::get('/costs', [AdminFinancialCostController::class, 'index']);
        Route::post('/costs', [AdminFinancialCostController::class, 'store']);
        Route::match(['put', 'patch'], '/costs/{identifier}', [AdminFinancialCostController::class, 'update']);
        Route::delete('/costs/{identifier}', [AdminFinancialCostController::class, 'destroy']);

        // Super Admin Notifications & Background Web Push
        Route::get('/notifications', [AdminNotificationController::class, 'index']);
        Route::patch('/notifications/read-all', [AdminNotificationController::class, 'markAllRead']);
        Route::patch('/notifications/{identifier}/read', [AdminNotificationController::class, 'markRead']);
        Route::delete('/notifications/{identifier}', [AdminNotificationController::class, 'destroy']);
        Route::get('/push/vapid-key', [AdminNotificationController::class, 'vapidKey']);
        Route::post('/push/subscribe', [AdminNotificationController::class, 'subscribe']);
        Route::post('/push/unsubscribe', [AdminNotificationController::class, 'unsubscribe']);
        Route::post('/push/test', [AdminNotificationController::class, 'sendTest']);
    });
});
