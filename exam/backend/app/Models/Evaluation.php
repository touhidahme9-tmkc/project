<?php

namespace App\Models;

use App\Traits\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluation extends Model
{
    use BelongsToInstitution;

    protected $fillable = [
        'institution_id', 'exam_attempt_id', 'evaluator_id', 'status',
        'auto_marks', 'manual_marks', 'total_obtained_marks', 'completed_at',
    ];

    protected $casts = [
        'auto_marks' => 'decimal:2',
        'manual_marks' => 'decimal:2',
        'total_obtained_marks' => 'decimal:2',
        'completed_at' => 'datetime',
    ];

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(EvaluationDetail::class);
    }
}
