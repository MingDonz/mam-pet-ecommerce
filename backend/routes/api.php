<?php

use App\Http\Controllers\Api\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// ----- CÔNG KHAI -----
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{slug}', [CategoryController::class, 'show']);

Route::get('/brands', [BrandController::class, 'index']);
Route::get('/brands/{slug}', [BrandController::class, 'show']);

Route::get('/products', [ProductController::class, 'index']);

// ----- QUẢN TRỊ -----
Route::prefix('admin')->group(function () {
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

    Route::middleware(['auth:sanctum', 'can:manage-products'])->group(function () {
        Route::get('/products/trashed', [AdminProductController::class, 'trashed']);
        Route::patch('/products/{id}/restore', [AdminProductController::class, 'restore'])
            ->whereNumber('id');
        Route::delete('/products/{id}/force', [AdminProductController::class, 'forceDelete'])
            ->whereNumber('id');
        Route::apiResource('products', AdminProductController::class);
    });
});
