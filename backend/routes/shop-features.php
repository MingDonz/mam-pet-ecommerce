<?php

use App\Http\Controllers\Api\PublicShopController;
use App\Http\Controllers\Api\ShopInteractionController;
use App\Http\Controllers\Api\ShopInventoryController;
use Illuminate\Support\Facades\Route;

Route::get('/shops/nearby', [PublicShopController::class, 'nearby'])->middleware('throttle:30,1');
Route::get('/shops/{id}', [PublicShopController::class, 'show'])->whereNumber('id');
Route::get('/shops/{id}/reviews', [ShopInteractionController::class, 'reviews'])->whereNumber('id');
Route::get('/google-shops/{placeId}', [PublicShopController::class, 'googleDetail'])->where('placeId', '[A-Za-z0-9_-]+')->middleware('throttle:30,1');

Route::middleware(['auth:sanctum', 'role'])->group(function () {
    Route::post('/shops/{id}/reviews', [ShopInteractionController::class, 'review'])->whereNumber('id');
    Route::delete('/reviews/{id}', [ShopInteractionController::class, 'deleteReview'])->whereNumber('id');
    Route::get('/favorites', [ShopInteractionController::class, 'favorites']);
    Route::post('/shops/{id}/favorite', [ShopInteractionController::class, 'toggleFavorite'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'role:shop'])->group(function () {
    Route::get('/my-shops/{id}/products', [ShopInventoryController::class, 'index'])->whereNumber('id');
    Route::post('/my-shops/{id}/products', [ShopInventoryController::class, 'store'])->whereNumber('id');
    Route::put('/products/{id}', [ShopInventoryController::class, 'update'])->whereNumber('id');
    Route::delete('/products/{id}', [ShopInventoryController::class, 'destroy'])->whereNumber('id');
    Route::post('/my-shops/{id}/images', [ShopInventoryController::class, 'addImage'])->whereNumber('id');
    Route::delete('/shop-images/{id}', [ShopInventoryController::class, 'deleteImage'])->whereNumber('id');
});
