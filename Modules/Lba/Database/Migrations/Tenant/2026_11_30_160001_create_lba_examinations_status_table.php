<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master status pemeriksaan LBA pada database mitra (tenant).
 * Isi sama dengan consultation_status: Terjadwal, Sedang Berlangsung,
 * Selesai, Dibatalkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lba_examinations_status')) {
            Schema::create('lba_examinations_status', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->timestamps();
            });
        }

        $now = now();
        foreach (['Terjadwal', 'Sedang Berlangsung', 'Selesai', 'Dibatalkan'] as $name) {
            if (! DB::table('lba_examinations_status')->where('name', $name)->exists()) {
                DB::table('lba_examinations_status')->insert([
                    'name'       => $name,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lba_examinations_status');
    }
};
