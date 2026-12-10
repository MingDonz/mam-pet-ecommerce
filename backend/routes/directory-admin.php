<?php

use App\Http\Controllers\Admin\DirectoryController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [DirectoryController::class, 'dashboard']);
Route::get('/shops', [DirectoryController::class, 'shops']);
Route::get('/users', [DirectoryController::class, 'users']);
Route::post('/shops/{shop}/{action}', [DirectoryController::class, 'moderate'])->whereIn('action', ['approve', 'reject', 'suspend']);
Route::post('/users/{user}/{action}', [DirectoryController::class, 'account'])->whereIn('action', ['ban', 'unban']);
