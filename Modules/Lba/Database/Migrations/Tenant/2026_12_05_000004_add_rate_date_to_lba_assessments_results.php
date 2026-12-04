<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * rate_date: timestamp saat indikator dinilai (klik tombol Nilai).
     * Nullable: null berarti belum dinilai.
     */
    public function up(): void
    {
        Schema::table('lba_assessments_results', function (Blueprint $table) {
            $table->dateTime('rate_date')->nullable()->after('rate_by');
        });
    }

    public function down(): void
    {
        Schema::table('lba_assessments_results', function (Blueprint $table) {
            $table->dropColumn('rate_date');
        });
    }
};
