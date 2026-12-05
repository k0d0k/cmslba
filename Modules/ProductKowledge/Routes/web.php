<?php

use Illuminate\Support\Facades\Route;
use Modules\ProductKowledge\Http\Controllers\ProductKowledgeController;

/*
|--------------------------------------------------------------------------
| Routes modul ProductKowledge (hasil CRUD Generator)
|--------------------------------------------------------------------------
| Didaftarkan sendiri oleh modul melalui ProductKowledgeServiceProvider sehingga
| bersifat mandiri. Nama route mengikuti konvensi inti: admin.product_kowledges.*
*/

Route::middleware(['web', 'auth', 'tenant'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        $controller = ProductKowledgeController::class;

        Route::get('product_kowledges', [$controller, 'index'])->name('product_kowledges.index');
        Route::get('product_kowledges/data', [$controller, 'data'])->name('product_kowledges.data');
        Route::get('product_kowledges/faq', [$controller, 'faq'])->name('product_kowledges.faq');
        Route::get('product_kowledges/create', [$controller, 'create'])->name('product_kowledges.create');
        Route::post('product_kowledges', [$controller, 'store'])->name('product_kowledges.store');
        Route::get('product_kowledges/{slug}/edit', [$controller, 'edit'])->name('product_kowledges.edit');
        Route::put('product_kowledges/{slug}', [$controller, 'update'])->name('product_kowledges.update');
        Route::delete('product_kowledges/{slug}', [$controller, 'destroy'])->name('product_kowledges.destroy');
    });