<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait BelongsToInstitution
{
    protected static function bootBelongsToInstitution(): void
    {
        static::creating(function ($model) {
            if (empty($model->institution_id) && Auth::check() && Auth::user()->institution_id) {
                $model->institution_id = Auth::user()->institution_id;
            }
        });

        static::addGlobalScope('institution', function (Builder $builder) {
            if (!Auth::check()) {
                return;
            }

            $user = Auth::user();
            if ($user && !$user->isSuperAdmin() && $user->institution_id) {
                $builder->where($builder->getModel()->getTable() . '.institution_id', $user->institution_id);
            }
        });
    }
}
