<?php

namespace Modules\Assessment\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentPlan extends Model
{
    use HasUlids;

    protected $table = 'assessment_plans';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime'];
    }

    public function assessment()
    {
        return $this->belongsTo(PatientAssessment::class, 'assessment_id');
    }
}
