<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * rate: 1 bila indikator sudah dinilai, default 0.
     * rate_by: id user yang menilai (default '0' = belum dinilai oleh siapapun).
     */
    public function up(): void
    {
        Schema::table('lba_assessments_results', function (Blueprint $table) {
            $table->boolean('rate')->default(0)->after('result');
            $table->string('rate_by')->nullable(false)->default('0')->after('rate');
        });
    }

    public function down(): void
    {
        Schema::table('lba_assessments_results', function (Blueprint $table) {
            $table->dropColumn(['rate', 'rate_by']);
        });
    }
};
