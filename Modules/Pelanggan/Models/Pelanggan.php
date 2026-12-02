<?php

namespace Modules\Pelanggan\Models;

use App\Models\Concerns\HasMitraUuid;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pelanggan extends Model
{
    use HasSlug;
    use HasMitraUuid;

    protected $connection = 'tenant';

    protected $table = 'pelanggans';

    protected $fillable = [
        'mitra_uuid', 'cabang_id', 'user_id', 'name', 'slug', 'email', 'phone',
        'picture', 'address', 'birth_date', 'notes', 'is_active',
        // Data pasien/pelanggan (dipakai form kustom admin.pelanggan.form).
        'patient_number', 'sex', 'date_of_birth', 'city', 'region', 'country',
        'registered_at', 'archived_at',
    ];

    protected $casts = [
        'birth_date'    => 'date',
        'date_of_birth' => 'date',
        'registered_at' => 'datetime',
        'archived_at'   => 'datetime',
        'is_active'     => 'boolean',
    ];

    public $slug_source = 'name';

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(\Modules\Cabang\Models\Cabang::class, 'cabang_id');
    }

    /** Akun login pelanggan pada tabel users (database pusat). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\Modules\User\Models\User::class, 'user_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(\Modules\Appointments\Models\Appointment::class, 'pelanggan_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(\Modules\Assessment\Entities\PatientAssessment::class, 'pelanggan_id');
    }

    /** Konsultasi pasien (relasi ke consultations.patient_id). */
    public function consultations(): HasMany
    {
        return $this->hasMany(\Modules\Consultation\Models\Consultation::class, 'patient_id');
    }

    /** Pemeriksaan LBA pasien (relasi ke lba_examinations.patient_id). */
    public function lbaExaminations(): HasMany
    {
        return $this->hasMany(\Modules\Lba\Models\LbaExamination::class, 'patient_id');
    }

    /** Resep pasien (relasi ke patient_resep.pelanggan_id). */
    public function reseps(): HasMany
    {
        return $this->hasMany(\Modules\Resep\Models\PatientResep::class, 'pelanggan_id');
    }

    /**
     * Id role akun user yang terhubung (dipakai untuk mengisi pilihan role
     * pada form edit). Null bila belum ada akun / tanpa role.
     */
    public function getRoleAttribute(): ?int
    {
        return $this->user?->roles?->first()?->id;
    }
}
