<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Header retur barang pada database mitra (tenant).
 * Struktur field mengikuti ecommerce_selling_headers.
 */
return new class extends Migration
{
    /**
     * Koneksi database mitra (tenant) agar tabel ecommerce_return_header
     * selalu dibuat pada database tenant, terlepas dari flag --database.
     */
    protected $connection = 'tenant';

    public function up(): void
    {
        Schema::create('ecommerce_return_header', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 100)->unique();
            // Referensi ke tabel customer milik modul/aplikasi lain.
            $table->unsignedBigInteger('customer_id')->nullable()->index();
            $table->date('transaction_date');
            $table->date('due_date')->nullable();
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('discount', 18, 2)->default(0);
            $table->decimal('tax', 18, 2)->default(0);
            $table->decimal('shipping_cost', 18, 2)->default(0);
            $table->decimal('grand_total', 18, 2)->default(0);
            $table->decimal('paid_amount', 18, 2)->default(0);
            $table->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $table->enum('payment_channel', ['cash', 'transfer', 'qr'])->nullable();
            $table->string('status', 30)->default('draft');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['transaction_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_return_header');
    }
};
