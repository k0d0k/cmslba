<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah kolom supplier_id pada ecommerce_return_header (retur ke supplier).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('tenant')->table('ecommerce_return_header', function (Blueprint $table) {
            $table->unsignedBigInteger('supplier_id')->nullable()->after('customer_id');

            $table->foreign('supplier_id', 'ecommerce_return_header_supplier_id_foreign')
                ->references('id')->on('ecommerce_supplier')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::connection('tenant')->table('ecommerce_return_header', function (Blueprint $table) {
            $table->dropForeign('ecommerce_return_header_supplier_id_foreign');
            $table->dropColumn('supplier_id');
        });
    }
};
