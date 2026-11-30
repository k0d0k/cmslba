<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mengubah kolom `consultations.status` dari string menjadi unsignedBigInteger
 * yang berelasi ke master `consultation_status`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('consultations', 'status')) {
            Schema::table('consultations', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }

        Schema::table('consultations', function (Blueprint $table) {
            $table->unsignedBigInteger('status')->nullable()->index()->after('type');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('consultations', 'status')) {
            Schema::table('consultations', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }

        Schema::table('consultations', function (Blueprint $table) {
            $table->string('status')->default('scheduled')->after('type');
        });
    }
};
