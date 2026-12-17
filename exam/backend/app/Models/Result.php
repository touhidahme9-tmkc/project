<?php

namespace App\Models;

use App\Traits\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Result extends Model
{
    use BelongsToInstitution;

    protected $fillable = [
        'institution_id', 'exam_id', 'student_id', 'exam_attempt_id',
        'total_marks', 'obtained_marks', 'percentage', 'grade',
        'correct_count', 'incorrect_count', 'unanswered_count',
        'negative_marks', 'time_taken_seconds', 'pass_status',
        'rank', 'percentile', 'subject_breakdown', 'approval_status',
        'is_published', 'published_at', 'report_number',
    ];

    protected $casts = [
        'total_marks' => 'decimal:2',
        'obtained_marks' => 'decimal:2',
        'percentage' => 'decimal:2',
        'negative_marks' => 'decimal:2',
        'percentile' => 'decimal:2',
        'subject_breakdown' => 'array',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }
}
