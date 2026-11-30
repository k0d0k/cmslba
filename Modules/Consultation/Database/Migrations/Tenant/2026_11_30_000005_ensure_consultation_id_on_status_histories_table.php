<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Memastikan kolom penghubung riwayat status ke consultations tersedia.
 * Kolom `consultation_id` (relasi ke consultations.id) sudah dibuat pada
 * migrasi create_consultation_status_histories; migrasi ini hanya menjadi
 * jaring aman bila kolom belum ada pada database mitra.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('consultation_status_histories')) {
            return;
        }

        if (! Schema::hasColumn('consultation_status_histories', 'consultation_id')) {
            Schema::table('consultation_status_histories', function (Blueprint $table) {
                $table->char('consultation_id', 26)->index()->after('id');
            });
        }
    }

    public function down(): void
    {
        // Tidak menghapus kolom karena dibuat oleh migrasi lain.
    }
};
