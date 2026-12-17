<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionOption extends Model
{
    protected $fillable = [
        'question_version_id', 'option_key', 'content', 'image_url', 'is_correct', 'sort_order',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
    ];

    public function version(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class, 'question_version_id');
    }
}
