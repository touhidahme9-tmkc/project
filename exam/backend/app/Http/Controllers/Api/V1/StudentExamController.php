<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Services\ExamEngineService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentExamController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly ExamEngineService $engine) {}

    public function index(Request $request): JsonResponse
    {
        $student = $request->user()->student;
        if (!$student) {
            return $this->error('Student profile not found.', 404, 'STUDENT_NOT_FOUND');
        }

        $exams = Exam::with(['subject:id,name', 'settings', 'assignments'])
            ->withCount('examQuestions')
            ->where('institution_id', $student->institution_id)
            ->whereIn('status', ['published', 'ongoing', 'completed'])
            ->latest()
            ->get()
            ->map(function (Exam $exam) use ($student) {
                [$eligible, $reason] = $this->engine->isStudentEligible($exam, $student);
                $attempts = ExamAttempt::where('exam_id', $exam->id)
                    ->where('student_id', $student->id)
                    ->latest()
                    ->get();

                $activeAttempt = $attempts->firstWhere('status', 'in_progress');
                $completedCount = $attempts->whereIn('status', ['submitted', 'auto_submitted'])->count();
                $maxAttempts = $exam->settings?->max_attempts ?? 1;

                return [
                    'id' => $exam->id,
                    'title' => $exam->title,
                    'code' => $exam->code,
                    'category' => $exam->category,
                    'subject' => $exam->subject?->name,
                    'starts_at' => $exam->starts_at,
                    'ends_at' => $exam->ends_at,
                    'duration_minutes' => $exam->duration_minutes,
                    'total_marks' => (float) $exam->total_marks,
                    'total_questions' => $exam->exam_questions_count,
                    'status' => $exam->status,
                    'requires_access_code' => $exam->requires_access_code,
                    'eligible' => $eligible,
                    'ineligible_reason' => $reason,
                    'attempts_used' => $completedCount,
                    'max_attempts' => $maxAttempts,
                    'has_in_progress' => $activeAttempt !== null,
                    'active_attempt_id' => $activeAttempt?->id,
                    'can_start' => $eligible && ($activeAttempt !== null || $completedCount < $maxAttempts),
                ];
            });

        return $this->success($exams, 'Student examinations retrieved.');
    }

    public function instructions(Request $request, Exam $exam): JsonResponse
    {
        $student = $request->user()->student;
        if (!$student || $student->institution_id !== $exam->institution_id) {
            return $this->error('Unauthorized.', 403, 'FORBIDDEN');
        }

        [$eligible, $reason] = $this->engine->isStudentEligible($exam->load('assignments'), $student);
        $exam->load(['subject:id,name', 'settings'])->loadCount('examQuestions');

        $completedCount = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->whereIn('status', ['submitted', 'auto_submitted'])
            ->count();

        $activeAttempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->where('status', 'in_progress')
            ->first();

        return $this->success([
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'code' => $exam->code,
                'category' => $exam->category,
                'subject' => $exam->subject?->name,
                'instructions' => $exam->instructions,
                'duration_minutes' => $exam->duration_minutes,
                'total_marks' => (float) $exam->total_marks,
                'total_questions' => $exam->exam_questions_count,
                'passing_percentage' => (float) $exam->passing_percentage,
                'requires_access_code' => $exam->requires_access_code,
                'settings' => $exam->settings,
            ],
            'eligible' => $eligible,
            'ineligible_reason' => $reason,
            'attempts_used' => $completedCount,
            'max_attempts' => $exam->settings?->max_attempts ?? 1,
            'active_attempt_id' => $activeAttempt?->id,
        ]);
    }

    public function start(Request $request, Exam $exam): JsonResponse
    {
        $student = $request->user()->student;
        if (!$student || $student->institution_id !== $exam->institution_id) {
            return $this->error('Unauthorized.', 403, 'FORBIDDEN');
        }

        $request->validate([
            'instructions_acknowledged' => ['required', 'accepted'],
            'access_code' => ['nullable', 'string', 'max:30'],
        ]);

        [$eligible, $reason] = $this->engine->isStudentEligible($exam->load('assignments'), $student);
        if (!$eligible) {
            return $this->error($reason ?? 'You are not eligible for this examination.', 403, 'NOT_ELIGIBLE');
        }

        $attempt = $this->engine->startOrResume($exam, $student, $request, $request->input('access_code'));

        return $this->success($this->engine->getSafeAttemptState($attempt), 'Examination session started.');
    }

    public function state(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $student = $request->user()->student;
        if (!$student || $attempt->student_id !== $student->id) {
            return $this->error('Unauthorized.', 403, 'FORBIDDEN');
        }

        return $this->success($this->engine->getSafeAttemptState($attempt));
    }

    public function saveAnswer(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $student = $request->user()->student;
        if (!$student || $attempt->student_id !== $student->id) {
            return $this->error('Unauthorized.', 403, 'FORBIDDEN');
        }

        $validated = $request->validate([
            'attempt_question_id' => ['required', 'integer'],
            'answer_payload' => ['nullable', 'array'],
            'answer_text' => ['nullable', 'string'],
            'is_answered' => ['required', 'boolean'],
            'is_marked_for_review' => ['nullable', 'boolean'],
            'client_sequence' => ['nullable', 'integer', 'min:0'],
            'client_saved_at' => ['nullable', 'date'],
        ]);

        $result = $this->engine->saveAnswer($attempt, $validated);

        if ($result['conflict']) {
            return $this->error($result['message'], 409, 'ATTEMPT_CLOSED');
        }

        return $this->success($result, 'Answer saved.');
    }

    public function heartbeat(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $student = $request->user()->student;
        if (!$student || $attempt->student_id !== $student->id) {
            return $this->error('Unauthorized.', 403, 'FORBIDDEN');
        }

        $sessionToken = $request->input('session_token');
        $concurrentDetected = $sessionToken && $attempt->active_session_token && $sessionToken !== $attempt->active_session_token;

        if ($concurrentDetected) {
            $this->engine->logIncident(
                $attempt,
                'concurrent_session',
                'high',
                'Multiple active browser sessions detected for this attempt.',
                ['ip' => $request->ip()]
            );
        }

        $attempt->update(['last_activity_at' => now()]);
        $remaining = max(0, now()->diffInSeconds($attempt->expires_at, false));

        if ($remaining === 0 && $attempt->status === 'in_progress') {
            $this->engine->submitAttempt($attempt, null, 'auto_submitted');
            $attempt->refresh();
        }

        return $this->success([
            'status' => $attempt->status,
            'server_time' => now()->toIso8601String(),
            'remaining_seconds' => $remaining,
            'concurrent_session_detected' => $concurrentDetected,
        ]);
    }

    public function logEvent(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $student = $request->user()->student;
        if (!$student || $attempt->student_id !== $student->id) {
            return $this->error('Unauthorized.', 403, 'FORBIDDEN');
        }

        $validated = $request->validate([
            'event_type' => ['required', 'string', 'max:60'],
            'payload' => ['nullable', 'array'],
        ]);

        $this->engine->logActivity($attempt, $validated['event_type'], $validated['payload'] ?? [], $request->ip());

        if (in_array($validated['event_type'], ['tab_hidden', 'window_blur', 'fullscreen_exited'], true)) {
            $this->engine->logIncident(
                $attempt,
                $validated['event_type'],
                'low',
                'Browser focus/visibility change recorded.',
                $validated['payload'] ?? []
            );
        }

        return $this->success(null, 'Event logged.');
    }

    public function submit(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $student = $request->user()->student;
        if (!$student || $attempt->student_id !== $student->id) {
            return $this->error('Unauthorized.', 403, 'FORBIDDEN');
        }

        $result = $this->engine->submitAttempt($attempt, $request->input('idempotency_key'));

        return $this->success([
            'already_submitted' => $result['already_submitted'],
            'status' => $result['attempt']->status,
            'submitted_at' => $result['attempt']->submitted_at?->toIso8601String(),
        ], $result['already_submitted'] ? 'Examination was already submitted.' : 'Examination submitted successfully.');
    }
}
