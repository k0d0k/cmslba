<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel supplier e-commerce (tenant).
 * Direferensikan oleh ecommerce_buying_headers.supplier_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_supplier', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('pic')->nullable();
            $table->string('jobtitle')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_supplier');
    }
};
