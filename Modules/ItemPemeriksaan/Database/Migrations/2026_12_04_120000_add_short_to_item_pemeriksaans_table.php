<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_pemeriksaans', function (Blueprint $table) {
            $table->integer('short')->nullable()->after('name');
        });

        // Isi sementara sesuai id agar kolom tidak kosong pada data yang sudah ada.
        foreach (DB::table('item_pemeriksaans')->pluck('id') as $id) {
            DB::table('item_pemeriksaans')
                ->where('id', $id)
                ->update(['short' => (string) $id]);
        }
    }

    public function down(): void
    {
        Schema::table('item_pemeriksaans', function (Blueprint $table) {
            $table->dropColumn('short');
        });
    }
};
