<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Exam;
use App\Models\ReevaluationRequest;
use App\Models\Result;
use App\Services\AuditService;
use App\Traits\ApiResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResultController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = Result::with(['exam:id,title,code', 'student.user:id,name,email']);

        if ($request->filled('exam_id')) {
            $query->where('exam_id', $request->integer('exam_id'));
        }
        if ($request->filled('is_published')) {
            $query->where('is_published', $request->boolean('is_published'));
        }

        return $this->paginated($query->latest()->paginate($request->integer('per_page', 20)));
    }

    public function publishExamResults(Request $request, Exam $exam): JsonResponse
    {
        $results = Result::with('student.user:id,name,email')
            ->where('exam_id', $exam->id)
            ->get();

        foreach ($results as $r) {
            $r->update([
                'approval_status' => 'approved',
                'is_published' => true,
                'published_at' => now(),
            ]);

            if ($r->student?->user_id) {
                AppNotification::create([
                    'institution_id' => $exam->institution_id,
                    'user_id' => $r->student->user_id,
                    'event_type' => 'result.published',
                    'title' => 'Examination Result Published',
                    'body' => "Your result for {$exam->title} is now available ({$r->percentage}%).",
                    'data' => ['result_id' => $r->id, 'exam_id' => $exam->id],
                ]);
            }
        }

        AuditService::log('results.published', Exam::class, $exam->id, null, ['count' => $results->count()]);

        return $this->success(['published_count' => $results->count()], "Published {$results->count()} results.");
    }

    public function studentResults(Request $request): JsonResponse
    {
        $student = $request->user()->student;
        if (!$student) {
            return $this->error('Student profile not found.', 404, 'STUDENT_NOT_FOUND');
        }

        // Strict rule: never expose unpublished results to students
        $results = Result::with(['exam:id,title,code,category,subject_id', 'exam.subject:id,name'])
            ->where('student_id', $student->id)
            ->where('is_published', true)
            ->latest('published_at')
            ->get();

        return $this->success($results, 'Published results retrieved.');
    }

    public function studentResultDetail(Request $request, Result $result): JsonResponse
    {
        $user = $request->user();
        if ($user->hasRole('student')) {
            $student = $user->student;
            if (!$student || $result->student_id !== $student->id || !$result->is_published) {
                return $this->error('Result is not available.', 403, 'FORBIDDEN');
            }
        }

        $result->load([
            'exam.settings',
            'exam.subject:id,name',
            'student.user:id,name',
            'attempt.evaluation.details.attemptQuestion.questionVersion.options',
            'attempt.evaluation.details.attemptQuestion.questionVersion.question:id,question_type,difficulty',
            'attempt.evaluation.details.attemptQuestion.answer',
        ]);

        $allowReview = $result->exam->settings?->show_correct_answers_in_review ?? true;

        $review = $allowReview ? $result->attempt->evaluation?->details->map(function ($d) {
            $aq = $d->attemptQuestion;
            $qv = $aq->questionVersion;
            return [
                'question_type' => $qv->question->question_type,
                'difficulty' => $qv->question->difficulty,
                'content' => $qv->content,
                'explanation' => $qv->explanation,
                'max_marks' => (float) $d->max_marks,
                'marks_awarded' => (float) $d->marks_awarded,
                'negative_marks_applied' => (float) $d->negative_marks_applied,
                'is_correct' => $d->is_correct,
                'feedback' => $d->feedback,
                'student_answer' => $aq->answer?->answer_payload ?? $aq->answer?->answer_text,
                'correct_options' => $qv->options->where('is_correct', true)->pluck('content')->values(),
            ];
        }) : [];

        return $this->success([
            'result' => $result->makeHidden('attempt'),
            'review_allowed' => $allowReview,
            'questions_review' => $review,
        ]);
    }

    public function downloadReportCard(Request $request, Result $result)
    {
        $user = $request->user();
        if ($user->hasRole('student') && ($user->student?->id !== $result->student_id || !$result->is_published)) {
            return $this->error('Unauthorized.', 403, 'FORBIDDEN');
        }

        $result->load(['institution.settings', 'exam.subject', 'student.user']);
        $verifyUrl = url("/verify-certificate?report=" . urlencode($result->report_number ?? ''));

        $pdf = Pdf::loadView('pdf.report_card', [
            'result' => $result,
            'verifyUrl' => $verifyUrl,
        ]);

        return $pdf->download("report-card-{$result->report_number}.pdf");
    }

    public function requestReevaluation(Request $request, Result $result): JsonResponse
    {
        $student = $request->user()->student;
        if (!$student || $result->student_id !== $student->id || !$result->is_published) {
            return $this->error('Unauthorized.', 403, 'FORBIDDEN');
        }

        $validated = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        $req = ReevaluationRequest::create([
            'institution_id' => $result->institution_id,
            'result_id' => $result->id,
            'student_id' => $student->id,
            'reason' => $validated['reason'],
            'status' => 'pending',
            'previous_marks' => $result->obtained_marks,
        ]);

        return $this->success($req, 'Re-evaluation request submitted.', 201);
    }
}
