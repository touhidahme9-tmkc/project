<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Certificate;
use App\Models\Result;
use App\Models\Student;
use App\Services\AuditService;
use App\Traits\ApiResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CertificateController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Certificate::with(['student.user:id,name', 'exam:id,title,code']);

        if ($user->hasRole('student') && $user->student) {
            $query->where('student_id', $user->student->id);
        }

        return $this->paginated($query->latest('issued_at')->paginate($request->integer('per_page', 20)));
    }

    public function issue(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'exam_id' => ['nullable', 'integer', 'exists:exams,id'],
            'result_id' => ['nullable', 'integer', 'exists:results,id'],
            'type' => ['required', 'in:completion,achievement,participation,merit,custom'],
            'title' => ['required', 'string', 'max:255'],
            'template_key' => ['nullable', 'string', 'max:60'],
        ]);

        $student = Student::with('user')->findOrFail($validated['student_id']);
        $code = 'CERT-' . strtoupper(Str::random(10));

        $cert = Certificate::create([
            'institution_id' => $student->institution_id,
            'student_id' => $student->id,
            'exam_id' => $validated['exam_id'] ?? null,
            'result_id' => $validated['result_id'] ?? null,
            'type' => $validated['type'],
            'title' => $validated['title'],
            'verification_code' => $code,
            'template_key' => $validated['template_key'] ?? 'classic',
            'issued_at' => now(),
            'issued_by' => $request->user()->id,
        ]);

        if ($student->user_id) {
            AppNotification::create([
                'institution_id' => $student->institution_id,
                'user_id' => $student->user_id,
                'event_type' => 'certificate.issued',
                'title' => 'Certificate Issued',
                'body' => "You have been awarded: {$cert->title} ({$code}).",
                'data' => ['certificate_id' => $cert->id, 'verification_code' => $code],
            ]);
        }

        AuditService::log('certificate.issued', Certificate::class, $cert->id);

        return $this->success($cert, 'Certificate issued successfully.', 201);
    }

    public function download(Request $request, Certificate $certificate)
    {
        $user = $request->user();
        if ($user->hasRole('student') && $user->student?->id !== $certificate->student_id) {
            return $this->error('Unauthorized.', 403, 'FORBIDDEN');
        }

        $certificate->load(['institution.settings', 'student.user', 'exam']);
        $pdf = Pdf::loadView('pdf.certificate', ['certificate' => $certificate])->setPaper('a4', 'landscape');

        return $pdf->download("certificate-{$certificate->verification_code}.pdf");
    }

    public function verifyPublic(string $code): JsonResponse
    {
        $cert = Certificate::withoutGlobalScope('institution')
            ->with(['institution:id,name,code', 'student.user:id,name', 'exam:id,title,code'])
            ->where('verification_code', $code)
            ->first();

        if ($cert) {
            return $this->success([
                'valid' => true,
                'kind' => 'certificate',
                'verification_code' => $cert->verification_code,
                'title' => $cert->title,
                'type' => $cert->type,
                'recipient_name' => $cert->student->user->name,
                'institution_name' => $cert->institution->name,
                'exam_title' => $cert->exam?->title,
                'issued_at' => $cert->issued_at->toDateString(),
            ], 'Certificate verified.');
        }

        $result = Result::withoutGlobalScope('institution')
            ->with(['institution:id,name', 'student.user:id,name', 'exam:id,title,code'])
            ->where('report_number', $code)
            ->where('is_published', true)
            ->first();

        if ($result) {
            return $this->success([
                'valid' => true,
                'kind' => 'report_card',
                'verification_code' => $result->report_number,
                'recipient_name' => $result->student->user->name,
                'institution_name' => $result->institution->name,
                'exam_title' => $result->exam->title,
                'percentage' => (float) $result->percentage,
                'grade' => $result->grade,
                'pass_status' => $result->pass_status,
                'issued_at' => $result->published_at?->toDateString(),
            ], 'Report card verified.');
        }

        return $this->error('Verification code not found.', 404, 'INVALID_VERIFICATION_CODE');
    }
}
