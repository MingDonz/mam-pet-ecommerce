<?php

use App\Http\Controllers\Api\CatController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role'])->group(function () {
    Route::apiResource('cats', CatController::class)
        ->parameters(['cats' => 'id'])
        ->whereNumber('id');
});
