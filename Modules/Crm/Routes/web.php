<?php

use Illuminate\Support\Facades\Route;
use Modules\Crm\Http\Controllers\CrmController;

/*
|--------------------------------------------------------------------------
| Routes modul CRM
|--------------------------------------------------------------------------
| Route didaftarkan sendiri oleh modul sehingga bersifat mandiri. Nama route
| mengikuti konvensi inti: admin.crm.*
*/

Route::middleware(['web', 'auth', 'tenant'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        $crm = CrmController::class;

        // 1. Ulang Tahun Pasien (per bulan, filter mitra/cabang/bulan).
        Route::get('crm/ulang-tahun', [$crm, 'birthday'])->name('crm.birthday.index');
        Route::get('crm/ulang-tahun/data', [$crm, 'birthdayData'])->name('crm.birthday.data');

        // 2. Reminder Janji Temu (H-1, dapat disetting pada template).
        Route::get('crm/reminder-janji-temu', [$crm, 'appointment'])->name('crm.appointment.index');
        Route::get('crm/reminder-janji-temu/data', [$crm, 'appointmentData'])->name('crm.appointment.data');

        // 3. Reminder Minum Obat (resep diserahkan, H+1).
        Route::get('crm/reminder-minum-obat', [$crm, 'medication'])->name('crm.medication.index');
        Route::get('crm/reminder-minum-obat/data', [$crm, 'medicationData'])->name('crm.medication.data');

        // 4. Reminder Obat Habis (resep diserahkan, H-30 sebelum obat habis).
        Route::get('crm/reminder-obat-habis', [$crm, 'medicationOut'])->name('crm.medication_out.index');
        Route::get('crm/reminder-obat-habis/data', [$crm, 'medicationOutData'])->name('crm.medication_out.data');

        // Template teks (3 bahasa) & interval waktu.
        Route::get('crm/template', [$crm, 'template'])->name('crm.template.index');
        Route::put('crm/template', [$crm, 'templateUpdate'])->name('crm.template.update');
    });
