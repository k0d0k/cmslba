<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penyesuaian skema commerce:
 *  - ecommerce_products        : tambah kolom `image`.
 *  - ecommerce_buying_headers  : hapus kolom `supplier_name` (digantikan relasi supplier_id).
 *  - ecommerce_product_images  : hapus tabel (gambar kini disimpan di ecommerce_products.image).
 *
 * Semua langkah bersifat idempotent agar aman untuk database tenant yang
 * sudah pernah menjalankan migrasi lama maupun instalasi baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ecommerce_products', 'image')) {
            Schema::table('ecommerce_products', function (Blueprint $table) {
                $table->string('image')->nullable()->after('description');
            });
        }

        if (Schema::hasColumn('ecommerce_buying_headers', 'supplier_name')) {
            Schema::table('ecommerce_buying_headers', function (Blueprint $table) {
                $table->dropColumn('supplier_name');
            });
        }

        Schema::dropIfExists('ecommerce_product_images');
    }

    public function down(): void
    {
        if (Schema::hasColumn('ecommerce_products', 'image')) {
            Schema::table('ecommerce_products', function (Blueprint $table) {
                $table->dropColumn('image');
            });
        }

        if (! Schema::hasColumn('ecommerce_buying_headers', 'supplier_name')) {
            Schema::table('ecommerce_buying_headers', function (Blueprint $table) {
                $table->string('supplier_name')->nullable()->after('supplier_id');
            });
        }
    }
};
