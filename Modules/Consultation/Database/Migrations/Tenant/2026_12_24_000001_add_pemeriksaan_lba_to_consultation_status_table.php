<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sesuaikan master consultation_status menjadi:
 *   1 Terjadwal, 2 Sedang Berlangsung, 3 Selesai, 4 Pemeriksaan LBA, 5 Dibatalkan.
 *
 * Untuk database mitra yang sudah lebih dulu dibuat (sebelumnya "Dibatalkan"
 * berada di id 4): geser "Dibatalkan" ke id 5, lalu sisipkan status baru
 * "Pemeriksaan LBA" pada id 4.
 *
 * Idempotent: dilewati bila "Pemeriksaan LBA" sudah ada (mis. instalasi baru
 * yang seed migrasi awalnya sudah memuat status ini).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('consultation_status')) {
            return;
        }

        // Sudah sesuai → tidak perlu diubah.
        if (DB::table('consultation_status')->where('name', 'Pemeriksaan LBA')->exists()) {
            return;
        }

        $now = now();

        // Geser "Dibatalkan" (sebelumnya id 4) ke id 5 agar id 4 bebas.
        $cancelled = DB::table('consultation_status')->where('name', 'Dibatalkan')->first();
        if ($cancelled && (int) $cancelled->id !== 5) {
            DB::table('consultation_status')->where('id', $cancelled->id)->update([
                'id'         => 5,
                'updated_at' => $now,
            ]);
        }

        // Sisipkan status baru "Pemeriksaan LBA" pada id 4.
        if (! DB::table('consultation_status')->where('id', 4)->exists()) {
            DB::table('consultation_status')->insert([
                'id'         => 4,
                'name'       => 'Pemeriksaan LBA',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('consultation_status')) {
            return;
        }

        // Hapus "Pemeriksaan LBA" (id 4) & kembalikan "Dibatalkan" ke id 4.
        DB::table('consultation_status')->where('name', 'Pemeriksaan LBA')->delete();

        $cancelled = DB::table('consultation_status')->where('name', 'Dibatalkan')->first();
        if ($cancelled && (int) $cancelled->id !== 4) {
            DB::table('consultation_status')->where('id', $cancelled->id)->update([
                'id'         => 4,
                'updated_at' => now(),
            ]);
        }
    }
};
