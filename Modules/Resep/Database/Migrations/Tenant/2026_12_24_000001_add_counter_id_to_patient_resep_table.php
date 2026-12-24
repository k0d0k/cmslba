<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah kolom `counter_id` pada tabel Resep Pasien (database mitra / tenant).
 *
 * Menghubungkan resep ke tiket/antrian resep (patient_resep_counter.id) sehingga
 * nomor antrian resep (no_urut, format RES-yyyymmdd-nnn) dapat ditampilkan pada
 * daftar resep.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patient_resep', function (Blueprint $table) {
            // Relasi ke patient_resep_counter.id (nomor antrian resep).
            $table->unsignedBigInteger('counter_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('patient_resep', function (Blueprint $table) {
            $table->dropColumn('counter_id');
        });
    }
};
