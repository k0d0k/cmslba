<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('item_pemeriksaans')) {
            return;
        }

        Schema::table('item_pemeriksaans', function (Blueprint $table) {
            if (! Schema::hasColumn('item_pemeriksaans', 'name_id')) {
                $table->string('name_id')->nullable()->after('name');
            }
            if (! Schema::hasColumn('item_pemeriksaans', 'name_en')) {
                $table->string('name_en')->nullable()->after('name_id');
            }
            if (! Schema::hasColumn('item_pemeriksaans', 'name_ms')) {
                $table->string('name_ms')->nullable()->after('name_en');
            }
        });

        // Data lama dianggap sebagai terjemahan bahasa Indonesia.
        DB::table('item_pemeriksaans')
            ->whereNull('name_id')
            ->update(['name_id' => DB::raw('name')]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('item_pemeriksaans')) {
            return;
        }

        Schema::table('item_pemeriksaans', function (Blueprint $table) {
            $table->dropColumn(['name_id', 'name_en', 'name_ms']);
        });
    }
};
