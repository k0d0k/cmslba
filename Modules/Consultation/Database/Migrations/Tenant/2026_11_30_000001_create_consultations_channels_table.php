<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master kanal konsultasi pada database mitra (tenant).
 * Contoh isi: Tatap Muka, Chat SINA, Tele-Konsultasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('consultations_channels')) {
            Schema::create('consultations_channels', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->timestamps();
            });
        }

        $now = now();
        foreach (['Tatap Muka', 'Chat SINA', 'Tele-Konsultasi'] as $name) {
            if (! DB::table('consultations_channels')->where('name', $name)->exists()) {
                DB::table('consultations_channels')->insert([
                    'name'       => $name,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('consultations_channels');
    }
};
