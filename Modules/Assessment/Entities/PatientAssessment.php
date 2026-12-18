<?php

namespace Modules\Assessment\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatientAssessment extends AssessmentModel
{
    use HasUlids;

    protected $table = 'patient_assessments';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['assessment_date' => 'datetime', 'started_at' => 'datetime', 'completed_at' => 'datetime', 'approved_at' => 'datetime'];
    }

    public function template()
    {
        return $this->belongsTo(AssessmentTemplate::class, 'template_id');
    }

    public function templateVersion()
    {
        return $this->belongsTo(AssessmentTemplateVersion::class, 'template_version_id');
    }

    public function pelanggan()
    {
        return $this->belongsTo(\Modules\Pelanggan\Models\Pelanggan::class, 'pelanggan_id');
    }

    public function branch()
    {
        return $this->belongsTo(\Modules\Cabang\Models\Cabang::class, 'branch_id');
    }

    public function appointment()
    {
        return $this->belongsTo(\Modules\Appointments\Models\Appointment::class, 'appointment_id');
    }

    public function answers()
    {
        return $this->hasMany(AssessmentAnswer::class, 'assessment_id');
    }

    public function vitalSigns()
    {
        return $this->hasMany(AssessmentVitalSign::class, 'assessment_id')->orderBy('recorded_at');
    }

    public function diagnoses()
    {
        return $this->hasMany(AssessmentDiagnosis::class, 'assessment_id');
    }

    public function plans()
    {
        return $this->hasMany(AssessmentPlan::class, 'assessment_id');
    }

    public function attachments()
    {
        return $this->hasMany(AssessmentAttachment::class, 'assessment_id');
    }
}
