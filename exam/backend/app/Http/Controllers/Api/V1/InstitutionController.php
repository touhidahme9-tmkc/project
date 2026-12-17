<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Institution;
use App\Models\InstitutionSetting;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InstitutionController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Institution::with('settings')->withCount(['users', 'students', 'exams']);

        if (!$user->isSuperAdmin()) {
            $query->where('id', $user->institution_id);
        }

        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%"));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return $this->paginated($query->latest()->paginate($request->integer('per_page', 20)));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:institutions,code'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'primary_color' => ['nullable', 'string', 'max:20'],
            'subscription_plan' => ['nullable', 'string', 'max:50'],
            'admin_name' => ['nullable', 'string', 'max:255'],
            'admin_email' => ['nullable', 'email', 'unique:users,email'],
            'admin_password' => ['nullable', 'string', 'min:8'],
        ]);

        $institution = DB::transaction(function () use ($validated) {
            $institution = Institution::create([
                'name' => $validated['name'],
                'code' => strtoupper($validated['code']),
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'primary_color' => $validated['primary_color'] ?? '#4F46E5',
                'subscription_plan' => $validated['subscription_plan'] ?? 'standard',
                'status' => 'active',
            ]);

            InstitutionSetting::create(['institution_id' => $institution->id]);

            if (!empty($validated['admin_email']) && !empty($validated['admin_password'])) {
                $admin = User::create([
                    'institution_id' => $institution->id,
                    'name' => $validated['admin_name'] ?? ($institution->name . ' Admin'),
                    'email' => $validated['admin_email'],
                    'password' => $validated['admin_password'],
                    'status' => 'active',
                ]);
                $role = Role::where('slug', 'institution_admin')->whereNull('institution_id')->first();
                if ($role) {
                    $admin->roles()->attach($role->id);
                }
            }

            return $institution;
        });

        AuditService::log('institution.created', Institution::class, $institution->id, null, $institution->toArray(), $institution->id);

        return $this->success($institution->load('settings'), 'Institution created successfully.', 201);
    }

    public function show(Request $request, Institution $institution): JsonResponse
    {
        if (!$request->user()->isSuperAdmin() && $request->user()->institution_id !== $institution->id) {
            return $this->error('Unauthorized access to institution.', 403, 'FORBIDDEN');
        }

        return $this->success($institution->load('settings')->loadCount(['users', 'students', 'examiners', 'exams']));
    }

    public function update(Request $request, Institution $institution): JsonResponse
    {
        if (!$request->user()->isSuperAdmin() && $request->user()->institution_id !== $institution->id) {
            return $this->error('Unauthorized access to institution.', 403, 'FORBIDDEN');
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'logo_url' => ['nullable', 'string', 'max:500'],
            'primary_color' => ['nullable', 'string', 'max:20'],
            'subscription_plan' => ['nullable', 'string', 'max:50'],
        ]);

        $old = $institution->toArray();
        $institution->update($validated);
        AuditService::log('institution.updated', Institution::class, $institution->id, $old, $institution->toArray(), $institution->id);

        return $this->success($institution->fresh('settings'), 'Institution updated.');
    }

    public function updateStatus(Request $request, Institution $institution): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,suspended,pending'],
        ]);

        $oldStatus = $institution->status;
        $institution->update(['status' => $validated['status']]);
        AuditService::log('institution.status_changed', Institution::class, $institution->id, ['status' => $oldStatus], ['status' => $institution->status], $institution->id);

        return $this->success($institution, 'Institution status updated.');
    }

    public function updateSettings(Request $request, Institution $institution): JsonResponse
    {
        if (!$request->user()->isSuperAdmin() && $request->user()->institution_id !== $institution->id) {
            return $this->error('Unauthorized.', 403, 'FORBIDDEN');
        }

        $validated = $request->validate([
            'timezone' => ['sometimes', 'string', 'max:64'],
            'date_format' => ['sometimes', 'string', 'max:32'],
            'allow_student_registration' => ['sometimes', 'boolean'],
            'require_email_verification' => ['sometimes', 'boolean'],
            'require_admin_2fa' => ['sometimes', 'boolean'],
            'report_signatory_name' => ['nullable', 'string', 'max:150'],
            'report_signatory_title' => ['nullable', 'string', 'max:150'],
            'branding_config' => ['nullable', 'array'],
            'security_config' => ['nullable', 'array'],
        ]);

        $settings = InstitutionSetting::updateOrCreate(
            ['institution_id' => $institution->id],
            $validated
        );

        AuditService::log('institution.settings_updated', InstitutionSetting::class, $settings->id, null, $validated, $institution->id);

        return $this->success($settings, 'Institution settings updated.');
    }
}
