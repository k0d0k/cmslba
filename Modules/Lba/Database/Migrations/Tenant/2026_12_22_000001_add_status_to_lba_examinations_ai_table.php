<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lba_examinations_ai', function (Blueprint $table) {
            // Status hasil analisis AI: 'active' dipakai pada laporan/review,
            // 'inactive' hanya tersimpan sebagai riwayat.
            $table->string('status')->default('inactive')->after('requested_by')->index();
        });
    }

    public function down(): void
    {
        Schema::table('lba_examinations_ai', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
