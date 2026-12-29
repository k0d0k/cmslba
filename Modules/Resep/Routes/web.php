<?php

use Illuminate\Support\Facades\Route;
use Modules\Resep\Http\Controllers\RekamMedisController;
use Modules\Resep\Http\Controllers\ResepController;
use Modules\Resep\Http\Controllers\ResepQueueController;
use Modules\Resep\Http\Controllers\ResepTemplateController;

/*
|--------------------------------------------------------------------------
| Routes modul Resep
|--------------------------------------------------------------------------
| Route didaftarkan sendiri oleh modul sehingga bersifat mandiri. Nama route
| tetap mengikuti konvensi inti: admin.resep.* dan admin.resep_queue.*
*/

Route::middleware(['web', 'auth', 'tenant'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        $controller = ResepController::class;
        $queue = ResepQueueController::class;
        $template = ResepTemplateController::class;
        $rekamMedis = RekamMedisController::class;

        // Antrian Resep (daftar janji temu yang layak diberi resep).
        Route::get('antrian-resep', [$queue, 'index'])->name('resep_queue.index');
        Route::get('antrian-resep/data', [$queue, 'data'])->name('resep_queue.data');

        // Rekam Medis (janji temu yang resep-nya sudah bukan draft / selesai diproses).
        Route::get('rekam-medis', [$rekamMedis, 'index'])->name('rekam_medis.index');
        Route::get('rekam-medis/data', [$rekamMedis, 'data'])->name('rekam_medis.data');
        Route::get('rekam-medis/{resep}/print', [$rekamMedis, 'print'])->name('rekam_medis.print');

        // Template Resep (cetak A4, 3 bahasa) — data di database mitra (tenant).
        Route::get('template-resep', [$template, 'index'])->name('resep_template.index');
        Route::put('template-resep', [$template, 'update'])->name('resep_template.update');

        Route::get('resep', [$controller, 'index'])->name('resep.index');
        Route::get('resep/data', [$controller, 'data'])->name('resep.data');
        Route::get('resep/create', [$controller, 'create'])->name('resep.create');
        Route::post('resep', [$controller, 'store'])->name('resep.store');
        Route::get('resep/{resep}/print', [$controller, 'print'])->name('resep.print');
        Route::get('resep/{resep}/show', [$controller, 'show'])->name('resep.show');
        Route::get('resep/{resep}/history', [$controller, 'history'])->name('resep.history');
        Route::get('resep/{resep}/edit', [$controller, 'edit'])->name('resep.edit');
        Route::post('resep/{resep}/status', [$controller, 'updateStatus'])->name('resep.status');
        Route::put('resep/{resep}', [$controller, 'update'])->name('resep.update');
        Route::delete('resep/{resep}', [$controller, 'destroy'])->name('resep.destroy');
    });
