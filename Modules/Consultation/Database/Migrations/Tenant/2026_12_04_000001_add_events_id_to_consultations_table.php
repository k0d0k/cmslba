<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom `events_id` pada tabel consultations (database mitra)
 * untuk menautkan konsultasi ke agenda/event (tabel events — relasi ke
 * cabangs.id dan mitras.uuid). Idempotent: aman pada database baru maupun lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultations', function (Blueprint $table) {
            if (! Schema::hasColumn('consultations', 'events_id')) {
                $table->unsignedBigInteger('events_id')->nullable()->index()->after('branch_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('consultations', function (Blueprint $table) {
            if (Schema::hasColumn('consultations', 'events_id')) {
                $table->dropColumn('events_id');
            }
        });
    }
};
