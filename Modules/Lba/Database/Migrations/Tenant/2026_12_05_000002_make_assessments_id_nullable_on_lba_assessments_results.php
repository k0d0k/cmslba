<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * assessments_id boleh kosong: hasil indikator tetap terikat pada
     * examinations_id, asesmen hanya bersifat opsional pada form.
     */
    public function up(): void
    {
        Schema::table('lba_assessments_results', function (Blueprint $table) {
            $table->char('assessments_id', 26)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('lba_assessments_results', function (Blueprint $table) {
            $table->char('assessments_id', 26)->nullable(false)->change();
        });
    }
};
