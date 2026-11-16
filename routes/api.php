<?php

use App\Helpers\ApiResponse;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BlogController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\DirectSaleController;
use App\Http\Controllers\Api\InstallmentController;
use App\Http\Controllers\Api\InstallmentRateController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PhoneModelController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\StorefrontController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\SupplierPurchaseController;
use App\Http\Controllers\Api\TelegramController;
use App\Http\Controllers\Api\TradeInSaleController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\UserPermissionController;
use App\Http\Controllers\Api\WarrantyDetailController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return ApiResponse::success(
        ['status' => 'ok', 'app' => config('app.name')],
        'API is working'
    );
});

// public auth + storefront
Route::middleware(['set.locale'])->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);

    Route::prefix('public')->group(function () {
        Route::get('/categories', [StorefrontController::class, 'categories']);
        Route::get('/brands', [StorefrontController::class, 'brands']);
        Route::get('/products/scroll', [StorefrontController::class, 'scrollProducts']);
        Route::get('/products/search', [StorefrontController::class, 'searchProducts']);
        Route::get('/products/{product}', [StorefrontController::class, 'productDetail'])
            ->where('product', '[0-9]+');
        Route::get('/blogs/scroll', [StorefrontController::class, 'scrollBlogs']);
        Route::get('/blogs', [StorefrontController::class, 'blogs']);
        Route::get('/blogs/{blog}', [StorefrontController::class, 'blogDetail'])
            ->where('blog', '[0-9]+');
        Route::post('/warranty-check', [StorefrontController::class, 'warrantyCheck']);
        Route::post('/contact', [StorefrontController::class, 'contact']);
    });
});

Route::middleware(['custom.auth', 'set.locale'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::post('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto']);
    Route::delete('/profile/photo', [ProfileController::class, 'removePhoto']);
    Route::post('/profile/change-password', [ProfileController::class, 'changePassword']);

    Route::get('/brands', [BrandController::class, 'index']);
    Route::post('/brands', [BrandController::class, 'store']);
    Route::post('/brands/bulk-delete', [BrandController::class, 'bulkDestroy']);
    Route::get('/brands/{id}', [BrandController::class, 'show']);
    Route::post('/brands/{id}', [BrandController::class, 'update']);
    Route::delete('/brands/{id}', [BrandController::class, 'destroy']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::post('/categories/bulk-delete', [CategoryController::class, 'bulkDestroy']);
    Route::get('/categories/{id}', [CategoryController::class, 'show']);
    Route::post('/categories/{id}', [CategoryController::class, 'update']);
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

    Route::get('/customers', [CustomerController::class, 'index']);
    Route::post('/customers', [CustomerController::class, 'store']);
    Route::post('/customers/bulk-delete', [CustomerController::class, 'bulkDestroy']);
    Route::get('/customers/{id}', [CustomerController::class, 'show']);
    Route::post('/customers/{id}', [CustomerController::class, 'update']);
    Route::delete('/customers/{id}', [CustomerController::class, 'destroy']);

    Route::get('/suppliers', [SupplierController::class, 'index']);
    Route::post('/suppliers', [SupplierController::class, 'store']);
    Route::post('/suppliers/bulk-delete', [SupplierController::class, 'bulkDestroy']);
    Route::get('/suppliers/{id}', [SupplierController::class, 'show']);
    Route::post('/suppliers/{id}', [SupplierController::class, 'update']);
    Route::delete('/suppliers/{id}', [SupplierController::class, 'destroy']);

    Route::get('/installment-rates', [InstallmentRateController::class, 'index']);
    Route::post('/installment-rates', [InstallmentRateController::class, 'store']);
    Route::post('/installment-rates/bulk-delete', [InstallmentRateController::class, 'bulkDestroy']);
    Route::get('/installment-rates/{id}', [InstallmentRateController::class, 'show']);
    Route::post('/installment-rates/{id}', [InstallmentRateController::class, 'update']);
    Route::delete('/installment-rates/{id}', [InstallmentRateController::class, 'destroy']);

    Route::get('/roles', [RoleController::class, 'index']);
    Route::post('/roles', [RoleController::class, 'store']);
    Route::get('/roles/{id}', [RoleController::class, 'show']);
    Route::post('/roles/{id}', [RoleController::class, 'update']);
    Route::delete('/roles/{id}', [RoleController::class, 'destroy']);

    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::get('/users/{id}', [UserController::class, 'show']);
    Route::post('/users/{id}', [UserController::class, 'update']);
    Route::delete('/users/{id}', [UserController::class, 'destroy']);
    Route::get('/users/{id}/permissions', [UserPermissionController::class, 'show']);
    Route::post('/users/{id}/permissions', [UserPermissionController::class, 'update']);

    Route::get('/phone-models', [PhoneModelController::class, 'index']);
    Route::post('/phone-models', [PhoneModelController::class, 'store']);
    Route::get('/phone-models/export', [PhoneModelController::class, 'export']);
    Route::get('/phone-models/template', [PhoneModelController::class, 'template']);
    Route::post('/phone-models/import', [PhoneModelController::class, 'import']);
    Route::get('/phone-models/{id}', [PhoneModelController::class, 'show']);
    Route::post('/phone-models/{id}', [PhoneModelController::class, 'update']);
    Route::delete('/phone-models/{id}', [PhoneModelController::class, 'destroy']);

    Route::get('/products', [ProductController::class, 'index']);
    Route::post('/products', [ProductController::class, 'store']);
    Route::get('/products/export', [ProductController::class, 'export']);
    Route::get('/products/template', [ProductController::class, 'template']);
    Route::post('/products/import', [ProductController::class, 'import']);
    Route::get('/products/{id}', [ProductController::class, 'show']);
    Route::post('/products/{id}', [ProductController::class, 'update']);
    Route::delete('/products/{id}', [ProductController::class, 'destroy']);

    Route::get('/devices', [DeviceController::class, 'index']);
    Route::post('/devices', [DeviceController::class, 'store']);
    Route::get('/devices/export', [DeviceController::class, 'export']);
    Route::get('/devices/template', [DeviceController::class, 'template']);
    Route::post('/devices/import', [DeviceController::class, 'import']);
    Route::get('/devices/{id}', [DeviceController::class, 'show']);
    Route::post('/devices/{id}', [DeviceController::class, 'update']);
    Route::delete('/devices/{id}', [DeviceController::class, 'destroy']);

    Route::get('/supplier-purchases', [SupplierPurchaseController::class, 'index']);
    Route::post('/supplier-purchases', [SupplierPurchaseController::class, 'store']);
    Route::get('/supplier-purchases/search-variants', [SupplierPurchaseController::class, 'searchVariants']);
    Route::get('/supplier-purchases/{id}', [SupplierPurchaseController::class, 'show']);
    Route::post('/supplier-purchases/{id}/receive', [SupplierPurchaseController::class, 'receive']);
    Route::delete('/supplier-purchases/{id}', [SupplierPurchaseController::class, 'destroy']);

    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::get('/orders/{id}/receipt', [OrderController::class, 'receipt']);

    Route::get('/installments', [InstallmentController::class, 'index']);
    Route::get('/installments/{id}', [InstallmentController::class, 'show']);
    Route::post('/installments/payments/{paymentId}/mark-paid', [InstallmentController::class, 'markPaid']);

    Route::get('/warranty-details', [WarrantyDetailController::class, 'index']);

    Route::get('/admin/blogs', [BlogController::class, 'index']);
    Route::post('/admin/blogs', [BlogController::class, 'store']);
    Route::get('/admin/blogs/{id}', [BlogController::class, 'show']);
    Route::post('/admin/blogs/{id}', [BlogController::class, 'update']);
    Route::delete('/admin/blogs/{id}', [BlogController::class, 'destroy']);

    Route::prefix('direct-sale')->group(function () {
        Route::get('/bootstrap', [DirectSaleController::class, 'bootstrap']);
        Route::get('/products', [DirectSaleController::class, 'searchProducts']);
        Route::get('/customers', [DirectSaleController::class, 'searchCustomers']);
        Route::get('/devices', [DirectSaleController::class, 'searchDevices']);
        Route::get('/variant-stock', [DirectSaleController::class, 'checkVariantStock']);
        Route::get('/products/{product}/variants', [DirectSaleController::class, 'variants']);
        Route::post('/checkout', [DirectSaleController::class, 'checkout']);
    });

    Route::prefix('trade-in-sale')->group(function () {
        Route::get('/bootstrap', [TradeInSaleController::class, 'bootstrap']);
        Route::get('/customers', [TradeInSaleController::class, 'searchCustomers']);
        Route::post('/checkout', [TradeInSaleController::class, 'checkout']);
    });

    Route::prefix('telegram')->group(function () {
        Route::get('/status', [TelegramController::class, 'status']);
        Route::post('/notify/daily-sales', [TelegramController::class, 'sendDailySales']);
        Route::post('/notify/daily-stock', [TelegramController::class, 'sendDailyStock']);
    });
});
