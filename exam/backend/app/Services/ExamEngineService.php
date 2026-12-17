<?php

namespace App\Services;

use App\Models\AttemptAnswer;
use App\Models\AttemptQuestion;
use App\Models\Exam;
use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\ExamIncident;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExamEngineService
{
    public function __construct(private readonly EvaluationEngineService $evaluator) {}

    public function isStudentEligible(Exam $exam, Student $student): array
    {
        if (!in_array($exam->status, ['published', 'ongoing'], true)) {
            return [false, 'This examination is not currently published.'];
        }

        $now = now();
        if ($exam->starts_at && $now->lt($exam->starts_at)) {
            return [false, 'This examination has not started yet.'];
        }
        if ($exam->ends_at && $now->gt($exam->ends_at)) {
            return [false, 'The examination window has closed.'];
        }

        // Check assignments (if any assignments exist, student must match at least one)
        $assignments = $exam->assignments;
        if ($assignments->isNotEmpty()) {
            $enrollments = $student->enrollments()->where('status', 'active')->get();
            $groupIds = $student->groups()->pluck('student_groups.id')->all();

            $matched = $assignments->contains(function ($a) use ($student, $enrollments, $groupIds) {
                return match ($a->assignable_type) {
                    'institution' => (int) $a->assignable_id === (int) $student->institution_id,
                    'student' => (int) $a->assignable_id === (int) $student->id,
                    'student_group' => in_array((int) $a->assignable_id, $groupIds, true),
                    'course' => $enrollments->contains('course_id', (int) $a->assignable_id),
                    'class' => $enrollments->contains('class_id', (int) $a->assignable_id),
                    'batch' => $enrollments->contains('batch_id', (int) $a->assignable_id),
                    'section' => $enrollments->contains('section_id', (int) $a->assignable_id),
                    default => false,
                };
            });

            if (!$matched) {
                return [false, 'You are not assigned to this examination.'];
            }
        }

        return [true, null];
    }

    public function startOrResume(Exam $exam, Student $student, Request $request, ?string $accessCode = null): ExamAttempt
    {
        return DB::transaction(function () use ($exam, $student, $request, $accessCode) {
            $exam->load(['settings', 'examQuestions.questionVersion.options']);

            // Resume existing in-progress attempt if present
            $existing = ExamAttempt::where('exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->where('status', 'in_progress')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ($existing->expires_at->isPast()) {
                    $this->finalizeAttempt($existing, 'auto_submitted');
                } else {
                    $newToken = Str::uuid()->toString();
                    $existing->update([
                        'active_session_token' => $newToken,
                        'last_activity_at' => now(),
                    ]);
                    $this->logActivity($existing, 'attempt.resumed', ['ip' => $request->ip()], $request->ip());
                    return $existing->fresh();
                }
            }

            // Validate access code if required
            if ($exam->requires_access_code && $exam->access_code !== $accessCode) {
                abort(403, 'Invalid examination access code.');
            }

            // Validate attempt limit
            $completedCount = ExamAttempt::where('exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->whereIn('status', ['submitted', 'auto_submitted'])
                ->count();

            $maxAttempts = $exam->settings?->max_attempts ?? 1;
            if ($completedCount >= $maxAttempts) {
                abort(403, "Maximum attempts ({$maxAttempts}) reached for this examination.");
            }

            $attemptNumber = ExamAttempt::where('exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->max('attempt_number') ?? 0;
            $attemptNumber++;

            $extraMins = (int) ($student->accessibility_accommodations['extra_time_minutes'] ?? 0)
                + (int) ($exam->settings?->default_extra_time_minutes ?? 0);

            $startedAt = now();
            $durationExpiry = $startedAt->copy()->addMinutes($exam->duration_minutes + $extraMins);
            $expiresAt = ($exam->schedule_mode === 'fixed_window' && $exam->ends_at)
                ? ($durationExpiry->gt($exam->ends_at) ? $exam->ends_at->copy() : $durationExpiry)
                : $durationExpiry;

            $attempt = ExamAttempt::create([
                'institution_id' => $exam->institution_id,
                'exam_id' => $exam->id,
                'student_id' => $student->id,
                'attempt_number' => $attemptNumber,
                'status' => 'in_progress',
                'active_session_token' => Str::uuid()->toString(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'started_at' => $startedAt,
                'expires_at' => $expiresAt,
                'last_activity_at' => $startedAt,
                'extra_time_minutes' => $extraMins,
                'instructions_acknowledged' => true,
            ]);

            $examQuestions = $exam->examQuestions;
            if ($exam->settings?->randomize_questions) {
                $examQuestions = $examQuestions->shuffle()->values();
            }

            foreach ($examQuestions as $idx => $eq) {
                $optionKeys = $eq->questionVersion->options->pluck('option_key')->values()->all();
                if ($exam->settings?->randomize_options && count($optionKeys) > 1) {
                    shuffle($optionKeys);
                }

                AttemptQuestion::create([
                    'exam_attempt_id' => $attempt->id,
                    'exam_question_id' => $eq->id,
                    'question_version_id' => $eq->question_version_id,
                    'display_order' => $idx + 1,
                    'option_order' => $optionKeys,
                    'is_visited' => $idx === 0,
                ]);
            }

            $this->logActivity($attempt, 'attempt.started', ['attempt_number' => $attemptNumber], $request->ip());

            return $attempt->fresh();
        });
    }

    public function getSafeAttemptState(ExamAttempt $attempt): array
    {
        $attempt->load([
            'exam.settings',
            'exam.institution:id,name,logo_url,primary_color',
            'student.user:id,name',
            'attemptQuestions.examQuestion.section:id,title',
            'attemptQuestions.questionVersion.question:id,question_type,difficulty',
            'attemptQuestions.questionVersion.options',
            'attemptQuestions.answer',
        ]);

        $now = now();
        $remaining = max(0, $now->diffInSeconds($attempt->expires_at, false));

        $questions = $attempt->attemptQuestions->map(function ($aq) {
            $qv = $aq->questionVersion;
            $order = $aq->option_order ?? [];
            $options = $qv->options->sortBy(function ($opt) use ($order) {
                $pos = array_search($opt->option_key, $order, true);
                return $pos === false ? 999 : $pos;
            })->values()->map(fn ($o) => [
                'id' => $o->id,
                'option_key' => $o->option_key,
                'content' => $o->content,
                'image_url' => $o->image_url,
                // NEVER include is_correct in student CBT state!
            ]);

            return [
                'attempt_question_id' => $aq->id,
                'display_order' => $aq->display_order,
                'section_title' => $aq->examQuestion->section?->title,
                'question_type' => $qv->question->question_type,
                'difficulty' => $qv->question->difficulty,
                'title' => $qv->title,
                'content' => $qv->content,
                'passage_text' => $qv->passage_text,
                'equation_latex' => $qv->equation_latex,
                'marks' => (float) $aq->examQuestion->marks,
                'negative_marks' => (float) $aq->examQuestion->negative_marks,
                'is_visited' => $aq->is_visited,
                'is_marked_for_review' => $aq->is_marked_for_review,
                'options' => $options,
                'matching_prompts' => $qv->matching_pairs ? array_keys($qv->matching_pairs) : null,
                'saved_answer' => $aq->answer ? [
                    'answer_payload' => $aq->answer->answer_payload,
                    'answer_text' => $aq->answer->answer_text,
                    'is_answered' => $aq->answer->is_answered,
                    'client_sequence' => $aq->answer->client_sequence,
                    'server_saved_at' => $aq->answer->server_saved_at?->toIso8601String(),
                ] : null,
            ];
        });

        return [
            'attempt_id' => $attempt->id,
            'status' => $attempt->status,
            'session_token' => $attempt->active_session_token,
            'server_time' => $now->toIso8601String(),
            'started_at' => $attempt->started_at->toIso8601String(),
            'expires_at' => $attempt->expires_at->toIso8601String(),
            'remaining_seconds' => $remaining,
            'exam' => [
                'id' => $attempt->exam->id,
                'title' => $attempt->exam->title,
                'code' => $attempt->exam->code,
                'total_marks' => (float) $attempt->exam->total_marks,
                'institution' => $attempt->exam->institution,
                'settings' => $attempt->exam->settings,
            ],
            'student_name' => $attempt->student->user->name,
            'questions' => $questions,
        ];
    }

    public function saveAnswer(ExamAttempt $attempt, array $data): array
    {
        return DB::transaction(function () use ($attempt, $data) {
            /** @var ExamAttempt $locked */
            $locked = ExamAttempt::where('id', $attempt->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'in_progress') {
                return ['conflict' => true, 'message' => 'Examination attempt is already closed.'];
            }

            $now = now();
            $clientSavedAt = !empty($data['client_saved_at']) ? Carbon::parse($data['client_saved_at']) : $now;

            // Allow a 15-second network recovery buffer only if the answer was recorded before expiry
            if ($now->gt($locked->expires_at->copy()->addSeconds(15)) || $clientSavedAt->gt($locked->expires_at)) {
                $this->finalizeAttempt($locked, 'auto_submitted');
                return ['conflict' => true, 'message' => 'Examination time has expired. Attempt auto-submitted.'];
            }

            $aq = AttemptQuestion::where('exam_attempt_id', $locked->id)
                ->where('id', $data['attempt_question_id'])
                ->firstOrFail();

            $aq->update([
                'is_visited' => true,
                'is_marked_for_review' => $data['is_marked_for_review'] ?? $aq->is_marked_for_review,
            ]);

            $existingAnswer = AttemptAnswer::where('exam_attempt_id', $locked->id)
                ->where('attempt_question_id', $aq->id)
                ->first();

            $incomingSeq = (int) ($data['client_sequence'] ?? 0);
            if ($existingAnswer && $incomingSeq > 0 && $existingAnswer->client_sequence > $incomingSeq) {
                // Stale retry — keep newer server answer
                return [
                    'conflict' => false,
                    'stale_ignored' => true,
                    'server_saved_at' => $existingAnswer->server_saved_at?->toIso8601String(),
                    'remaining_seconds' => max(0, $now->diffInSeconds($locked->expires_at, false)),
                ];
            }

            $isAnswered = (bool) ($data['is_answered'] ?? false);
            $answer = AttemptAnswer::updateOrCreate(
                ['exam_attempt_id' => $locked->id, 'attempt_question_id' => $aq->id],
                [
                    'answer_payload' => $data['answer_payload'] ?? null,
                    'answer_text' => $data['answer_text'] ?? null,
                    'is_answered' => $isAnswered,
                    'client_sequence' => $incomingSeq,
                    'client_saved_at' => $clientSavedAt,
                    'server_saved_at' => $now,
                ]
            );

            $locked->update([
                'last_activity_at' => $now,
                'time_spent_seconds' => $locked->started_at->diffInSeconds($now),
            ]);

            return [
                'conflict' => false,
                'answer_id' => $answer->id,
                'server_saved_at' => $now->toIso8601String(),
                'remaining_seconds' => max(0, $now->diffInSeconds($locked->expires_at, false)),
            ];
        });
    }

    public function submitAttempt(ExamAttempt $attempt, ?string $idempotencyKey = null, string $targetStatus = 'submitted'): array
    {
        return DB::transaction(function () use ($attempt, $idempotencyKey, $targetStatus) {
            /** @var ExamAttempt $locked */
            $locked = ExamAttempt::where('id', $attempt->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'in_progress') {
                return [
                    'already_submitted' => true,
                    'attempt' => $locked,
                ];
            }

            $this->finalizeAttempt($locked, $targetStatus, $idempotencyKey);

            return [
                'already_submitted' => false,
                'attempt' => $locked->fresh(),
            ];
        });
    }

    public function finalizeAttempt(ExamAttempt $attempt, string $status = 'submitted', ?string $idempotencyKey = null): void
    {
        $now = now();
        $attempt->update([
            'status' => $status,
            'submitted_at' => $now,
            'last_activity_at' => $now,
            'time_spent_seconds' => min(
                $attempt->started_at->diffInSeconds($now),
                ($attempt->exam->duration_minutes + $attempt->extra_time_minutes) * 60
            ),
            'submission_idempotency_key' => $idempotencyKey,
        ]);

        $this->logActivity($attempt, "attempt.{$status}", ['submitted_at' => $now->toIso8601String()]);
        $this->evaluator->autoEvaluateAttempt($attempt);
    }

    public function logIncident(ExamAttempt $attempt, string $type, string $severity = 'low', ?string $description = null, array $metadata = []): ExamIncident
    {
        return ExamIncident::create([
            'institution_id' => $attempt->institution_id,
            'exam_id' => $attempt->exam_id,
            'exam_attempt_id' => $attempt->id,
            'student_id' => $attempt->student_id,
            'incident_type' => $type,
            'severity' => $severity,
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }

    public function logActivity(ExamAttempt $attempt, string $eventType, array $payload = [], ?string $ip = null): void
    {
        ExamActivityLog::create([
            'institution_id' => $attempt->institution_id,
            'exam_attempt_id' => $attempt->id,
            'event_type' => $eventType,
            'payload' => $payload,
            'ip_address' => $ip,
            'occurred_at' => now(),
        ]);
    }
}
