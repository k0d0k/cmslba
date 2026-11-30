<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom `no_urut` pada `lba_examinations`.
 * Format: lba-yymmdd-nnn (mis. lba-261130-001), direset setiap hari.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('lba_examinations', 'no_urut')) {
            Schema::table('lba_examinations', function (Blueprint $table) {
                $table->string('no_urut')->nullable()->index()->after('appointment_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('lba_examinations', 'no_urut')) {
            Schema::table('lba_examinations', function (Blueprint $table) {
                $table->dropColumn('no_urut');
            });
        }
    }
};
