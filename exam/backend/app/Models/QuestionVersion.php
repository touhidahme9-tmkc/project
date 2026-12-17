<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionVersion extends Model
{
    protected $fillable = [
        'question_id', 'version_number', 'title', 'content', 'passage_text',
        'equation_latex', 'explanation', 'model_answer', 'marking_rubric',
        'correct_answer', 'matching_pairs', 'max_marks', 'negative_marks',
        'estimated_time_seconds', 'case_sensitive', 'numerical_tolerance', 'created_by',
    ];

    protected $casts = [
        'marking_rubric' => 'array',
        'correct_answer' => 'array',
        'matching_pairs' => 'array',
        'max_marks' => 'decimal:2',
        'negative_marks' => 'decimal:2',
        'numerical_tolerance' => 'decimal:4',
        'case_sensitive' => 'boolean',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort_order');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(QuestionAttachment::class);
    }
}
