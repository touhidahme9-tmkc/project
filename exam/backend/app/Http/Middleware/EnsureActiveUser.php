<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Your account is currently ' . $user->status . '. Contact your administrator.',
                'error_code' => 'ACCOUNT_INACTIVE',
            ], 403);
        }

        if ($user && $user->institution_id && $user->institution && $user->institution->status !== 'active' && !$user->isSuperAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Your institution account is currently ' . $user->institution->status . '.',
                'error_code' => 'INSTITUTION_INACTIVE',
            ], 403);
        }

        return $next($request);
    }
}
