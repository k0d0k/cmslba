<?php

namespace Modules\Assessment\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentAttachment extends Model
{
    use HasUlids;

    protected $table = 'assessment_attachments';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [];
    }

    public function assessment()
    {
        return $this->belongsTo(PatientAssessment::class, 'assessment_id');
    }

    public function answer()
    {
        return $this->belongsTo(AssessmentAnswer::class, 'answer_id');
    }
}
