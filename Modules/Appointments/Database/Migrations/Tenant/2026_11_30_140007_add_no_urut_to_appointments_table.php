<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom `no_urut` pada tabel appointments. Diisi otomatis saat
 * status janji temu menjadi "Hadir" dengan format `yymmdd-nnn` (mis. 261130-001),
 * nomor urut kembali ke 1 setiap hari.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('appointments', 'no_urut')) {
            return;
        }

        Schema::table('appointments', function (Blueprint $table) {
            $table->string('no_urut')->nullable()->index()->after('status_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('appointments', 'no_urut')) {
            return;
        }

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('no_urut');
        });
    }
};
