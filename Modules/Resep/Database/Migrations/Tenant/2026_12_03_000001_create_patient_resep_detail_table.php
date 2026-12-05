<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rincian obat pada resep pasien (database mitra / tenant).
 *
 * Satu resep (patient_resep) dapat memuat banyak obat. Setiap baris menyimpan
 * brand (brands.id pada database pusat), waktu minum, saat minum, dosis, dan
 * catatan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_resep_detail', function (Blueprint $table) {
            $table->id();
            // Relasi ke tabel patient_resep (database mitra).
            $table->unsignedBigInteger('resep_id')->nullable()->index();
            // Relasi ke tabel brands (database pusat).
            $table->unsignedBigInteger('brand_id')->nullable()->index();

            $table->string('waktu_minum')->nullable();
            $table->string('saat_minum')->nullable();
            $table->string('dosis')->nullable();
            $table->text('note')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_resep_detail');
    }
};
