<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom `events_id` pada tabel appointments untuk database mitra
 * yang sudah lebih dulu dibuat (relasi ke tabel events).
 * Idempotent: aman dijalankan pada database baru maupun lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            if (! Schema::hasColumn('appointments', 'events_id')) {
                $table->unsignedBigInteger('events_id')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            if (Schema::hasColumn('appointments', 'events_id')) {
                $table->dropColumn('events_id');
            }
        });
    }
};
