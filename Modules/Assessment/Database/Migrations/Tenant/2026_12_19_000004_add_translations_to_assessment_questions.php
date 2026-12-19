<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('assessment_questions')) {
            return;
        }

        Schema::table('assessment_questions', function (Blueprint $table) {
            if (! Schema::hasColumn('assessment_questions', 'label_id')) {
                $table->string('label_id', 255)->nullable()->after('label');
            }
            if (! Schema::hasColumn('assessment_questions', 'label_en')) {
                $table->string('label_en', 255)->nullable()->after('label_id');
            }
            if (! Schema::hasColumn('assessment_questions', 'label_ms')) {
                $table->string('label_ms', 255)->nullable()->after('label_en');
            }
        });

        // Backfill: label lama dianggap sebagai terjemahan bahasa Indonesia.
        DB::connection('tenant')
            ->table('assessment_questions')
            ->whereNull('label_id')
            ->update(['label_id' => DB::raw('label')]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('assessment_questions')) {
            return;
        }

        Schema::table('assessment_questions', function (Blueprint $table) {
            $table->dropColumn(['label_id', 'label_en', 'label_ms']);
        });
    }
};
