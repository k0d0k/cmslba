<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom `booking_date` (datetime) pada tabel appointments,
 * diletakkan sebelum `starts_at`. Diisi otomatis dengan tanggal & jam saat
 * janji temu dibuat (booking).
 *
 * Selain itu, `starts_at` & `ends_at` dijadikan nullable karena baru diisi
 * saat konsultasi/pemeriksaan LBA dimulai (bukan saat booking).
 *
 * Idempotent: aman dijalankan pada database baru maupun lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            if (! Schema::hasColumn('appointments', 'booking_date')) {
                $table->timestamp('booking_date')->nullable()->after('staff_user_id');
            }
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('starts_at')->nullable()->change();
            $table->timestamp('ends_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('appointments', 'booking_date')) {
            Schema::table('appointments', function (Blueprint $table) {
                $table->dropColumn('booking_date');
            });
        }
    }
};
