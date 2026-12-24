<?php

namespace Modules\Resep\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Resep pasien pada database mitra (tenant).
 *
 * Menyimpan relasi alur kerja: pelanggan_id (pelanggans.id) dan
 * appointment_id (appointments.id). Rincian obat (brand, waktu minum, saat
 * minum, dosis, catatan) disimpan pada relasi details().
 */
class PatientResep extends Model
{
    protected $connection = 'tenant';

    protected $table = 'patient_resep';

    protected $fillable = [
        'pelanggan_id', 'appointment_id', 'counter_id', 'diagnosis', 'notes',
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

    /** Tiket/antrian resep (nomor urut) yang terkait dengan resep ini. */
    public function counter(): BelongsTo
    {
        return $this->belongsTo(PatientResepCounter::class, 'counter_id');
    }

    /** Rincian obat pada resep ini (satu resep dapat memuat banyak obat). */
    public function details(): HasMany
    {
        return $this->hasMany(PatientResepDetail::class, 'resep_id');
    }
}
