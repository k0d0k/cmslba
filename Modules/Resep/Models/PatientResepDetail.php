<?php

namespace Modules\Resep\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rincian obat pada resep pasien (database mitra / tenant).
 *
 * Satu resep (PatientResep) dapat memuat banyak baris rincian obat. Setiap
 * baris menyimpan brand (brands.id database pusat), waktu minum, saat minum,
 * dosis, satuan, dan catatan.
 */
class PatientResepDetail extends Model
{
    protected $connection = 'tenant';

    protected $table = 'patient_resep_detail';

    protected $fillable = [
        'resep_id', 'brand_id', 'waktu_minum', 'saat_minum', 'dosis', 'satuan', 'note',
    ];

    public function resep(): BelongsTo
    {
        return $this->belongsTo(PatientResep::class, 'resep_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(\Modules\Brand\Models\Brand::class, 'brand_id');
    }
}
