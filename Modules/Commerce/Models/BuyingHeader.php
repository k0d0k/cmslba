<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Header pembelian e-commerce pada database mitra (tenant).
 * Tabel: ecommerce_buying_headers.
 */
class BuyingHeader extends Model
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'ecommerce_buying_headers';

    protected $fillable = [
        'invoice_number', 'supplier_id', 'cabang_id', 'transaction_date', 'due_date',
        'gudang', 'subtotal', 'discount', 'tax', 'shipping_cost', 'grand_total',
        'paid_amount', 'payment_status', 'status', 'notes', 'file', 'created_by',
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

    /** Supplier pembelian (ecommerce_supplier). */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    /** Gudang/penyimpanan tujuan (ecommerce_storage), kolom `gudang`. */
    public function storage(): BelongsTo
    {
        return $this->belongsTo(Storage::class, 'gudang');
    }

    public function buyings(): HasMany
    {
        return $this->hasMany(Buying::class, 'buying_header_id');
    }

    /** Cabang pemilik dokumen (cabangs). */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(\Modules\Cabang\Models\Cabang::class, 'cabang_id');
    }
}
