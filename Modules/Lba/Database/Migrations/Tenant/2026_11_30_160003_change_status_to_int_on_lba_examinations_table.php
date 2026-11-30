<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mengubah kolom `lba_examinations.status` dari string menjadi
 * unsignedBigInteger yang berelasi ke master `lba_examinations_status`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('lba_examinations', 'status')) {
            Schema::table('lba_examinations', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }

        Schema::table('lba_examinations', function (Blueprint $table) {
            $table->unsignedBigInteger('status')->nullable()->index()->after('mode');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('lba_examinations', 'status')) {
            Schema::table('lba_examinations', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }

        Schema::table('lba_examinations', function (Blueprint $table) {
            $table->string('status')->default('draft')->after('mode');
        });
    }
};
