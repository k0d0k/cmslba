<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes modul Consultation
|--------------------------------------------------------------------------
| Route didaftarkan sendiri oleh modul (bukan generator menu di
| AppServiceProvider) sehingga modul bersifat mandiri. Nama route tetap
| mengikuti konvensi inti: admin.consultations.*
|
| Menu Konsultasi menampilkan janji temu berjenis layanan "Konsultasi" dan
| menyediakan tombol "Mulai Konsultasi" untuk mencatat sesi konsultasi.
*/

Route::middleware(['web', 'auth', 'tenant'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        $controller = \Modules\Consultation\Http\Controllers\ConsultationController::class;

        Route::get('consultations', [$controller, 'index'])->name('consultations.index');
        Route::get('consultations/report', [\Modules\Consultation\Http\Controllers\ConsultationReportController::class, 'report'])->name('consultations.report');
        Route::get('consultations/data', [$controller, 'data'])->name('consultations.data');
        Route::get('consultations/start/{appointment}', [$controller, 'start'])->name('consultations.start');
        Route::post('consultations/begin/{appointment}', [$controller, 'beginSession'])->name('consultations.begin');
        Route::post('consultations/start-patient/{patient}', [$controller, 'beginForPatient'])->name('consultations.begin_patient');
        Route::get('consultations/{consultation}/review', [$controller, 'review'])->name('consultations.review');
        Route::post('consultations', [$controller, 'store'])->name('consultations.store');
    });
