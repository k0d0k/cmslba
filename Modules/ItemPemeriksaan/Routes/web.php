<?php

use Illuminate\Support\Facades\Route;
use Modules\ItemPemeriksaan\Http\Controllers\ItemPemeriksaanController;

/*
|--------------------------------------------------------------------------
| Routes modul ItemPemeriksaan (hasil CRUD Generator)
|--------------------------------------------------------------------------
| Didaftarkan sendiri oleh modul melalui ItemPemeriksaanServiceProvider sehingga
| bersifat mandiri. Nama route mengikuti konvensi inti: admin.item_pemeriksaans.*
*/

Route::middleware(['web', 'auth', 'tenant'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        $controller = ItemPemeriksaanController::class;

        Route::get('item_pemeriksaans', [$controller, 'index'])->name('item_pemeriksaans.index');
        Route::get('item_pemeriksaans/data', [$controller, 'data'])->name('item_pemeriksaans.data');
        Route::get('item_pemeriksaans/create', [$controller, 'create'])->name('item_pemeriksaans.create');
        Route::post('item_pemeriksaans', [$controller, 'store'])->name('item_pemeriksaans.store');
        Route::get('item_pemeriksaans/{slug}/edit', [$controller, 'edit'])->name('item_pemeriksaans.edit');
        Route::put('item_pemeriksaans/{slug}', [$controller, 'update'])->name('item_pemeriksaans.update');
        Route::delete('item_pemeriksaans/{slug}', [$controller, 'destroy'])->name('item_pemeriksaans.destroy');
    });