<?php

namespace Modules\Resep\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Counter/tiket resep pasien pada database mitra (tenant).
 *
 * Satu baris mewakili satu tiket resep untuk sebuah janji temu, dengan nomor
 * urut otomatis berformat `RES-yyyymmdd-nnn` yang direset harian dan berbeda
 * per cabang (lihat generateNoUrut()).
 */
class PatientResepCounter extends Model
{
    protected $connection = 'tenant';

    protected $table = 'patient_resep_counter';

    protected $fillable = [
        'cabang_id', 'no_urut', 'appointments_id', 'examinations_id',
        'consultations_id', 'patient_id', 'created_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (PatientResepCounter $counter) {
            if (blank($counter->created_by) && auth()->check()) {
                $counter->created_by = auth()->id();
            }
        });

        // Isi no_urut otomatis bila belum ada (saat tiket diterbitkan).
        static::saving(function (PatientResepCounter $counter) {
            if (blank($counter->no_urut)) {
                $counter->no_urut = static::generateNoUrut($counter->cabang_id);
            }
        });
    }

    /**
     * Nomor tiket resep dengan format `RES-yyyymmdd-nnn` (mis. RES-20261213-001).
     * Nomor urut dimulai dari 1, direset setiap hari sesuai tanggal `$date`
     * (default hari ini), dan dihitung terpisah untuk setiap cabang.
     */
    public static function generateNoUrut($cabangId = null, $date = null): string
    {
        $prefix = 'RES-' . ($date ? Carbon::parse($date) : now())->format('Ymd');

        $query = static::query()->where('no_urut', 'like', $prefix . '-%');
        if ($cabangId === null) {
            $query->whereNull('cabang_id');
        } else {
            $query->where('cabang_id', $cabangId);
        }

        $last = $query->orderByDesc('no_urut')->value('no_urut');

        $next = 1;
        if ($last && preg_match('/-(\d+)$/', $last, $matches)) {
            $next = (int) $matches[1] + 1;
        }

        return $prefix . '-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(\Modules\Appointments\Models\Appointment::class, 'appointments_id');
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(\Modules\Lba\Models\LbaExamination::class, 'examinations_id');
    }

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(\Modules\Consultation\Models\Consultation::class, 'consultations_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(\Modules\Pelanggan\Models\Pelanggan::class, 'patient_id');
    }
}
