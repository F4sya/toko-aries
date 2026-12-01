<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::middleware(['auth'])->group(function () {
    Route::view('dashboard', 'dashboard')
        ->middleware(['verified', 'role:admin|kasir'])
        ->name('dashboard');

    Route::view('profile', 'profile')
        ->name('profile');

    Route::middleware('role:admin')->group(function () {
        Route::view('products', 'placeholder', ['title' => 'Produk'])
            ->name('products.index');

        Route::view('categories', 'placeholder', ['title' => 'Kategori'])
            ->name('categories.index');

        Route::view('reports', 'placeholder', ['title' => 'Laporan'])
            ->name('reports.index');
    });

    Route::middleware('role:admin|kasir')->group(function () {
        Route::view('cashier', 'placeholder', ['title' => 'Kasir'])
            ->name('cashier.index');
    });
});

require __DIR__.'/auth.php';
