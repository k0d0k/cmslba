<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes modul Commerce (e-commerce)
|--------------------------------------------------------------------------
| Route didaftarkan sendiri oleh modul (bukan generator menu di
| AppServiceProvider) sehingga modul bersifat mandiri. Nama route tetap
| mengikuti konvensi inti: admin.<key>.*
*/

Route::middleware(['web', 'auth', 'tenant'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Kasir / POS.
        $controller = \Modules\Commerce\Http\Controllers\PosController::class;
        Route::get('pos', [$controller, 'index'])->name('pos.index');
        Route::get('pos/products', [$controller, 'products'])->name('pos.products');
        Route::post('pos/checkout', [$controller, 'checkout'])->name('pos.checkout');

        // Produk.
        $controller = \Modules\Commerce\Http\Controllers\ProductController::class;
        Route::get('products', [$controller, 'index'])->name('products.index');
        Route::get('products/data', [$controller, 'data'])->name('products.data');
        Route::get('products/create', [$controller, 'create'])->name('products.create');
        Route::post('products', [$controller, 'store'])->name('products.store');
        Route::get('products/{slug}/edit', [$controller, 'edit'])->name('products.edit');
        Route::put('products/{slug}', [$controller, 'update'])->name('products.update');
        Route::delete('products/{slug}', [$controller, 'destroy'])->name('products.destroy');

        // Gambar produk.
        $controller = \Modules\Commerce\Http\Controllers\ProductImageController::class;
        Route::get('product_images', [$controller, 'index'])->name('product_images.index');
        Route::get('product_images/data', [$controller, 'data'])->name('product_images.data');
        Route::get('product_images/create', [$controller, 'create'])->name('product_images.create');
        Route::post('product_images', [$controller, 'store'])->name('product_images.store');
        Route::get('product_images/{slug}/edit', [$controller, 'edit'])->name('product_images.edit');
        Route::put('product_images/{slug}', [$controller, 'update'])->name('product_images.update');
        Route::delete('product_images/{slug}', [$controller, 'destroy'])->name('product_images.destroy');

        // Pembelian (header).
        $controller = \Modules\Commerce\Http\Controllers\BuyingController::class;
        Route::get('buyings', [$controller, 'index'])->name('buyings.index');
        Route::get('buyings/data', [$controller, 'data'])->name('buyings.data');
        Route::get('buyings/create', [$controller, 'create'])->name('buyings.create');
        Route::post('buyings', [$controller, 'store'])->name('buyings.store');
        Route::get('buyings/{slug}/edit', [$controller, 'edit'])->name('buyings.edit');
        Route::put('buyings/{slug}', [$controller, 'update'])->name('buyings.update');
        Route::delete('buyings/{slug}', [$controller, 'destroy'])->name('buyings.destroy');

        // Penjualan (header).
        $controller = \Modules\Commerce\Http\Controllers\SellingController::class;
        Route::get('sellings', [$controller, 'index'])->name('sellings.index');
        Route::get('sellings/data', [$controller, 'data'])->name('sellings.data');
        Route::get('sellings/create', [$controller, 'create'])->name('sellings.create');
        Route::post('sellings', [$controller, 'store'])->name('sellings.store');
        Route::get('sellings/{slug}/edit', [$controller, 'edit'])->name('sellings.edit');
        Route::put('sellings/{slug}', [$controller, 'update'])->name('sellings.update');
        Route::delete('sellings/{slug}', [$controller, 'destroy'])->name('sellings.destroy');

        // Batch stok.
        $controller = \Modules\Commerce\Http\Controllers\StockBatchController::class;
        Route::get('stock_batches', [$controller, 'index'])->name('stock_batches.index');
        Route::get('stock_batches/data', [$controller, 'data'])->name('stock_batches.data');
        Route::get('stock_batches/create', [$controller, 'create'])->name('stock_batches.create');
        Route::post('stock_batches', [$controller, 'store'])->name('stock_batches.store');
        Route::get('stock_batches/{slug}/edit', [$controller, 'edit'])->name('stock_batches.edit');
        Route::put('stock_batches/{slug}', [$controller, 'update'])->name('stock_batches.update');
        Route::delete('stock_batches/{slug}', [$controller, 'destroy'])->name('stock_batches.destroy');

        // FIFO penjualan (baca-saja).
        $controller = \Modules\Commerce\Http\Controllers\SellingFifoController::class;
        Route::get('selling_fifo', [$controller, 'index'])->name('selling_fifo.index');
        Route::get('selling_fifo/data', [$controller, 'data'])->name('selling_fifo.data');

        // Mutasi stok (baca-saja).
        $controller = \Modules\Commerce\Http\Controllers\StockMovementController::class;
        Route::get('stock_movements', [$controller, 'index'])->name('stock_movements.index');
        Route::get('stock_movements/data', [$controller, 'data'])->name('stock_movements.data');
    });
