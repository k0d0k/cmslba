<?php

namespace Modules\Lba\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Master status pemeriksaan LBA pada database mitra (tenant).
 * Contoh isi: Terjadwal, Sedang Berlangsung, Selesai, Dibatalkan.
 */
class LbaExaminationStatus extends Model
{
    protected $connection = 'tenant';

    protected $table = 'lba_examinations_status';

    protected $fillable = ['name'];
}
