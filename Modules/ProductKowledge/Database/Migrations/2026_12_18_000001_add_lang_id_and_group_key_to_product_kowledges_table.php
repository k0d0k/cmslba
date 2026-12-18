<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_kowledges', function (Blueprint $table) {
            // Bahasa tiap baris (id, en, ms).
            $table->string('lang_id', 5)->nullable()->after('slug');
            // Kunci pengikat grup: baris untuk satu topik Q&A pada 3 bahasa
            // berbagi group_key yang sama.
            $table->string('group_key', 36)->nullable()->after('lang_id');
            $table->index('group_key');
        });

        // Baris lama dianggap sebagai versi bahasa Indonesia (ID) dengan grup
        // tersendiri agar tampilan tetap konsisten.
        DB::table('product_kowledges')->whereNull('lang_id')->update(['lang_id' => 'id']);
        DB::table('product_kowledges')->whereNull('group_key')->update([
            'group_key' => DB::raw('CAST(id AS CHAR)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('product_kowledges', function (Blueprint $table) {
            $table->dropIndex(['group_key']);
            $table->dropColumn(['lang_id', 'group_key']);
        });
    }
};
