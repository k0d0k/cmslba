<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan `cabang_id` pada riwayat pemakaian kredit SINA AI.
 *
 * Dipakai laporan Token SINA AI untuk memfilter pemakaian per cabang. Diisi
 * otomatis dari cabang pasien terkait; pemakaian tanpa konteks pasien
 * (mis. konsol) bernilai null sehingga hanya tampil pada filter "Semua Cabang".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('ai_usage_records', 'cabang_id')) {
            return;
        }

        Schema::table('ai_usage_records', function (Blueprint $table) {
            $table->unsignedBigInteger('cabang_id')->nullable()->index()->after('examination_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('ai_usage_records', 'cabang_id')) {
            return;
        }

        Schema::table('ai_usage_records', function (Blueprint $table) {
            $table->dropIndex(['cabang_id']);
            $table->dropColumn('cabang_id');
        });
    }
};
