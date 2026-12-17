<?php

namespace App\Models;

use App\Traits\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamIncident extends Model
{
    use BelongsToInstitution;

    protected $fillable = [
        'institution_id', 'exam_id', 'exam_attempt_id', 'student_id',
        'incident_type', 'severity', 'description', 'metadata',
        'review_status', 'reviewed_by', 'review_notes', 'reviewed_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
