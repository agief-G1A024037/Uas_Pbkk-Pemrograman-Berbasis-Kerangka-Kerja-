<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MovementController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RestockController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/dasbor', DashboardController::class)->name('dashboard');
    Route::get('/isi-ulang', RestockController::class)->name('restock.index');
    Route::get('/mutasi', [MovementController::class, 'create'])->name('movements.create');
    Route::post('/mutasi', [MovementController::class, 'store'])->name('movements.store');
    Route::get('/riwayat', [MovementController::class, 'index'])->name('movements.index');
    Route::get('/riwayat/{movement}', [MovementController::class, 'show'])->whereNumber('movement')->name('movements.show');

    Route::middleware('can:manage-inventory')->group(function () {
        Route::get('/kategori', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
        Route::match(['put', 'patch'], '/kategori/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/produk/arsip', [ProductController::class, 'archive'])->name('products.archive');
        Route::get('/produk/tambah', [ProductController::class, 'create'])->name('products.create');
        Route::post('/produk', [ProductController::class, 'store'])->name('products.store');
        Route::get('/produk/{product}/ubah', [ProductController::class, 'edit'])->name('products.edit');
        Route::match(['put', 'patch'], '/produk/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/produk/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::patch('/produk/{product}/pulihkan', [ProductController::class, 'restore'])->withTrashed()->name('products.restore');
    });

    Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
    Route::get('/produk/{product}', [ProductController::class, 'show'])->withTrashed()->whereNumber('product')->name('products.show');
});
