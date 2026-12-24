<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master status konsultasi pada database mitra (tenant).
 * Contoh isi: Terjadwal, Sedang Berlangsung, Selesai, Pemeriksaan LBA, Dibatalkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('consultation_status')) {
            Schema::create('consultation_status', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->timestamps();
            });
        }

        $now = now();
        foreach (['Terjadwal', 'Sedang Berlangsung', 'Selesai', 'Pemeriksaan LBA', 'Dibatalkan'] as $name) {
            if (! DB::table('consultation_status')->where('name', $name)->exists()) {
                DB::table('consultation_status')->insert([
                    'name'       => $name,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_status');
    }
};
