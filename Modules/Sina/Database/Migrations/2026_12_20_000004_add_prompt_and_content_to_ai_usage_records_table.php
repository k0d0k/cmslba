<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan `prompt` (pertanyaan pengguna) dan `content` (jawaban SINA) pada
 * riwayat pemakaian kredit SINA AI, agar percakapan dapat ditampilkan kembali
 * sebagai historikal pada halaman chat per pasien.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_usage_records', function (Blueprint $table) {
            if (! Schema::hasColumn('ai_usage_records', 'prompt')) {
                $table->text('prompt')->nullable()->after('cabang_id');
            }
            if (! Schema::hasColumn('ai_usage_records', 'content')) {
                $table->longText('content')->nullable()->after('prompt');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ai_usage_records', function (Blueprint $table) {
            if (Schema::hasColumn('ai_usage_records', 'content')) {
                $table->dropColumn('content');
            }
            if (Schema::hasColumn('ai_usage_records', 'prompt')) {
                $table->dropColumn('prompt');
            }
        });
    }
};
