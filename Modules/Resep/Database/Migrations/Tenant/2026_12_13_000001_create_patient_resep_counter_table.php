<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel counter/tiket Resep Pasien (database mitra / tenant).
 *
 * Menyimpan daftar janji temu yang layak masuk antrian resep — yaitu janji
 * temu dengan `appointments.status_id = 3` (Hadir), atau pemeriksaan LBA
 * berstatus Selesai (3), atau konsultasi berstatus Selesai (3) — beserta
 * nomor tiket resep yang diterbitkan otomatis.
 *
 * `no_urut` berformat `RES-yyyymmdd-nnn` (mis. RES-20261213-001), direset tiap
 * hari dan berbeda untuk setiap cabang (`cabang_id`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_resep_counter', function (Blueprint $table) {
            $table->id();

            // Cabang tempat tiket diterbitkan (nomor urut berbeda per cabang).
            $table->unsignedBigInteger('cabang_id')->nullable()->index();
            // Nomor tiket resep otomatis: RES-yyyymmdd-nnn.
            $table->string('no_urut')->nullable()->index();

            // Relasi ke janji temu (appointments.id) & sumber pemeriksaan/konsultasi.
            $table->char('appointments_id', 26)->nullable()->index();
            $table->char('examinations_id', 26)->nullable()->index();
            $table->char('consultations_id', 26)->nullable()->index();
            // Relasi ke pasien (pelanggans) — disimpan sebagai char(26) mengikuti
            // kolom patient_id pada tabel tenant lain (appointments, consultations).
            $table->char('patient_id', 26)->nullable()->index();

            // Pembuat tiket (users.id yang login saat menerbitkan).
            $table->unsignedBigInteger('created_by')->nullable()->index();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_resep_counter');
    }
};
