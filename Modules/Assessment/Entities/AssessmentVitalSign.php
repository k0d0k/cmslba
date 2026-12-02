<?php

namespace Modules\Assessment\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentVitalSign extends Model
{
    use HasUlids;

    protected $table = 'assessment_vital_signs';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['systolic' => 'decimal:2', 'diastolic' => 'decimal:2', 'heart_rate' => 'decimal:2', 'respiratory_rate' => 'decimal:2', 'temperature' => 'decimal:2', 'oxygen_saturation' => 'decimal:2', 'height' => 'decimal:2', 'weight' => 'decimal:2', 'bmi' => 'decimal:2', 'recorded_at' => 'datetime'];
    }

    public function assessment()
    {
        return $this->belongsTo(PatientAssessment::class, 'assessment_id');
    }
}
