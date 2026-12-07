<?php

use App\Http\Controllers\Web\AdminDashboardController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CartController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\ImpactController;
use App\Http\Controllers\Web\OrderController;
use App\Http\Controllers\Web\PartnerDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/foods/{food}', [HomeController::class, 'show'])->name('foods.show');
Route::get('/restaurants/{partner}', [HomeController::class, 'partnerShow'])->name('partners.show');
Route::get('/impact', [ImpactController::class, 'index'])->name('impact.index');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/foods/{food}/order', [OrderController::class, 'store'])->name('orders.store');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/pay', [OrderController::class, 'pay'])->name('orders.pay');
    Route::post('/orders/{order}/payment-sync', [OrderController::class, 'syncPayment'])->name('orders.payment-sync');
    Route::post('/orders/{order}/review', [OrderController::class, 'storeReview'])->name('orders.review');

    Route::get('/favorites', [OrderController::class, 'favorites'])->name('favorites.index');
    Route::post('/foods/{food}/favorite', [OrderController::class, 'toggleFavorite'])->name('favorites.toggle');

    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/add/{food}', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/cart/{food}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{food}', [CartController::class, 'remove'])->name('cart.remove');
    Route::post('/cart/checkout', [CartController::class, 'checkout'])->name('cart.checkout');
});

Route::middleware(['auth', 'role:PARTNER'])
    ->prefix('partner')
    ->name('partner.')
    ->group(function (): void {
        Route::get('/', [PartnerDashboardController::class, 'index'])->name('dashboard');
        Route::patch('/hours', [PartnerDashboardController::class, 'updateHours'])->name('hours.update');
        Route::patch('/profile', [PartnerDashboardController::class, 'updateProfile'])->name('profile.update');
        Route::post('/foods', [PartnerDashboardController::class, 'storeFood'])->name('foods.store');
        Route::get('/foods/{food}/edit', [PartnerDashboardController::class, 'editFood'])->name('foods.edit');
        Route::put('/foods/{food}', [PartnerDashboardController::class, 'updateFood'])->name('foods.update');
        Route::post('/foods/{food}/reopen', [PartnerDashboardController::class, 'reopenFood'])->name('foods.reopen');
        Route::delete('/foods/{food}', [PartnerDashboardController::class, 'destroyFood'])->name('foods.destroy');
        Route::patch('/orders/{order}/status', [PartnerDashboardController::class, 'updateOrderStatus'])->name('orders.status');
        Route::post('/orders/{order}/pickup', [PartnerDashboardController::class, 'verifyPickup'])->name('orders.pickup');
    });

Route::middleware(['auth', 'role:ADMIN'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::patch('/partners/{partner}/approve', [AdminDashboardController::class, 'approve'])->name('partners.approve');
        Route::patch('/partners/{partner}/reject', [AdminDashboardController::class, 'reject'])->name('partners.reject');
        Route::patch('/partners/{partner}/suspend', [AdminDashboardController::class, 'suspend'])->name('partners.suspend');
        Route::post('/categories', [AdminDashboardController::class, 'storeCategory'])->name('categories.store');
        Route::delete('/categories/{category}', [AdminDashboardController::class, 'destroyCategory'])->name('categories.destroy');
    });
