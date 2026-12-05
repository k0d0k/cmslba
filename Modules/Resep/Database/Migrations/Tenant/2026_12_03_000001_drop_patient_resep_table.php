<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Memindahkan field rincian obat dari patient_resep ke patient_resep_detail.
 *
 * Kolom brand_id, waktu_minum, saat_minum, dan dosis tidak lagi berada pada
 * patient_resep. Bersifat idempoten: hanya kolom yang benar-benar ada yang
 * dihapus sehingga aman dijalankan pada database baru maupun lama.
 */
return new class extends Migration
{
    /** Kolom rincian obat yang dipindahkan ke patient_resep_detail. */
    private const COLUMNS = ['brand_id', 'waktu_minum', 'saat_minum', 'dosis'];

    public function up(): void
    {
        $existing = array_values(array_filter(
            self::COLUMNS,
            fn (string $column) => Schema::hasColumn('patient_resep', $column)
        ));

        if ($existing === []) {
            return;
        }

        Schema::table('patient_resep', function (Blueprint $table) use ($existing) {
            $table->dropColumn($existing);
        });
    }

    public function down(): void
    {
        // Kembalikan kolom yang belum ada jika migrasi dibatalkan.
        Schema::table('patient_resep', function (Blueprint $table) {
            if (! Schema::hasColumn('patient_resep', 'brand_id')) {
                $table->unsignedBigInteger('brand_id')->nullable()->index();
            }
            if (! Schema::hasColumn('patient_resep', 'waktu_minum')) {
                $table->string('waktu_minum')->nullable();
            }
            if (! Schema::hasColumn('patient_resep', 'saat_minum')) {
                $table->string('saat_minum')->nullable();
            }
            if (! Schema::hasColumn('patient_resep', 'dosis')) {
                $table->string('dosis')->nullable();
            }
        });
    }
};
