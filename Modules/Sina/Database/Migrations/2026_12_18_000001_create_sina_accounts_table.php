<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Akun SINA (Open WebUI) per user — hasil auto-register via email.
 *
 * Saat user membuka Chat SINA, sistem mendaftarkan email user yang sedang login
 * ke SINA (bila belum ada) lalu menyimpan kredensial + sesi (JWT) di sini.
 * Percakapan diteruskan memakai akun milik user tersebut, bukan API key global.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sina_accounts', function (Blueprint $table) {
            $table->char('id', 26)->primary();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('mitra_id')->nullable()->constrained('mitras')->nullOnDelete();
            $table->string('email');
            $table->text('password')->nullable();
            $table->text('token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sina_accounts');
    }
};
