<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionAttachment extends Model
{
    protected $fillable = ['question_version_id', 'file_name', 'file_path', 'mime_type', 'file_size'];
}
