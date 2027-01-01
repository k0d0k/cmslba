<?php

namespace Modules\Lba\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Pemeriksaan LBA pada database mitra (tenant).
 * Skema mengikuti DDL: id ULID char(26); patient_id, branch_id, appointment_id, consent_id char(26).
 * `status` berelasi ke master `lba_examinations_status`; `no_urut` berformat lba-yymmdd-nnn.
 */
class LbaExamination extends Model
{
    use HasUlids;

    /** id status "Terjadwal" pada master lba_examinations_status. */
    public const STATUS_SCHEDULED_ID = 1;

    /** id status "Sedang Berlangsung" pada master lba_examinations_status. */
    public const STATUS_IN_PROGRESS_ID = 2;

    /** id status "Selesai" pada master lba_examinations_status. */
    public const STATUS_DONE_ID = 3;

    /** id status "Dibatalkan" pada master lba_examinations_status. */
    public const STATUS_CANCELLED_ID = 4;

    protected $connection = 'tenant';

    protected $table = 'lba_examinations';

    protected $fillable = [
        'patient_id', 'branch_id', 'appointment_id', 'no_urut', 'operator_user_id', 'mode',
        'status', 'captured_at', 'instrument', 'magnification', 'calibration',
        'notes', 'consent_id', 'created_by',
        'observation_area', 'rbc_visual_description', 'cell_distribution_description',
        'visible_structure_description', 'motion_observation', 'operator_observation',
    ];

    protected $casts = [
        'calibration' => 'array',
        'captured_at' => 'datetime',
        'status'      => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (LbaExamination $examination) {
            if (blank($examination->created_by) && auth()->check()) {
                $examination->created_by = (string) auth()->id();
            }
        });

        // Isi no_urut otomatis bila belum ada (saat pemeriksaan dimulai).
        static::saving(function (LbaExamination $examination) {
            if (blank($examination->no_urut)) {
                $examination->no_urut = static::generateNoUrut(null, $examination->branch_id);
            }
        });
    }

    /**
     * Nomor urut pemeriksaan dengan format `lba-yymmdd-nnn` (mis. lba-261130-001).
     * Nomor urut dimulai dari 1 dan direset setiap hari sesuai tanggal kehadiran.
     * Bila `$date` diberikan (mis. jadwal janji temu), prefix memakai tanggal tsb.
     * Penomoran dihitung terpisah per cabang (`$cabangId`), sehingga nomor
     * seperti 001 dapat muncul kembali pada cabang yang berbeda.
     */
    public static function generateNoUrut($date = null, $cabangId = null): string
    {
        $date = $date ? \Illuminate\Support\Carbon::parse($date) : now();

        $prefix = 'lba-' . $date->format('ymd');

        $query = static::query()->where('no_urut', 'like', $prefix . '-%');
        if ($cabangId === null) {
            $query->whereNull('branch_id');
        } else {
            $query->where('branch_id', $cabangId);
        }

        $last = $query->orderByDesc('no_urut')->value('no_urut');

        $next = 1;
        if ($last && preg_match('/-(\d+)$/', $last, $matches)) {
            $next = (int) $matches[1] + 1;
        }

        return $prefix . '-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(\Modules\Pelanggan\Models\Pelanggan::class, 'patient_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(\Modules\Cabang\Models\Cabang::class, 'branch_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(\Modules\Appointments\Models\Appointment::class, 'appointment_id');
    }

    /**
     * Relasi ke master status pemeriksaan (lba_examinations_status).
     *
     * Dinamai `examinationStatus` (bukan `status`) karena tabel ini juga punya
     * kolom `status` bertipe integer; nama `status` akan selalu tertutup oleh
     * atribut kolom tersebut sehingga relasi tidak dapat diakses.
     */
    public function examinationStatus(): BelongsTo
    {
        return $this->belongsTo(LbaExaminationStatus::class, 'status');
    }

    /** Operator/petugas pemeriksa (users pada database pusat). */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(\Modules\User\Models\User::class, 'operator_user_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(LbaImage::class, 'examination_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(LbaExaminationEvent::class, 'examination_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(LbaAssessment::class, 'examination_id');
    }

    /**
     * Hasil indikator asesmen yang terkait dengan pemeriksaan ini.
     */
    public function assessmentResults(): HasMany
    {
        return $this->hasMany(LbaAssessmentResult::class, 'examinations_id');
    }

    public function latestAssessment(): HasOne
    {
        return $this->hasOne(LbaAssessment::class, 'examination_id')->latestOfMany();
    }

    /**
     * Riwayat perubahan status terakhir (untuk kolom keterangan pada laporan).
     */
    public function latestEvent(): HasOne
    {
        return $this->hasOne(LbaExaminationEvent::class, 'examination_id')->latestOfMany('occurred_at');
    }

    public function analysisJobs(): HasMany
    {
        return $this->hasMany(LbaAnalysisJob::class, 'examination_id');
    }

    /** Data pengambilan sampel (satu per pemeriksaan). */
    public function sample(): HasOne
    {
        return $this->hasOne(LbaExaminationSample::class, 'examination_id');
    }

    /** Hasil analisis AI (SINA) yang tersimpan untuk pemeriksaan ini. */
    public function aiAnalyses(): HasMany
    {
        return $this->hasMany(LbaExaminationAi::class, 'examination_id')->orderByDesc('created_at');
    }
}
