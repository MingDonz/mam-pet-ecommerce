<?php

use App\Http\Controllers\Admin\DirectoryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

Route::get('/', fn () => view('welcome'));

Route::get('/admin/login', fn () => Auth::check() ? redirect('/admin') : view('admin.login'))->name('login');
Route::post('/admin/login', function (Request $request) {
    $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
    if (! Auth::attempt($credentials + ['role' => 'admin', 'status' => 'active'])) {
        throw ValidationException::withMessages(['email' => 'Thông tin đăng nhập quản trị không hợp lệ.']);
    }
    $request->session()->regenerate();

    return redirect()->intended('/admin');
})->middleware('throttle:10,1');

Route::post('/admin/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth');

Route::prefix('admin')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', [DirectoryController::class, 'dashboard'])->name('admin.dashboard');
    require __DIR__.'/directory-admin.php';
});

Route::prefix('admin')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/categories', function (\App\Http\Controllers\Api\Management\CatalogController $catalog) {
        return view('admin.categories', ['categories' => $catalog->categories()]);
    });
    Route::match(['post', 'put'], '/categories/{id?}', function (Request $request, \App\Http\Controllers\Api\Management\CatalogController $catalog, ?int $id = null) {
        $catalog->saveCategory($request, $id);

        return redirect('/admin/categories')->with('status', 'Đã lưu danh mục.');
    })->whereNumber('id');
    Route::delete('/categories/{id}', function (\App\Http\Controllers\Api\Management\CatalogController $catalog, int $id) {
        $catalog->deleteCategory($id);

        return redirect('/admin/categories')->with('status', 'Đã xóa danh mục.');
    })->whereNumber('id');
});
