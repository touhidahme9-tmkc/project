<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttemptAnswer extends Model
{
    protected $fillable = [
        'exam_attempt_id', 'attempt_question_id', 'answer_payload', 'answer_text',
        'uploaded_file_path', 'is_answered', 'client_sequence', 'client_saved_at', 'server_saved_at',
    ];

    protected $casts = [
        'answer_payload' => 'array',
        'is_answered' => 'boolean',
        'client_saved_at' => 'datetime',
        'server_saved_at' => 'datetime',
    ];

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function attemptQuestion(): BelongsTo
    {
        return $this->belongsTo(AttemptQuestion::class);
    }
}
