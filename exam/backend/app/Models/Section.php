<?php

namespace App\Models;

use App\Traits\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Section extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['institution_id', 'batch_id', 'name'];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }
}
