<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationDetail extends Model
{
    protected $fillable = [
        'evaluation_id', 'attempt_question_id', 'is_auto_evaluated', 'is_correct',
        'max_marks', 'marks_awarded', 'negative_marks_applied', 'feedback',
        'graded_by', 'graded_at',
    ];

    protected $casts = [
        'is_auto_evaluated' => 'boolean',
        'is_correct' => 'boolean',
        'max_marks' => 'decimal:2',
        'marks_awarded' => 'decimal:2',
        'negative_marks_applied' => 'decimal:2',
        'graded_at' => 'datetime',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    public function attemptQuestion(): BelongsTo
    {
        return $this->belongsTo(AttemptQuestion::class);
    }
}
