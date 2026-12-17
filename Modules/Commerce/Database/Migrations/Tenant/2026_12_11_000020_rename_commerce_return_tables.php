<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Rename tabel retur agar konsisten berawalan `ecommerce_`:
 *  - commerce_return_header -> ecommerce_return_header
 *  - commerce_return        -> ecommerce_return
 *
 * Idempotent: hanya dijalankan bila tabel lama ada dan tabel baru belum ada,
 * sehingga aman baik untuk database tenant yang sudah menjalankan migrasi
 * lama (tabel lama ikut di-rename) maupun instalasi baru (tabel sudah dibuat
 * dengan nama baru, langkah ini dilewati).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Rename tabel induk lebih dulu agar referensi foreign key dari tabel
        // anak (return_header_id) ikut diperbarui, baru rename tabel anak.
        $this->rename('commerce_return_header', 'ecommerce_return_header');
        $this->rename('commerce_return', 'ecommerce_return');
    }

    public function down(): void
    {
        $this->rename('ecommerce_return', 'commerce_return');
        $this->rename('ecommerce_return_header', 'commerce_return_header');
    }

    private function rename(string $from, string $to): void
    {
        $schema = Schema::connection('tenant');

        if ($schema->hasTable($from) && ! $schema->hasTable($to)) {
            $schema->rename($from, $to);
        }
    }
};
