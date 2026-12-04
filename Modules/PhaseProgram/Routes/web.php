<?php

use Illuminate\Support\Facades\Route;
use Modules\PhaseProgram\Http\Controllers\PhaseProgramController;

/*
|--------------------------------------------------------------------------
| Routes modul PhaseProgram (hasil CRUD Generator)
|--------------------------------------------------------------------------
| Didaftarkan sendiri oleh modul melalui PhaseProgramServiceProvider sehingga
| bersifat mandiri. Nama route mengikuti konvensi inti: admin.phase_programs.*
*/

Route::middleware(['web', 'auth', 'tenant'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        $controller = PhaseProgramController::class;

        Route::get('phase_programs', [$controller, 'index'])->name('phase_programs.index');
        Route::get('phase_programs/data', [$controller, 'data'])->name('phase_programs.data');
        Route::get('phase_programs/create', [$controller, 'create'])->name('phase_programs.create');
        Route::post('phase_programs', [$controller, 'store'])->name('phase_programs.store');
        Route::get('phase_programs/{slug}/edit', [$controller, 'edit'])->name('phase_programs.edit');
        Route::put('phase_programs/{slug}', [$controller, 'update'])->name('phase_programs.update');
        Route::delete('phase_programs/{slug}', [$controller, 'destroy'])->name('phase_programs.destroy');
    });