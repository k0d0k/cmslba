<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom tambahan untuk form pembelian (progresif sesuai mockup):
 *  - ecommerce_buying_headers: supplier_name, gudang, file
 *  - ecommerce_buyings: expired_date, satuan
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ecommerce_buying_headers', function (Blueprint $table) {
            $table->string('supplier_name')->nullable()->after('supplier_id');
            $table->string('gudang')->nullable()->after('due_date');
            $table->string('file')->nullable()->after('notes');
        });

        Schema::table('ecommerce_buyings', function (Blueprint $table) {
            $table->date('expired_date')->nullable()->after('product_id');
            $table->string('satuan', 50)->nullable()->after('expired_date');
        });
    }

    public function down(): void
    {
        Schema::table('ecommerce_buying_headers', function (Blueprint $table) {
            $table->dropColumn(['supplier_name', 'gudang', 'file']);
        });

        Schema::table('ecommerce_buyings', function (Blueprint $table) {
            $table->dropColumn(['expired_date', 'satuan']);
        });
    }
};
