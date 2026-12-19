<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lba_examinations_ai', function (Blueprint $table) {
            $table->char('id', 26)->primary();
            $table->char('examination_id', 26)->index();
            $table->char('patient_id', 26)->nullable()->index();
            $table->string('provider')->nullable();
            $table->string('model_name')->nullable();
            // Prompt yang dikirim (system + user) dan hasil analisis AI.
            $table->text('prompt')->nullable();
            $table->longText('content')->nullable();
            $table->json('usage')->nullable();
            $table->unsignedInteger('credits')->nullable();
            $table->unsignedInteger('balance_after')->nullable();
            $table->string('requested_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lba_examinations_ai');
    }
};
