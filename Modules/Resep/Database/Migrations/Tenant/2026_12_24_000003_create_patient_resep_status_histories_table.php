<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat perubahan status resep (audit), meniru pola tabel
 * `appointment_status_histories`. Karena status resep disimpan sebagai string
 * (draft/ready/dispensed/cancelled), kolom from_status/to_status juga string.
 *
 * `changed_by` mengacu ke users.id (database pusat).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_resep_status_histories', function (Blueprint $table) {
            $table->char('id', 26)->primary();
            $table->unsignedBigInteger('patient_resep_id')->index();
            $table->string('from_status')->nullable();
            $table->string('to_status')->nullable();
            $table->unsignedBigInteger('changed_by')->nullable()->index();
            $table->text('note')->nullable();
            $table->timestamp('changed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_resep_status_histories');
    }
};
