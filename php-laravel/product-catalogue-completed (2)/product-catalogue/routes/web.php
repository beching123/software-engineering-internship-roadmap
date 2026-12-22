<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Public\ProductController as PublicProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public storefront - anyone can visit
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicProductController::class, 'home'])->name('home');
Route::get('/products', [PublicProductController::class, 'index'])->name('products.index');
Route::get('/products/{id}', [PublicProductController::class, 'show'])
    ->whereNumber('id')
    ->name('products.show');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
| "guest" = only people who are NOT signed in may see the login form.
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    // throttle:6,1 = at most 6 attempts per minute from one visitor (stops code guessing).
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('register.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Admin panel - the "auth" middleware sends visitors who are not signed in
| to the login page, so every route below is protected.
|--------------------------------------------------------------------------
| Route::resource() creates index/create/store/edit/update/destroy routes.
| Deleting uses the DELETE method (sent by a form with @method('DELETE')),
| which is protected by the CSRF token like every other POST form.
*/
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::resource('products', AdminProductController::class)
        ->except('show')
        ->whereNumber('product');

    Route::resource('categories', AdminCategoryController::class)
        ->except('show')
        ->whereNumber('category');
});
