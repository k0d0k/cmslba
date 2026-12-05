<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patient_resep', function (Blueprint $table) {
            // Hapus baris $table->id(); dan sisakan dropColumn saja
            $table->dropColumn(['brand_id', 'waktu_minum', 'dosis']);
        });
    }

    public function down(): void
    {
        // Gunakan Schema::table untuk mengembalikan kolom jika dilakukan rollback
        Schema::table('patient_resep', function (Blueprint $table) {
            $table->unsignedBigInteger('brand_id')->nullable()->index();
            $table->string('waktu_minum')->nullable();
            $table->string('dosis')->nullable();
        });
    }
};
