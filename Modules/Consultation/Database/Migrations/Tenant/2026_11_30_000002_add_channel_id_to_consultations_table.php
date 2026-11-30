<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom channel_id pada tabel consultations yang mengacu ke
 * master consultations_channels (Tatap Muka, Chat SINA, Tele-Konsultasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultations', function (Blueprint $table) {
            if (! Schema::hasColumn('consultations', 'channel_id')) {
                $table->unsignedBigInteger('channel_id')->nullable()->index()->after('channel');
            }
        });
    }

    public function down(): void
    {
        Schema::table('consultations', function (Blueprint $table) {
            if (Schema::hasColumn('consultations', 'channel_id')) {
                $table->dropColumn('channel_id');
            }
        });
    }
};
