<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\HomeController;
use App\Http\Controllers\Customer\MenuController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\ProfileController;
use App\Http\Controllers\Soap\SoapConsoleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public pages
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
Route::get('/menu/suggest', [MenuController::class, 'suggest'])->name('menu.suggest');
Route::get('/menu/{foodId}', [MenuController::class, 'show'])->whereNumber('foodId')->name('menu.show');

// SOAP demonstration console (public catalogue operations only)
Route::get('/soap-console', [SoapConsoleController::class, 'index'])->name('soap.console');
Route::post('/soap-console/run', [SoapConsoleController::class, 'run'])->middleware('throttle:60,1')->name('soap.console.run');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1')->name('register.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Customer area (signed-in customers only)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'customer'])->group(function () {
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/items', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/cart/items/{foodId}', [CartController::class, 'update'])->whereNumber('foodId')->name('cart.update');
    Route::delete('/cart/items/{foodId}', [CartController::class, 'destroy'])->whereNumber('foodId')->name('cart.destroy');
    Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');

    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{orderId}', [OrderController::class, 'show'])->whereNumber('orderId')->name('orders.show');
    Route::get('/orders/{orderId}/confirmation', [OrderController::class, 'confirmation'])->whereNumber('orderId')->name('orders.confirmation');
    Route::get('/orders/{orderId}/status', [OrderController::class, 'status'])->whereNumber('orderId')->name('orders.status');
    Route::post('/orders/{orderId}/cancel', [OrderController::class, 'cancel'])->whereNumber('orderId')->name('orders.cancel');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

/*
|--------------------------------------------------------------------------
| Administrator area (role checked on the server by the "admin" middleware)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::redirect('/', '/admin/dashboard');
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/foods', [Admin\FoodController::class, 'index'])->name('foods.index');
    Route::get('/foods/create', [Admin\FoodController::class, 'create'])->name('foods.create');
    Route::post('/foods', [Admin\FoodController::class, 'store'])->name('foods.store');
    Route::get('/foods/{foodId}/edit', [Admin\FoodController::class, 'edit'])->whereNumber('foodId')->name('foods.edit');
    Route::put('/foods/{foodId}', [Admin\FoodController::class, 'update'])->whereNumber('foodId')->name('foods.update');
    Route::patch('/foods/{foodId}/availability', [Admin\FoodController::class, 'toggleAvailability'])->whereNumber('foodId')->name('foods.availability');
    Route::delete('/foods/{foodId}', [Admin\FoodController::class, 'destroy'])->whereNumber('foodId')->name('foods.destroy');

    Route::get('/categories', [Admin\CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{categoryId}', [Admin\CategoryController::class, 'update'])->whereNumber('categoryId')->name('categories.update');
    Route::delete('/categories/{categoryId}', [Admin\CategoryController::class, 'destroy'])->whereNumber('categoryId')->name('categories.destroy');

    Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{orderId}', [Admin\OrderController::class, 'show'])->whereNumber('orderId')->name('orders.show');
    Route::patch('/orders/{orderId}/status', [Admin\OrderController::class, 'updateStatus'])->whereNumber('orderId')->name('orders.status');

    Route::get('/notifications/orders', [Admin\NotificationController::class, 'orders'])->middleware('throttle:120,1')->name('notifications.orders');

    Route::get('/customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
    Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
});
