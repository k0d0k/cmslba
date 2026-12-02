<?php

namespace Modules\Assessment\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentAnswer extends Model
{
    use HasUlids;

    protected $table = 'assessment_answers';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['answer_value' => 'array', 'numeric_value' => 'decimal:4', 'boolean_value' => 'boolean', 'examined_at' => 'datetime'];
    }

    public function assessment()
    {
        return $this->belongsTo(PatientAssessment::class, 'assessment_id');
    }

    public function question()
    {
        return $this->belongsTo(AssessmentQuestion::class, 'question_id');
    }

    public function attachments()
    {
        return $this->hasMany(AssessmentAttachment::class, 'answer_id');
    }
}
