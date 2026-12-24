<?php

namespace Modules\Resep\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\User\Models\User;

/**
 * Riwayat perubahan status resep (audit per status), meniru pola
 * `AppointmentStatusHistory`. Status resep disimpan sebagai string
 * (draft/ready/dispensed/cancelled).
 */
class PatientResepStatusHistory extends Model
{
    use HasUlids;

    protected $connection = 'tenant';

    protected $table = 'patient_resep_status_histories';

    protected $fillable = [
        'patient_resep_id', 'from_status', 'to_status', 'changed_by', 'note', 'changed_at',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
    ];

    public function resep(): BelongsTo
    {
        return $this->belongsTo(PatientResep::class, 'patient_resep_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
