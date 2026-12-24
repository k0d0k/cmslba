<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Menambah kolom `uuid` pada patient_resep (dipakai sebagai route key pada
 * halaman edit/show) dan mengubah `signed_by`/`dispensing_by` dari string
 * menjadi unsignedBigInteger yang mengacu ke users.id (user yang login).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('patient_resep', 'uuid')) {
            Schema::table('patient_resep', function (Blueprint $table) {
                $table->uuid('uuid')->nullable()->unique()->after('id');
            });
        }

        // Isi uuid untuk baris lama yang belum punya.
        DB::connection('tenant')->table('patient_resep')
            ->whereNull('uuid')
            ->orderBy('id')
            ->pluck('id')
            ->each(function ($id) {
                DB::connection('tenant')->table('patient_resep')
                    ->where('id', $id)
                    ->update(['uuid' => (string) Str::uuid()]);
            });

        // signed_by & dispensing_by: string -> integer (users.id).
        if (Schema::hasColumn('patient_resep', 'signed_by')) {
            Schema::table('patient_resep', function (Blueprint $table) {
                $table->dropColumn('signed_by');
            });
        }
        if (Schema::hasColumn('patient_resep', 'dispensing_by')) {
            Schema::table('patient_resep', function (Blueprint $table) {
                $table->dropColumn('dispensing_by');
            });
        }

        Schema::table('patient_resep', function (Blueprint $table) {
            $table->unsignedBigInteger('signed_by')->nullable()->index()->after('notes');
            $table->unsignedBigInteger('dispensing_by')->nullable()->index()->after('signed_date');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('patient_resep', 'signed_by')) {
            Schema::table('patient_resep', function (Blueprint $table) {
                $table->dropColumn('signed_by');
            });
        }
        if (Schema::hasColumn('patient_resep', 'dispensing_by')) {
            Schema::table('patient_resep', function (Blueprint $table) {
                $table->dropColumn('dispensing_by');
            });
        }

        Schema::table('patient_resep', function (Blueprint $table) {
            $table->string('signed_by')->nullable();
            $table->string('dispensing_by')->nullable();
        });

        if (Schema::hasColumn('patient_resep', 'uuid')) {
            Schema::table('patient_resep', function (Blueprint $table) {
                $table->dropColumn('uuid');
            });
        }
    }
};
