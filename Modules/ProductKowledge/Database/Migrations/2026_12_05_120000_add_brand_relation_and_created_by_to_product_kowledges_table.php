<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_kowledges', function (Blueprint $table) {
            // brand_id diselaraskan dengan tipe brands.id (bigint unsigned) agar
            // dapat dijadikan foreign key.
            $table->unsignedBigInteger('brand_id')->nullable()->change();
            // Lampiran bersifat opsional.
            $table->string('attachment')->nullable()->change();
            // Pembuat data: diisi otomatis dari user yang login.
            $table->string('created_by')->nullable()->after('attachment');
        });

        Schema::table('product_kowledges', function (Blueprint $table) {
            $table->foreign('brand_id')->references('id')->on('brands')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('product_kowledges', function (Blueprint $table) {
            $table->dropForeign(['brand_id']);
            $table->dropColumn('created_by');
        });
    }
};
