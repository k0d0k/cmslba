<?php

namespace Modules\Appointments\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Janji temu pada database mitra (tenant).
 * Skema mengikuti DDL: id ULID char(26); patient_id & branch_id char(26).
 */
class Appointment extends Model
{
    use HasUlids;

    /** id status "Hadir" pada master appointments_status. */
    public const STATUS_HADIR = 3;

    protected $connection = 'tenant';

    protected $table = 'appointments';

    protected $fillable = [
        'mitra_uuid', 'patient_id', 'pelanggan_id', 'branch_id', 'events_id', 'staff_user_id', 'booking_date', 'starts_at', 'ends_at',
        'service_type_id', 'status_id', 'no_urut', 'notes', 'created_by',
    ];

    protected $casts = [
        'booking_date' => 'datetime',
        'starts_at'    => 'datetime',
        'ends_at'      => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Appointment $appointment) {
            if (blank($appointment->created_by) && auth()->check()) {
                $appointment->created_by = (string) auth()->id();
            }
        });

        // Isi no_urut otomatis bila belum ada (saat data dibuat).
        static::saving(function (Appointment $appointment) {
            if (blank($appointment->no_urut)) {
                $appointment->no_urut = static::generateNoUrut($appointment->booking_date, $appointment->branch_id);
            }
        });
    }

    /**
     * Nomor pendaftaran dengan format `APP-yymmdd-nnn` (mis. APP-261219-001).
     * Nomor urut dimulai dari 1 dan direset setiap hari mengikuti tanggal
     * `$date` (default: tanggal booking, bila kosong memakai tanggal hari ini).
     * Penomoran dihitung terpisah per cabang (`$cabangId`), sehingga nomor
     * seperti 001 dapat muncul kembali pada cabang yang berbeda.
     */
    public static function generateNoUrut($date = null, $cabangId = null): string
    {
        $prefix = 'APP-' . ($date ? \Illuminate\Support\Carbon::parse($date) : now())->format('ymd');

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

    /** Relasi ke mitra pada database pusat (mitras.uuid). */
    public function mitra(): BelongsTo
    {
        return $this->belongsTo(\Modules\Mitra\Models\Mitra::class, 'mitras', 'uuid');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(\Modules\Pelanggan\Models\Pelanggan::class, 'patient_id');
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(\Modules\Pelanggan\Models\Pelanggan::class, 'pelanggan_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(\Modules\Cabang\Models\Cabang::class, 'branch_id');
    }

    /** Relasi ke agenda/event (tabel events) pada database mitra. */
    public function event(): BelongsTo
    {
        return $this->belongsTo(\Modules\Events\Models\Event::class, 'events_id');
    }

    public function staffUser(): BelongsTo
    {
        return $this->belongsTo(\Modules\User\Models\User::class, 'staff_user_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(AppointmentStatus::class, 'status_id');
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(AppointmentServiceType::class, 'service_type_id');
    }

    /** Catatan konsultasi untuk janji temu ini (menu Konsultasi). */
    public function consultation(): HasOne
    {
        return $this->hasOne(\Modules\Consultation\Models\Consultation::class, 'appointment_id');
    }

    /** Pemeriksaan LBA untuk janji temu ini (menu Pemeriksaan LBA). */
    public function examination(): HasOne
    {
        return $this->hasOne(\Modules\Lba\Models\LbaExamination::class, 'appointment_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(AppointmentStatusHistory::class, 'appointment_id');
    }

    public function latestStatusHistory(): HasOne
    {
        return $this->hasOne(AppointmentStatusHistory::class, 'appointment_id')->latestOfMany('changed_at');
    }
}
