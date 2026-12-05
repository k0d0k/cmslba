<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_kowledges', function (Blueprint $table) {
            $table->id();
            $table->integer('brand_id')->nullable();
            $table->string('question');
            $table->text('answer');
            $table->string('attachment')->nullable();
            $table->integer('is_active');
            $table->string('slug')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_kowledges');
    }
};