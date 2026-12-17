<?php

namespace App\Http\Controllers;

use App\Models\Institution;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function resolveInstitutionId(Request $request): int
    {
        $user = $request->user();
        if ($user && !$user->isSuperAdmin() && $user->institution_id) {
            return (int) $user->institution_id;
        }

        if ($request->filled('institution_id')) {
            return $request->integer('institution_id');
        }

        if ($user && $user->institution_id) {
            return (int) $user->institution_id;
        }

        $fallbackId = Institution::where('status', 'active')->value('id') ?? Institution::value('id');
        if (!$fallbackId) {
            abort(422, 'No active institution found. Please create an institution first.');
        }

        return (int) $fallbackId;
    }
}
