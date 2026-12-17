<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\EvaluationDetail;
use App\Models\ExamAttempt;
use App\Services\AuditService;
use App\Services\EvaluationEngineService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EvaluationController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly EvaluationEngineService $evaluator) {}

    public function index(Request $request): JsonResponse
    {
        $query = Evaluation::with([
            'attempt.exam:id,title,code,total_marks',
            'attempt.student.user:id,name,email',
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return $this->paginated($query->latest()->paginate($request->integer('per_page', 20)));
    }

    public function show(ExamAttempt $attempt): JsonResponse
    {
        $evaluation = Evaluation::firstOrCreate(
            ['exam_attempt_id' => $attempt->id],
            ['institution_id' => $attempt->institution_id, 'status' => 'pending']
        );

        $evaluation->load([
            'attempt.exam:id,title,code,total_marks',
            'attempt.student.user:id,name',
            'details.attemptQuestion.questionVersion.options',
            'details.attemptQuestion.questionVersion.question:id,question_type',
            'details.attemptQuestion.answer',
        ]);

        return $this->success($evaluation);
    }

    public function grade(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $validated = $request->validate([
            'grades' => ['required', 'array', 'min:1'],
            'grades.*.evaluation_detail_id' => ['required', 'integer', 'exists:evaluation_details,id'],
            'grades.*.marks_awarded' => ['required', 'numeric', 'min:0'],
            'grades.*.feedback' => ['nullable', 'string'],
            'complete' => ['boolean'],
        ]);

        $evaluation = Evaluation::where('exam_attempt_id', $attempt->id)->firstOrFail();

        DB::transaction(function () use ($validated, $evaluation, $request) {
            foreach ($validated['grades'] as $g) {
                $detail = EvaluationDetail::where('evaluation_id', $evaluation->id)
                    ->where('id', $g['evaluation_detail_id'])
                    ->firstOrFail();

                if ((float) $g['marks_awarded'] > (float) $detail->max_marks) {
                    abort(422, "Awarded marks ({$g['marks_awarded']}) cannot exceed max marks ({$detail->max_marks}).");
                }

                $detail->update([
                    'marks_awarded' => $g['marks_awarded'],
                    'feedback' => $g['feedback'] ?? $detail->feedback,
                    'graded_by' => $request->user()->id,
                    'graded_at' => now(),
                ]);
            }

            $manualMarks = (float) $evaluation->details()->where('is_auto_evaluated', false)->sum('marks_awarded');
            $autoMarks = (float) $evaluation->auto_marks;
            $complete = (bool) ($validated['complete'] ?? false);

            $evaluation->update([
                'evaluator_id' => $request->user()->id,
                'manual_marks' => round($manualMarks, 2),
                'total_obtained_marks' => round($autoMarks + $manualMarks, 2),
                'status' => $complete ? 'completed' : 'in_progress',
                'completed_at' => $complete ? now() : null,
            ]);

            if ($complete) {
                $this->evaluator->generateOrUpdateResult($evaluation->attempt, $evaluation);
            }
        });

        AuditService::log('evaluation.graded', Evaluation::class, $evaluation->id);

        return $this->success($evaluation->fresh('details'), 'Evaluation saved.');
    }
}
