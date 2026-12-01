<?php

use App\Http\Controllers\MidtransNotificationController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::view('/', 'welcome');

Route::post('payments/midtrans/notification', MidtransNotificationController::class)
    ->name('midtrans.notification');

Route::middleware(['auth'])->group(function () {
    Route::view('dashboard', 'dashboard')
        ->middleware(['verified', 'role:admin|kasir'])
        ->name('dashboard');

    Route::view('profile', 'profile')
        ->name('profile');

    Route::middleware('role:admin')->group(function () {
        Volt::route('products', 'pages.products')
            ->name('products.index');

        Volt::route('categories', 'pages.categories')
            ->name('categories.index');

        Route::view('reports', 'placeholder', ['title' => 'Laporan'])
            ->name('reports.index');
    });

    Route::middleware('role:admin|kasir')->group(function () {
        Volt::route('cashier', 'pages.cashier')
            ->name('cashier.index');
    });
});

require __DIR__.'/auth.php';
