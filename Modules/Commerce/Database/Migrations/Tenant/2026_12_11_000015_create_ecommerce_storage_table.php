<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel gudang/penyimpanan e-commerce (tenant).
 * Direferensikan oleh ecommerce_buying_headers.gudang -> ecommerce_storage.id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_storage', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('location')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('pic')->nullable();
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_storage');
    }
};
