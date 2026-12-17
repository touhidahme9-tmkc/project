<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamIncident;
use App\Models\ExamIntervention;
use App\Services\AuditService;
use App\Services\ExamEngineService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MonitoringController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly ExamEngineService $engine) {}

    public function liveExam(Request $request, Exam $exam): JsonResponse
    {
        $attempts = ExamAttempt::with(['student.user:id,name,email'])
            ->withCount(['answers as answered_count' => fn ($q) => $q->where('is_answered', true)])
            ->withCount('incidents')
            ->where('exam_id', $exam->id)
            ->latest('started_at')
            ->get()
            ->map(function ($a) {
                $isDisconnected = $a->status === 'in_progress' && $a->last_activity_at && $a->last_activity_at->diffInSeconds(now()) > 60;
                return [
                    'attempt_id' => $a->id,
                    'student_name' => $a->student->user->name,
                    'roll_number' => $a->student->roll_number,
                    'started_at' => $a->started_at,
                    'last_activity_at' => $a->last_activity_at,
                    'remaining_seconds' => $a->status === 'in_progress' ? max(0, now()->diffInSeconds($a->expires_at, false)) : 0,
                    'answered_count' => $a->answered_count,
                    'connection_status' => $a->status !== 'in_progress' ? 'offline' : ($isDisconnected ? 'disconnected' : 'online'),
                    'status' => $a->status,
                    'incidents_count' => $a->incidents_count,
                    'extra_time_minutes' => $a->extra_time_minutes,
                ];
            });

        $incidents = ExamIncident::with('student.user:id,name')
            ->where('exam_id', $exam->id)
            ->latest()
            ->limit(50)
            ->get();

        $summary = [
            'in_progress' => $attempts->where('status', 'in_progress')->count(),
            'disconnected' => $attempts->where('connection_status', 'disconnected')->count(),
            'submitted' => $attempts->where('status', 'submitted')->count(),
            'auto_submitted' => $attempts->where('status', 'auto_submitted')->count(),
            'total_attempts' => $attempts->count(),
        ];

        return $this->success([
            'exam' => $exam->only(['id', 'title', 'code', 'status', 'duration_minutes']),
            'summary' => $summary,
            'attempts' => $attempts->values(),
            'incidents' => $incidents,
        ]);
    }

    public function intervene(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:grant_extra_time,permit_restart,revoke_access,force_submit'],
            'extra_minutes' => ['nullable', 'integer', 'min:1', 'max:180'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        switch ($validated['action']) {
            case 'grant_extra_time':
                $mins = $validated['extra_minutes'] ?? 10;
                $attempt->update([
                    'extra_time_minutes' => $attempt->extra_time_minutes + $mins,
                    'expires_at' => $attempt->expires_at->copy()->addMinutes($mins),
                ]);
                break;

            case 'force_submit':
                $this->engine->submitAttempt($attempt, null, 'auto_submitted');
                break;

            case 'revoke_access':
                $attempt->update(['status' => 'terminated', 'submitted_at' => now()]);
                break;

            case 'permit_restart':
                $attempt->update(['status' => 'restarted', 'submitted_at' => now()]);
                break;
        }

        $intervention = ExamIntervention::create([
            'institution_id' => $attempt->institution_id,
            'exam_attempt_id' => $attempt->id,
            'performed_by' => $request->user()->id,
            'action' => $validated['action'],
            'parameters' => ['extra_minutes' => $validated['extra_minutes'] ?? null],
            'reason' => $validated['reason'],
        ]);

        AuditService::log('exam.intervention', ExamAttempt::class, $attempt->id, null, $validated);

        return $this->success($intervention, 'Intervention applied and logged.');
    }

    public function reviewIncident(Request $request, ExamIncident $incident): JsonResponse
    {
        $validated = $request->validate([
            'review_status' => ['required', 'in:dismissed,confirmed'],
            'review_notes' => ['nullable', 'string'],
        ]);

        $incident->update([
            'review_status' => $validated['review_status'],
            'review_notes' => $validated['review_notes'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return $this->success($incident, 'Incident reviewed.');
    }
}
