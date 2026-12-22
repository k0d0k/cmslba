<?php

use Illuminate\Support\Facades\Route;
use Modules\Lba\Http\Controllers\LbaAssessmentController;
use Modules\Lba\Http\Controllers\LbaExaminationController;
use Modules\Lba\Http\Controllers\LbaImageController;
use Modules\Lba\Http\Controllers\LbaReportVersionController;
use Modules\Lba\Http\Controllers\LbaReviewController;

/*
|--------------------------------------------------------------------------
| Routes modul Lba
|--------------------------------------------------------------------------
| Route didaftarkan sendiri oleh modul (bukan generator menu di
| AppServiceProvider) sehingga modul bersifat mandiri. Nama route tetap
| mengikuti konvensi inti: admin.<key>.*
*/

Route::middleware(['web', 'auth', 'tenant'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Pemeriksaan LBA — alur pemeriksaan berbasis janji temu (jenis layanan Pemeriksaan LBA).
        $examination = LbaExaminationController::class;
        Route::get('lba_examinations', [$examination, 'index'])->name('lba_examinations.index');
        Route::get('lba_examinations/data', [$examination, 'data'])->name('lba_examinations.data');
        Route::get('lba_examinations/create', [$examination, 'create'])->name('lba_examinations.create');
        Route::get('lba_examinations/start/{appointment}', [$examination, 'start'])->name('lba_examinations.start');
        Route::get('lba_examinations/{examination}/result', [$examination, 'result'])->name('lba_examinations.result');
        Route::post('lba_examinations/begin/{appointment}', [$examination, 'beginSession'])->name('lba_examinations.begin');
        Route::post('lba_examinations/start-patient/{patient}', [$examination, 'beginForPatient'])->name('lba_examinations.begin_patient');
        Route::post('lba_examinations', [$examination, 'store'])->name('lba_examinations.store');

        // Penilaian LBA — daftar pemeriksaan & halaman penilaian.
        $assessment = LbaAssessmentController::class;
        Route::get('lba_assessments', [$assessment, 'index'])->name('lba_assessments.index');
        Route::get('lba_assessments/data', [$assessment, 'data'])->name('lba_assessments.data');

        // Ruang Kerja Mikroskop LBA (dibuka dari tombol "Pemeriksaan" halaman review).
        Route::get('lba_assessments/images/{image}/file', [$assessment, 'imageFile'])->name('lba_assessments.image_file');
        Route::get('lba_assessments/{examination}/workspace', [$assessment, 'workspace'])->name('lba_assessments.workspace');
        Route::post('lba_assessments/{examination}/annotations', [$assessment, 'storeAnnotation'])->name('lba_assessments.annotations.store');
        Route::put('lba_assessments/{examination}/annotations/{annotation}', [$assessment, 'updateAnnotation'])->name('lba_assessments.annotations.update');
        Route::delete('lba_assessments/{examination}/annotations/{annotation}', [$assessment, 'destroyAnnotation'])->name('lba_assessments.annotations.destroy');
        Route::post('lba_assessments/{examination}/images', [$assessment, 'storeImage'])->name('lba_assessments.images.store');
        Route::post('lba_assessments/{examination}/observation', [$assessment, 'saveObservation'])->name('lba_assessments.observation.save');
        Route::post('lba_assessments/{examination}/sample', [$assessment, 'saveSample'])->name('lba_assessments.sample.save');
        Route::post('lba_assessments/{examination}/results', [$assessment, 'saveResult'])->name('lba_assessments.results.store');
        Route::delete('lba_assessments/{examination}/results/{result}', [$assessment, 'destroyResult'])->name('lba_assessments.results.destroy');
        Route::post('lba_assessments/{examination}/results/{result}/rate', [$assessment, 'rateResult'])->name('lba_assessments.results.rate');
        Route::post('lba_assessments/{examination}/program-phase', [$assessment, 'saveProgramPhase'])->name('lba_assessments.program.save');
        // Ubah status pemeriksaan LBA (lba_examinations.status) + audit event.
        Route::post('lba_assessments/{examination}/status', [$assessment, 'saveStatus'])->name('lba_assessments.status.save');
        // Analisis AI (SINA) atas data Observasi Mikroskop + Hasil Asesmen Indikator.
        Route::post('lba_assessments/{examination}/ai/generate', [$assessment, 'generateAiAnalysis'])->name('lba_assessments.ai.generate');
        // Ubah status (aktif/nonaktif) hasil analisis AI pada lba_examinations_ai.
        Route::post('lba_assessments/{examination}/ai/{ai}/status', [$assessment, 'updateAiStatus'])->name('lba_assessments.ai.status');

        Route::get('lba_assessments/{examination}/review', [$assessment, 'review'])->name('lba_assessments.review');
        Route::post('lba_assessments/{examination}/assessment', [$assessment, 'saveAssessment'])->name('lba_assessments.assessment.save');

        $image = LbaImageController::class;
        Route::get('lba_images', [$image, 'index'])->name('lba_images.index');
        Route::get('lba_images/data', [$image, 'data'])->name('lba_images.data');
        Route::get('lba_images/create', [$image, 'create'])->name('lba_images.create');
        Route::post('lba_images', [$image, 'store'])->name('lba_images.store');
        Route::get('lba_images/{slug}/edit', [$image, 'edit'])->name('lba_images.edit');
        Route::put('lba_images/{slug}', [$image, 'update'])->name('lba_images.update');
        Route::delete('lba_images/{slug}', [$image, 'destroy'])->name('lba_images.destroy');

        $reportVersion = LbaReportVersionController::class;
        Route::get('lba_report_versions', [$reportVersion, 'index'])->name('lba_report_versions.index');
        Route::get('lba_report_versions/data', [$reportVersion, 'data'])->name('lba_report_versions.data');
        Route::get('lba_report_versions/create', [$reportVersion, 'create'])->name('lba_report_versions.create');
        Route::post('lba_report_versions', [$reportVersion, 'store'])->name('lba_report_versions.store');
        Route::get('lba_report_versions/{slug}/edit', [$reportVersion, 'edit'])->name('lba_report_versions.edit');
        Route::put('lba_report_versions/{slug}', [$reportVersion, 'update'])->name('lba_report_versions.update');
        Route::delete('lba_report_versions/{slug}', [$reportVersion, 'destroy'])->name('lba_report_versions.destroy');

        $review = LbaReviewController::class;
        Route::get('lba_reviews', [$review, 'index'])->name('lba_reviews.index');
        Route::get('lba_reviews/data', [$review, 'data'])->name('lba_reviews.data');
        Route::get('lba_reviews/create', [$review, 'create'])->name('lba_reviews.create');
        Route::post('lba_reviews', [$review, 'store'])->name('lba_reviews.store');
        Route::get('lba_reviews/{slug}/edit', [$review, 'edit'])->name('lba_reviews.edit');
        Route::put('lba_reviews/{slug}', [$review, 'update'])->name('lba_reviews.update');
        Route::delete('lba_reviews/{slug}', [$review, 'destroy'])->name('lba_reviews.destroy');
    });
