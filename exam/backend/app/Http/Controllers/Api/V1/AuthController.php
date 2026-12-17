<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Institution;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use ApiResponse;

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'otp' => ['nullable', 'string', 'max:10'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $throttleKey = Str::lower($request->email) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return $this->error("Too many login attempts. Please retry in {$seconds} seconds.", 429, 'RATE_LIMITED');
        }

        $user = User::with(['roles', 'institution', 'student'])->where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            AuditService::log('auth.login_failed', User::class, $user?->id, null, ['email' => $request->email], $user?->institution_id);
            return $this->error('Invalid email or password.', 401, 'INVALID_CREDENTIALS');
        }

        if ($user->status !== 'active') {
            return $this->error("Account is {$user->status}. Please contact your administrator.", 403, 'ACCOUNT_INACTIVE');
        }

        if ($user->institution_id && $user->institution && $user->institution->status !== 'active' && !$user->isSuperAdmin()) {
            return $this->error('Your institution is currently suspended.', 403, 'INSTITUTION_SUSPENDED');
        }

        // Optional 2FA flow for admins/users with 2FA enabled
        if ($user->two_factor_enabled) {
            if (!$request->filled('otp')) {
                $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
                $user->update([
                    'two_factor_otp' => Hash::make($otp),
                    'two_factor_otp_expires_at' => now()->addMinutes(10),
                ]);

                return $this->success([
                    'requires_2fa' => true,
                    'demo_otp_hint' => app()->environment('local', 'testing') ? $otp : null,
                ], 'Two-factor authentication code required.', 200);
            }

            if (
                !$user->two_factor_otp ||
                !$user->two_factor_otp_expires_at ||
                $user->two_factor_otp_expires_at->isPast() ||
                !Hash::check($request->otp, $user->two_factor_otp)
            ) {
                RateLimiter::hit($throttleKey, 60);
                return $this->error('Invalid or expired 2FA code.', 401, 'INVALID_2FA_OTP');
            }

            $user->update(['two_factor_otp' => null, 'two_factor_otp_expires_at' => null]);
        }

        RateLimiter::clear($throttleKey);
        $user->update(['last_login_at' => now()]);

        $token = $user->createToken($request->input('device_name', 'web-portal'))->plainTextToken;
        AuditService::log('auth.login', User::class, $user->id, null, ['ip' => $request->ip()], $user->institution_id);

        return $this->success([
            'token' => $token,
            'user' => $this->formatUser($user),
        ], 'Logged in successfully.');
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'institution_code' => ['required', 'string', 'exists:institutions,code'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'student_code' => ['nullable', 'string', 'max:60'],
            'roll_number' => ['nullable', 'string', 'max:60'],
            'admission_number' => ['nullable', 'string', 'max:60'],
        ]);

        $institution = Institution::with('settings')->where('code', $validated['institution_code'])->firstOrFail();

        if ($institution->status !== 'active') {
            return $this->error('Institution is not accepting registrations.', 403, 'INSTITUTION_INACTIVE');
        }

        if ($institution->settings && !$institution->settings->allow_student_registration) {
            return $this->error('Self-registration is disabled for this institution.', 403, 'REGISTRATION_DISABLED');
        }

        $user = DB::transaction(function () use ($validated, $institution) {
            $user = User::create([
                'institution_id' => $institution->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'status' => 'active',
            ]);

            $studentRole = Role::where('slug', 'student')->whereNull('institution_id')->first();
            if ($studentRole) {
                $user->roles()->attach($studentRole->id);
            }

            Student::create([
                'institution_id' => $institution->id,
                'user_id' => $user->id,
                'student_code' => $validated['student_code'] ?? ('STU-' . strtoupper(Str::random(6))),
                'roll_number' => $validated['roll_number'] ?? null,
                'admission_number' => $validated['admission_number'] ?? null,
            ]);

            return $user;
        });

        $user->load(['roles', 'institution', 'student']);
        $token = $user->createToken('web-portal')->plainTextToken;
        AuditService::log('auth.student_registered', User::class, $user->id, null, ['email' => $user->email], $institution->id);

        return $this->success([
            'token' => $token,
            'user' => $this->formatUser($user),
        ], 'Registration successful.', 201);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['roles', 'institution.settings', 'student', 'examiner']);
        return $this->success($this->formatUser($user), 'Authenticated user profile.');
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->currentAccessToken()?->delete();
        AuditService::log('auth.logout', User::class, $user->id);
        return $this->success(null, 'Logged out successfully.');
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        if (!Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => ['Current password is incorrect.']]);
        }

        $user->update(['password' => $validated['password']]);
        AuditService::log('auth.password_changed', User::class, $user->id);

        return $this->success(null, 'Password updated successfully.');
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', $request->email)->first();

        if ($user) {
            $token = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($token), 'created_at' => now()]
            );
            AuditService::log('auth.password_reset_requested', User::class, $user->id, null, null, $user->institution_id);

            return $this->success([
                'reset_token_hint' => app()->environment('local', 'testing') ? $token : null,
            ], 'If an account matches that email, a password reset link has been sent.');
        }

        return $this->success(null, 'If an account matches that email, a password reset link has been sent.');
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $validated['email'])->first();
        if (!$record || !Hash::check($validated['token'], $record->token)) {
            return $this->error('Invalid or expired password reset token.', 422, 'INVALID_RESET_TOKEN');
        }

        $user = User::where('email', $validated['email'])->firstOrFail();
        $user->update(['password' => $validated['password']]);
        DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

        AuditService::log('auth.password_reset', User::class, $user->id, null, null, $user->institution_id);
        return $this->success(null, 'Password has been reset successfully.');
    }

    public function toggle2fa(Request $request): JsonResponse
    {
        $request->validate(['enabled' => ['required', 'boolean']]);
        $user = $request->user();
        $user->update(['two_factor_enabled' => $request->boolean('enabled')]);
        AuditService::log('auth.2fa_toggled', User::class, $user->id, null, ['enabled' => $user->two_factor_enabled]);

        return $this->success(['two_factor_enabled' => $user->two_factor_enabled], 'Two-factor authentication updated.');
    }

    public function sessions(Request $request): JsonResponse
    {
        $currentId = $request->user()->currentAccessToken()?->id;
        $tokens = $request->user()->tokens()->select(['id', 'name', 'last_used_at', 'created_at'])->latest()->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'last_used_at' => $t->last_used_at,
                'created_at' => $t->created_at,
                'is_current' => $t->id === $currentId,
            ]);

        return $this->success($tokens, 'Active sessions retrieved.');
    }

    public function revokeSession(Request $request, int $tokenId): JsonResponse
    {
        $deleted = $request->user()->tokens()->where('id', $tokenId)->delete();
        if (!$deleted) {
            return $this->error('Session not found.', 404, 'NOT_FOUND');
        }
        return $this->success(null, 'Session revoked.');
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'institution_id' => $user->institution_id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar_url' => $user->avatar_url,
            'status' => $user->status,
            'two_factor_enabled' => $user->two_factor_enabled,
            'last_login_at' => $user->last_login_at,
            'roles' => $user->roles->map(fn ($r) => [
                'id' => $r->id,
                'name' => $r->name,
                'slug' => $r->slug,
            ]),
            'permissions' => $user->allPermissionSlugs(),
            'institution' => $user->institution,
            'student' => $user->student,
            'examiner' => $user->examiner,
        ];
    }
}
