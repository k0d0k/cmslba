<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah kolom `satuan` pada patient_resep_detail (database mitra).
 *
 * Satuan obat (mis. sachet, tetes). Bersifat idempoten agar aman dijalankan
 * pada database baru maupun lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('patient_resep_detail') || Schema::hasColumn('patient_resep_detail', 'satuan')) {
            return;
        }

        Schema::table('patient_resep_detail', function (Blueprint $table) {
            $table->string('satuan')->nullable()->after('dosis');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('patient_resep_detail', 'satuan')) {
            return;
        }

        Schema::table('patient_resep_detail', function (Blueprint $table) {
            $table->dropColumn('satuan');
        });
    }
};
