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
        Route::get('pos/receipt/{header}', [$controller, 'receipt'])->name('pos.receipt');

        // Template bukti transaksi (struk printer termal).
        $controller = \Modules\Commerce\Http\Controllers\ReceiptTemplateController::class;
        Route::get('receipt_template', [$controller, 'edit'])->name('receipt_template.index');
        Route::put('receipt_template', [$controller, 'update'])->name('receipt_template.update');

        // Produk.
        $controller = \Modules\Commerce\Http\Controllers\ProductController::class;
        Route::get('products', [$controller, 'index'])->name('products.index');
        Route::get('products/data', [$controller, 'data'])->name('products.data');
        Route::get('products/create', [$controller, 'create'])->name('products.create');
        Route::post('products', [$controller, 'store'])->name('products.store');
        Route::get('products/{slug}/edit', [$controller, 'edit'])->name('products.edit');
        Route::put('products/{slug}', [$controller, 'update'])->name('products.update');
        Route::delete('products/{slug}', [$controller, 'destroy'])->name('products.destroy');

        // Pembelian (header).
        $controller = \Modules\Commerce\Http\Controllers\BuyingController::class;
        Route::post('buyings/supplier', [$controller, 'storeSupplier'])->name('buyings.supplier');
        Route::post('buyings/storage', [$controller, 'storeStorage'])->name('buyings.storage');
        Route::get('buyings', [$controller, 'index'])->name('buyings.index');
        Route::get('buyings/data', [$controller, 'data'])->name('buyings.data');
        Route::get('buyings/create', [$controller, 'create'])->name('buyings.create');
        Route::post('buyings', [$controller, 'store'])->name('buyings.store');
        Route::get('buyings/{slug}/view', [$controller, 'show'])->name('buyings.show');
        Route::get('buyings/{slug}/edit', [$controller, 'edit'])->name('buyings.edit');
        Route::put('buyings/{slug}', [$controller, 'update'])->name('buyings.update');
        Route::delete('buyings/{slug}', [$controller, 'destroy'])->name('buyings.destroy');

        // Penjualan (header).
        $controller = \Modules\Commerce\Http\Controllers\SellingController::class;
        Route::get('sellings', [$controller, 'index'])->name('sellings.index');
        Route::get('sellings/data', [$controller, 'data'])->name('sellings.data');
        Route::get('sellings/create', [$controller, 'create'])->name('sellings.create');
        Route::post('sellings', [$controller, 'store'])->name('sellings.store');
        Route::get('sellings/{slug}/view', [$controller, 'show'])->name('sellings.show');
        Route::get('sellings/{slug}/edit', [$controller, 'edit'])->name('sellings.edit');
        Route::put('sellings/{slug}', [$controller, 'update'])->name('sellings.update');
        Route::delete('sellings/{slug}', [$controller, 'destroy'])->name('sellings.destroy');

        // Retur barang (header).
        $controller = \Modules\Commerce\Http\Controllers\ReturnController::class;
        Route::get('returns', [$controller, 'index'])->name('returns.index');
        Route::get('returns/data', [$controller, 'data'])->name('returns.data');
        Route::get('returns/create', [$controller, 'create'])->name('returns.create');
        Route::post('returns', [$controller, 'store'])->name('returns.store');
        Route::get('returns/{slug}/view', [$controller, 'show'])->name('returns.show');
        Route::get('returns/{slug}/edit', [$controller, 'edit'])->name('returns.edit');
        Route::put('returns/{slug}', [$controller, 'update'])->name('returns.update');
        Route::delete('returns/{slug}', [$controller, 'destroy'])->name('returns.destroy');

        // Laporan Commerce.
        $controller = \Modules\Commerce\Http\Controllers\ReportController::class;
        Route::get('reports/buying', [$controller, 'buyingReport'])->name('reports.buying');
        Route::get('reports/selling', [$controller, 'sellingReport'])->name('reports.selling');
        Route::get('reports/profit-loss', [$controller, 'profitLossReport'])->name('reports.profit_loss');
        Route::get('reports/return', [$controller, 'returnReport'])->name('reports.return');
        Route::get('reports/best-selling', [$controller, 'bestSellingReport'])->name('reports.best_selling');
        Route::get('reports/low-stock', [$controller, 'lowStockReport'])->name('reports.low_stock');
        Route::get('reports/expired', [$controller, 'expiredReport'])->name('reports.expired');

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

        // Mutasi stok (baca-saja + penyesuaian manual).
        $controller = \Modules\Commerce\Http\Controllers\StockMovementController::class;
        Route::get('stock_movements', [$controller, 'index'])->name('stock_movements.index');
        Route::get('stock_movements/data', [$controller, 'data'])->name('stock_movements.data');
        Route::get('stock_movements/create', [$controller, 'create'])->name('stock_movements.create');
        Route::post('stock_movements', [$controller, 'store'])->name('stock_movements.store');
    });
