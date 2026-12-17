<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Examiner;
use App\Models\ExaminerAssignment;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\AuditService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserManagementController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $auth = $request->user();
        $query = User::with(['roles:id,name,slug', 'student.enrollments.batch', 'examiner']);

        if (!$auth->isSuperAdmin()) {
            $query->where('institution_id', $auth->institution_id);
        } elseif ($request->filled('institution_id')) {
            $query->where('institution_id', $request->integer('institution_id'));
        }

        if ($request->filled('role')) {
            $role = $request->input('role');
            $query->whereHas('roles', fn ($q) => $q->where('slug', $role));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%"));
        }

        return $this->paginated($query->latest()->paginate($request->integer('per_page', 20)));
    }

    public function store(Request $request): JsonResponse
    {
        $auth = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
            'role_slug' => ['required', 'in:institution_admin,examiner,invigilator,student'],
            'institution_id' => ['nullable', 'integer', 'exists:institutions,id'],
            'student_code' => ['nullable', 'string', 'max:60'],
            'roll_number' => ['nullable', 'string', 'max:60'],
            'admission_number' => ['nullable', 'string', 'max:60'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'batch_id' => ['nullable', 'integer', 'exists:batches,id'],
            'employee_code' => ['nullable', 'string', 'max:60'],
            'department' => ['nullable', 'string', 'max:120'],
            'designation' => ['nullable', 'string', 'max:120'],
        ]);

        $institutionId = $this->resolveInstitutionId($request);

        $user = DB::transaction(function () use ($validated, $institutionId) {
            $user = User::create([
                'institution_id' => $institutionId,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'status' => 'active',
                'email_verified_at' => now(),
            ]);

            $role = Role::where('slug', $validated['role_slug'])->whereNull('institution_id')->firstOrFail();
            $user->roles()->attach($role->id);

            if ($validated['role_slug'] === 'student') {
                $student = Student::create([
                    'institution_id' => $institutionId,
                    'user_id' => $user->id,
                    'student_code' => $validated['student_code'] ?? ('STU-' . strtoupper(Str::random(6))),
                    'roll_number' => $validated['roll_number'] ?? null,
                    'admission_number' => $validated['admission_number'] ?? null,
                ]);

                if (!empty($validated['batch_id']) || !empty($validated['course_id'])) {
                    StudentEnrollment::create([
                        'institution_id' => $institutionId,
                        'student_id' => $student->id,
                        'course_id' => $validated['course_id'] ?? null,
                        'class_id' => $validated['class_id'] ?? null,
                        'batch_id' => $validated['batch_id'] ?? null,
                        'status' => 'active',
                    ]);
                }
            } elseif ($validated['role_slug'] === 'examiner') {
                Examiner::create([
                    'institution_id' => $institutionId,
                    'user_id' => $user->id,
                    'employee_code' => $validated['employee_code'] ?? ('EXM-' . strtoupper(Str::random(5))),
                    'department' => $validated['department'] ?? null,
                    'designation' => $validated['designation'] ?? null,
                ]);
            }

            return $user;
        });

        AuditService::log('user.created', User::class, $user->id, null, ['role' => $validated['role_slug']], $institutionId);

        return $this->success($user->load(['roles', 'student', 'examiner']), 'User created successfully.', 201);
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        $auth = $request->user();
        if (!$auth->isSuperAdmin() && $user->institution_id !== $auth->institution_id) {
            return $this->error('Unauthorized.', 403, 'FORBIDDEN');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:active,suspended,pending'],
        ]);

        $old = $user->status;
        $user->update(['status' => $validated['status']]);
        AuditService::log('user.status_updated', User::class, $user->id, ['status' => $old], ['status' => $user->status], $user->institution_id);

        return $this->success($user, 'User status updated.');
    }

    public function importStudents(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'batch_id' => ['nullable', 'integer', 'exists:batches,id'],
        ]);

        $auth = $request->user();
        $institutionId = $this->resolveInstitutionId($request);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = fgetcsv($handle);
        if (!$header) {
            return $this->error('Empty CSV file.', 422, 'EMPTY_CSV');
        }

        $header = array_map(fn ($h) => strtolower(trim($h)), $header);
        $studentRole = Role::where('slug', 'student')->whereNull('institution_id')->firstOrFail();
        $created = 0;
        $errors = [];
        $rowNum = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            if (count($row) !== count($header)) {
                $errors[] = "Row {$rowNum}: column count mismatch.";
                continue;
            }
            $data = array_combine($header, $row);
            $email = trim($data['email'] ?? '');
            $name = trim($data['name'] ?? '');

            if (!$email || !$name || User::where('email', $email)->exists()) {
                $errors[] = "Row {$rowNum}: invalid or duplicate email ({$email}).";
                continue;
            }

            DB::transaction(function () use ($data, $email, $name, $institutionId, $studentRole, $request) {
                $user = User::create([
                    'institution_id' => $institutionId,
                    'name' => $name,
                    'email' => $email,
                    'phone' => $data['phone'] ?? null,
                    'password' => $data['password'] ?? 'Password@123',
                    'status' => 'active',
                ]);
                $user->roles()->attach($studentRole->id);

                $student = Student::create([
                    'institution_id' => $institutionId,
                    'user_id' => $user->id,
                    'student_code' => !empty($data['student_code']) ? $data['student_code'] : ('STU-' . strtoupper(Str::random(6))),
                    'roll_number' => $data['roll_number'] ?? null,
                    'admission_number' => $data['admission_number'] ?? null,
                ]);

                if ($request->filled('batch_id')) {
                    StudentEnrollment::create([
                        'institution_id' => $institutionId,
                        'student_id' => $student->id,
                        'batch_id' => $request->integer('batch_id'),
                        'status' => 'active',
                    ]);
                }
            });
            $created++;
        }
        fclose($handle);

        AuditService::log('students.bulk_imported', Student::class, null, null, ['created' => $created, 'errors_count' => count($errors)], $institutionId);

        return $this->success(['imported' => $created, 'errors' => $errors], "Imported {$created} students.");
    }

    public function exportStudents(Request $request): StreamedResponse
    {
        $auth = $request->user();
        $query = Student::with('user:id,name,email,phone,status');
        if (!$auth->isSuperAdmin()) {
            $query->where('institution_id', $auth->institution_id);
        }
        $students = $query->get();

        return response()->streamDownload(function () use ($students) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['student_code', 'name', 'email', 'phone', 'roll_number', 'admission_number', 'status']);
            foreach ($students as $s) {
                fputcsv($out, [
                    $s->student_code,
                    $s->user?->name,
                    $s->user?->email,
                    $s->user?->phone,
                    $s->roll_number,
                    $s->admission_number,
                    $s->user?->status,
                ]);
            }
            fclose($out);
        }, 'students_export.csv', ['Content-Type' => 'text/csv']);
    }

    public function assignExaminer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'examiner_id' => ['required', 'integer', 'exists:examiners,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'batch_id' => ['nullable', 'integer', 'exists:batches,id'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
        ]);

        $assignment = ExaminerAssignment::create([
            'institution_id' => $this->resolveInstitutionId($request),
            ...$validated,
        ]);

        return $this->success($assignment, 'Examiner assigned.', 201);
    }
}
