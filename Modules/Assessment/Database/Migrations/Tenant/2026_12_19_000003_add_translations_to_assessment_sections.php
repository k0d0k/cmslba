<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('assessment_sections')) {
            return;
        }

        Schema::table('assessment_sections', function (Blueprint $table) {
            if (! Schema::hasColumn('assessment_sections', 'name_id')) {
                $table->string('name_id', 150)->nullable()->after('name');
            }
            if (! Schema::hasColumn('assessment_sections', 'name_en')) {
                $table->string('name_en', 150)->nullable()->after('name_id');
            }
            if (! Schema::hasColumn('assessment_sections', 'name_ms')) {
                $table->string('name_ms', 150)->nullable()->after('name_en');
            }
        });

        // Backfill: nama lama dianggap sebagai terjemahan bahasa Indonesia.
        DB::connection('tenant')
            ->table('assessment_sections')
            ->whereNull('name_id')
            ->update(['name_id' => DB::raw('name')]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('assessment_sections')) {
            return;
        }

        Schema::table('assessment_sections', function (Blueprint $table) {
            $table->dropColumn(['name_id', 'name_en', 'name_ms']);
        });
    }
};
