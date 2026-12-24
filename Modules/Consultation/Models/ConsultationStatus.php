<?php

namespace Modules\Consultation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master status konsultasi pada database mitra (tenant).
 * Contoh isi: Terjadwal, Sedang Berlangsung, Selesai, Pemeriksaan LBA, Dibatalkan.
 */
class ConsultationStatus extends Model
{
    protected $connection = 'tenant';

    protected $table = 'consultation_status';

    protected $fillable = ['name'];

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class, 'status');
    }
}
