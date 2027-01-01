<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan `patient_id` pada riwayat pemakaian kredit SINA AI.
 *
 * Dipakai laporan Token SINA AI untuk menampilkan nomor & nama pasien pada
 * kolom Referensi (diisi saat pemakaian tercatat dari chat per pasien atau
 * analisis AI Pemeriksaan LBA). Bersifat opsional — pemakaian lama/konsol
 * tanpa konteks pasien tetap bernilai null.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('ai_usage_records', 'patient_id')) {
            return;
        }

        Schema::table('ai_usage_records', function (Blueprint $table) {
            $table->char('patient_id', 26)->nullable()->index()->after('wallet_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('ai_usage_records', 'patient_id')) {
            return;
        }

        Schema::table('ai_usage_records', function (Blueprint $table) {
            $table->dropIndex(['patient_id']);
            $table->dropColumn('patient_id');
        });
    }
};
