<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel Resep Pasien (database mitra / tenant).
 *
 * Mengikuti alur kerja: Pelanggan/Pasien → Appointments → (Assessment →
 * Konsultasi → Pemeriksaan LBA) → Resep. Menyimpan relasi ke pelanggans.id,
 * appointments.id, dan brands.id (database pusat).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_resep_detail', function (Blueprint $table) {
            $table->id();
            // Relasi ke tabel pelanggans (database mitra).
            $table->unsignedBigInteger('resep_id')->nullable()->index();
           
            $table->string('waktu_minum')->nullable();
            $table->string('dosis')->nullable();
            $table->string('saat_minum')->nullable();
            $table->string('note')->nullable();
           
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_resep_detail');
    }
};
