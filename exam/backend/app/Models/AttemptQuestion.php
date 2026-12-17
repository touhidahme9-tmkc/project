<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AttemptQuestion extends Model
{
    protected $fillable = [
        'exam_attempt_id', 'exam_question_id', 'question_version_id',
        'display_order', 'option_order', 'is_visited', 'is_marked_for_review',
        'time_spent_seconds',
    ];

    protected $casts = [
        'option_order' => 'array',
        'is_visited' => 'boolean',
        'is_marked_for_review' => 'boolean',
    ];

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function examQuestion(): BelongsTo
    {
        return $this->belongsTo(ExamQuestion::class);
    }

    public function questionVersion(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class);
    }

    public function answer(): HasOne
    {
        return $this->hasOne(AttemptAnswer::class);
    }
}
