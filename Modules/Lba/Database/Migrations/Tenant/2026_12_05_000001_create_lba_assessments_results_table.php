<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lba_assessments_results', function (Blueprint $table) {
            $table->char('id', 26)->primary();
            $table->char('assessments_id', 26)->nullable()->index();
            $table->char('examinations_id', 26)->index();
            // item_pemeriksaans berada di database pusat (central), sehingga FK
            // fisik tidak dapat dibuat; cukup indeks untuk pencarian.
            $table->unsignedBigInteger('item_pemeriksaans_id')->nullable()->index();
            $table->string('result')->nullable();
            $table->boolean('rate')->default(0)->comment('1 bila sudah dinilai');
            $table->string('rate_by')->nullable(false)->default('0')->comment('id user yang menilai');
            $table->dateTime('rate_date')->nullable()->comment('waktu saat dinilai');
            $table->text('note')->nullable();
            // staff_user_id mengikuti pola operator_user_id di lba_examinations
            // (string) karena users berada di database pusat.
            $table->string('staff_user_id')->nullable()->index();
            // Satu indikator (item_pemeriksaans) hanya boleh tercatat sekali
            // untuk kombinasi asesmen + pemeriksaan yang sama.
            $table->unique(
                ['assessments_id', 'examinations_id', 'item_pemeriksaans_id'],
                'lba_assessments_results_unique'
            );
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lba_assessments_results');
    }
};
