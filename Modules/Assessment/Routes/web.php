<?php

use Illuminate\Support\Facades\Route;
use Modules\Assessment\Http\Controllers\AssessmentController;

Route::middleware(['web', 'auth', 'tenant'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        $controller = AssessmentController::class;

        Route::get('assessments', [$controller, 'index'])->name('assessments.index');
        Route::get('assessments/data', [$controller, 'data'])->name('assessments.data');
        Route::get('assessments/create', [$controller, 'create'])->name('assessments.create');
        Route::post('assessments', [$controller, 'store'])->name('assessments.store');
        Route::post('assessments/microscope', [$controller, 'microscope'])->name('assessments.microscope');
        Route::get('assessments/microscope/images', [$controller, 'microscopeImages'])->name('assessments.microscope.images');
        Route::get('assessments/templates', [$controller, 'templates'])->name('assessments.templates');
        Route::get('assessments/templates/create', [$controller, 'createTemplate'])->name('assessments.templates.create');
        Route::post('assessments/templates', [$controller, 'storeTemplate'])->name('assessments.templates.store');
        Route::get('assessments/templates/{template}/edit', [$controller, 'editTemplate'])->name('assessments.templates.edit');
        Route::put('assessments/templates/{template}', [$controller, 'updateTemplate'])->name('assessments.templates.update');
        Route::get('assessments/{assessment}/edit', [$controller, 'edit'])->name('assessments.edit');
        Route::get('assessments/{assessment}/print', [$controller, 'print'])->name('assessments.print');
        Route::put('assessments/{assessment}', [$controller, 'update'])->name('assessments.update');
        Route::get('assessments/{assessment}', [$controller, 'show'])->name('assessments.show');
    });
