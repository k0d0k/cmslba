<?php

namespace Modules\Resep\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Resep pasien pada database mitra (tenant).
 *
 * Menyimpan relasi alur kerja: pelanggan_id (pelanggans.id),
 * appointment_id (appointments.id), brand_id (brands.id pada database pusat).
 */
class PatientResep extends Model
{
    protected $connection = 'tenant';

    protected $table = 'patient_resep';

    protected $fillable = [
        'pelanggan_id', 'appointment_id', 'brand_id', 'diagnosis',
        'waktu_minum', 'dosis', 'notes',
        'signed_by', 'signed_date', 'dispensing_by', 'dispensing_date', 'status',
    ];

    protected $casts = [
        'signed_date'     => 'datetime',
        'dispensing_date' => 'datetime',
    ];

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(\Modules\Pelanggan\Models\Pelanggan::class, 'pelanggan_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(\Modules\Appointments\Models\Appointment::class, 'appointment_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(\Modules\Brand\Models\Brand::class, 'brand_id');
    }
}
