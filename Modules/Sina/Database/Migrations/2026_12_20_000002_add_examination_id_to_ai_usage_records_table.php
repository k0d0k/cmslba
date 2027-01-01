<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan `examination_id` pada riwayat pemakaian kredit SINA AI.
 *
 * Dipakai laporan Token SINA AI untuk menelusuri nomor urut janji temu lewat
 * rantai: ai_usage_records.examination_id → lba_examinations_ai.examination_id
 * → lba_examinations.appointment_id → appointments.no_urut. Diisi saat kredit
 * ditagih dari Analisis AI Pemeriksaan LBA; pemakaian lain bernilai null.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('ai_usage_records', 'examination_id')) {
            return;
        }

        Schema::table('ai_usage_records', function (Blueprint $table) {
            $table->char('examination_id', 26)->nullable()->index()->after('patient_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('ai_usage_records', 'examination_id')) {
            return;
        }

        Schema::table('ai_usage_records', function (Blueprint $table) {
            $table->dropIndex(['examination_id']);
            $table->dropColumn('examination_id');
        });
    }
};
