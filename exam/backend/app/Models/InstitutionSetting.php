<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstitutionSetting extends Model
{
    protected $fillable = [
        'institution_id', 'timezone', 'date_format', 'allow_student_registration',
        'require_email_verification', 'require_admin_2fa', 'report_signatory_name',
        'report_signatory_title', 'branding_config', 'security_config',
    ];

    protected $casts = [
        'allow_student_registration' => 'boolean',
        'require_email_verification' => 'boolean',
        'require_admin_2fa' => 'boolean',
        'branding_config' => 'array',
        'security_config' => 'array',
    ];

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }
}
