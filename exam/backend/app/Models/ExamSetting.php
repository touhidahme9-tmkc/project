<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamSetting extends Model
{
    protected $fillable = [
        'exam_id', 'max_attempts', 'negative_marking_enabled', 'partial_marking_enabled',
        'randomize_questions', 'randomize_options', 'allow_backward_navigation',
        'allow_answer_review', 'require_fullscreen', 'auto_submit_on_expiry',
        'allow_late_entry', 'result_visibility', 'show_correct_answers_in_review',
        'instant_practice_feedback', 'show_leaderboard', 'default_extra_time_minutes',
    ];

    protected $casts = [
        'negative_marking_enabled' => 'boolean',
        'partial_marking_enabled' => 'boolean',
        'randomize_questions' => 'boolean',
        'randomize_options' => 'boolean',
        'allow_backward_navigation' => 'boolean',
        'allow_answer_review' => 'boolean',
        'require_fullscreen' => 'boolean',
        'auto_submit_on_expiry' => 'boolean',
        'allow_late_entry' => 'boolean',
        'show_correct_answers_in_review' => 'boolean',
        'instant_practice_feedback' => 'boolean',
        'show_leaderboard' => 'boolean',
    ];
}
