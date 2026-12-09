<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel `settings` pada database mitra (tenant).
 *
 * Versi pusat menyimpan pengaturan aplikasi; versi tenant ini menampung
 * pengaturan yang bersifat per-mitra, mis. template bukti transaksi
 * (struk printer termal) pada grup `receipt`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::connection('tenant')->hasTable('settings')) {
            return;
        }

        Schema::connection('tenant')->create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group')->default('general');
            $table->string('key');
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['group', 'key']);
        });
    }

    public function down(): void
    {
        Schema::connection('tenant')->dropIfExists('settings');
    }
};
