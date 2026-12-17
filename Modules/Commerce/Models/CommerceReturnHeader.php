<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Header retur barang e-commerce pada database mitra (tenant).
 * Tabel: ecommerce_return_header.
 */
class CommerceReturnHeader extends Model
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'ecommerce_return_header';

    protected $fillable = [
        'invoice_number', 'customer_id', 'supplier_id', 'cabang_id', 'transaction_date', 'due_date',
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

    public function returns(): HasMany
    {
        return $this->hasMany(CommerceReturn::class, 'return_header_id');
    }

    /** Pelanggan yang mengembalikan barang (pelanggans). Null = customer umum. */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(\Modules\Pelanggan\Models\Pelanggan::class, 'customer_id');
    }

    /** Supplier tujuan retur barang (ecommerce_supplier). Null bila bukan retur ke supplier. */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    /** Cabang pemilik dokumen (cabangs). */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(\Modules\Cabang\Models\Cabang::class, 'cabang_id');
    }
}
