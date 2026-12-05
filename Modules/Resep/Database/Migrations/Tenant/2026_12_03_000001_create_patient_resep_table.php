<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel Resep Pasien (database mitra / tenant).
 *
 * Mengikuti alur kerja: Pelanggan/Pasien → Appointments → (Assessment →
 * Konsultasi → Pemeriksaan LBA) → Resep. Menyimpan relasi ke pelanggans.id
 * dan appointments.id (database pusat).
 *
 * Field rincian obat (brand_id, waktu_minum, saat_minum, dosis) dipindahkan
 * ke tabel patient_resep_detail agar satu resep dapat memuat banyak obat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_resep', function (Blueprint $table) {
            $table->id();
            // Relasi ke tabel pelanggans (database mitra).
            $table->unsignedBigInteger('pelanggan_id')->nullable()->index();
            // Relasi ke tabel appointments (id ULID char(26)).
            $table->char('appointment_id', 26)->nullable()->index();
            // Relasi ke tabel brands (database pusat) — lihat patient_resep_detail.
            $table->unsignedBigInteger('brand_id')->nullable()->index();

            $table->text('diagnosis')->nullable();
            $table->string('waktu_minum')->nullable();
            $table->string('dosis')->nullable();
            $table->text('notes')->nullable();

            // Penanda tangan & penyiapan obat.
            $table->string('signed_by')->nullable();
            $table->dateTime('signed_date')->nullable();
            $table->string('dispensing_by')->nullable();
            $table->dateTime('dispensing_date')->nullable();

            $table->string('status')->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_resep');
    }
};
