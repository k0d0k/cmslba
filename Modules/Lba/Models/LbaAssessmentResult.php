<?php

namespace Modules\Lba\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hasil indikator (item pemeriksaan) pada sebuah asesmen LBA.
 *
 * Menyimpan pilihan indikator (item_pemeriksaans) beserta hasil (warna/level),
 * catatan, dan petugas yang mengisi. `item_pemeriksaans` dan `users` berada di
 * database pusat (central), sehingga relasi lintas koneksi.
 */
class LbaAssessmentResult extends Model
{
    use HasUlids;

    protected $connection = 'tenant';

    protected $table = 'lba_assessments_results';

    protected $fillable = [
        'assessments_id', 'examinations_id', 'item_pemeriksaans_id',
        'result', 'rate', 'rate_by', 'rate_date', 'note', 'staff_user_id',
    ];

    protected $casts = [
        'rate'      => 'boolean',
        'rate_date' => 'datetime',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(LbaAssessment::class, 'assessments_id');
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(LbaExamination::class, 'examinations_id');
    }

    /**
     * Indikator (item pemeriksaan) — berada di database pusat (central).
     */
    public function itemPemeriksaan(): BelongsTo
    {
        return $this->belongsTo(\Modules\ItemPemeriksaan\Models\ItemPemeriksaan::class, 'item_pemeriksaans_id');
    }

    /**
     * Petugas yang mengisi hasil — users berada di database pusat (central).
     */
    public function staffUser(): BelongsTo
    {
        return $this->belongsTo(\Modules\User\Models\User::class, 'staff_user_id');
    }
}
