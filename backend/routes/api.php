<?php

use App\Http\Controllers\Api\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\Management\CatalogController;
use App\Http\Controllers\Api\Management\DashboardController;
use App\Http\Controllers\Api\Management\OrderController as SalesOrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->middleware(['auth:sanctum', 'role']);

Route::prefix('management')->middleware(['auth:sanctum', 'role', 'can:manage-sales'])->group(function () {
    Route::get('/dashboard', DashboardController::class);
    Route::get('/products', [CatalogController::class, 'products']);
    Route::get('/products/trashed', [CatalogController::class, 'trashedProducts']);
    Route::patch('/products/{id}/restore', [CatalogController::class, 'restoreProduct'])->whereNumber('id');
    Route::delete('/products/{id}/force', [CatalogController::class, 'forceDeleteProduct'])->whereNumber('id');
    Route::post('/products', [CatalogController::class, 'saveProduct']);
    Route::get('/products/{id}', [CatalogController::class, 'product'])->whereNumber('id');
    Route::put('/products/{id}', [CatalogController::class, 'saveProduct'])->whereNumber('id');
    Route::delete('/products/{id}', [CatalogController::class, 'deleteProduct'])->whereNumber('id');
    Route::get('/categories', [CatalogController::class, 'categories']);
    Route::post('/categories', [CatalogController::class, 'saveCategory']);
    Route::get('/categories/{id}', [CatalogController::class, 'category'])->whereNumber('id');
    Route::put('/categories/{id}', [CatalogController::class, 'saveCategory'])->whereNumber('id');
    Route::delete('/categories/{id}', [CatalogController::class, 'deleteCategory'])->whereNumber('id');
    Route::get('/orders', [SalesOrderController::class, 'index']);
    Route::get('/orders/{id}', [SalesOrderController::class, 'show'])->whereNumber('id');
    Route::post('/orders', [SalesOrderController::class, 'store']);
    Route::post('/orders/{id}/cancel', [SalesOrderController::class, 'cancel'])->whereNumber('id');
    Route::post('/orders/{id}/pay', [SalesOrderController::class, 'pay'])->whereNumber('id');
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware(['auth:sanctum', 'role']);

// ----- CÔNG KHAI -----
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{slug}', [CategoryController::class, 'show']);

Route::get('/brands', [BrandController::class, 'index']);
Route::get('/brands/{slug}', [BrandController::class, 'show']);

Route::get('/products', [ProductController::class, 'index']);

// ----- QUẢN TRỊ -----
Route::prefix('admin')->middleware(['auth:sanctum', 'role:admin'])->group(function () {
    // Categories (Bài 1)
    Route::get('/categories/trashed', [AdminCategoryController::class, 'trashed']);
    Route::patch('/categories/{id}/restore', [AdminCategoryController::class, 'restore'])
        ->whereNumber('id');
    Route::delete('/categories/{id}/force', [AdminCategoryController::class, 'forceDelete'])
        ->whereNumber('id');
    Route::apiResource('categories', AdminCategoryController::class);

    // Brands (Bài 3, 4)
    Route::get('/brands/trashed', [AdminBrandController::class, 'trashed']);
    Route::patch('/brands/{id}/restore', [AdminBrandController::class, 'restore'])
        ->whereNumber('id');
    Route::delete('/brands/{id}/force', [AdminBrandController::class, 'forceDelete'])
        ->whereNumber('id');
    Route::apiResource('brands', AdminBrandController::class);

    Route::middleware(['auth:sanctum', 'role', 'can:manage-products'])->group(function () {
        Route::get('/products/trashed', [AdminProductController::class, 'trashed']);
        Route::patch('/products/{id}/restore', [AdminProductController::class, 'restore'])
            ->whereNumber('id');
        Route::delete('/products/{id}/force', [AdminProductController::class, 'forceDelete'])
            ->whereNumber('id');
        Route::apiResource('products', AdminProductController::class);
    });
});

Route::middleware(['auth:sanctum', 'role'])->get('/me', fn (Request $request) => $request->user());

Route::middleware(['auth:sanctum', 'role:shop'])->group(function () {
    Route::get('/my-shops', [\App\Http\Controllers\Api\ShopController::class, 'index']);
    Route::post('/shops', [\App\Http\Controllers\Api\ShopController::class, 'store']);
    Route::put('/shops/{id}', [\App\Http\Controllers\Api\ShopController::class, 'update'])->whereNumber('id');
    Route::delete('/shops/{id}', [\App\Http\Controllers\Api\ShopController::class, 'destroy'])->whereNumber('id');
});

Route::prefix('admin')->middleware(['auth:sanctum', 'role:admin'])->group(function () {
    require __DIR__.'/directory-admin.php';
});

require __DIR__.'/shop-features.php';
require __DIR__.'/cat-care.php';
