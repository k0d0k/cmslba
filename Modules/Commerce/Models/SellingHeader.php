<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Header penjualan e-commerce pada database mitra (tenant).
 * Tabel: ecommerce_selling_headers.
 */
class SellingHeader extends Model
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'ecommerce_selling_headers';

    protected $fillable = [
        'invoice_number', 'customer_id', 'cabang_id', 'transaction_date', 'due_date',
        'subtotal', 'discount', 'tax', 'shipping_cost', 'grand_total',
        'paid_amount', 'payment_status', 'payment_channel', 'status',
        'notes', 'created_by',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'due_date'         => 'date',
        'subtotal'         => 'decimal:2',
        'discount'         => 'decimal:2',
        'tax'              => 'decimal:2',
        'shipping_cost'    => 'decimal:2',
        'grand_total'      => 'decimal:2',
        'paid_amount'      => 'decimal:2',
    ];

    public function sellings(): HasMany
    {
        return $this->hasMany(Selling::class, 'selling_header_id');
    }

    /** Pelanggan pembeli (pelanggans). Null = customer umum. */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(\Modules\Pelanggan\Models\Pelanggan::class, 'customer_id');
    }

    /** Cabang pemilik dokumen (cabangs). */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(\Modules\Cabang\Models\Cabang::class, 'cabang_id');
    }
}
