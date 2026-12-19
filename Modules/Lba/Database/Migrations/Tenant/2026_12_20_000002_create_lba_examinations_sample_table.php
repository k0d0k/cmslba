<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lba_examinations_sample', function (Blueprint $table) {
            $table->char('id', 26)->primary();
            $table->char('examination_id', 26)->index();
            $table->string('sample_type')->nullable();
            $table->string('collection_site')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->string('preparation_method')->nullable();
            $table->text('notes')->nullable();
            $table->string('collected_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lba_examinations_sample');
    }
};
