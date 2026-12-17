<?php

namespace App\Services;

use App\Models\Evaluation;
use App\Models\EvaluationDetail;
use App\Models\ExamAttempt;
use App\Models\GradeScale;
use App\Models\Result;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EvaluationEngineService
{
    public const MANUAL_TYPES = ['short_answer', 'long_descriptive', 'file_upload'];

    public function autoEvaluateAttempt(ExamAttempt $attempt): Evaluation
    {
        return DB::transaction(function () use ($attempt) {
            $attempt->load([
                'exam.settings',
                'attemptQuestions.examQuestion',
                'attemptQuestions.questionVersion.options',
                'attemptQuestions.answer',
            ]);

            $settings = $attempt->exam->settings;
            $negativeEnabled = $settings?->negative_marking_enabled ?? false;
            $partialEnabled = $settings?->partial_marking_enabled ?? false;

            $evaluation = Evaluation::firstOrCreate(
                ['exam_attempt_id' => $attempt->id],
                [
                    'institution_id' => $attempt->institution_id,
                    'status' => 'in_progress',
                ]
            );

            $autoMarks = 0.0;
            $hasManualQuestions = false;

            foreach ($attempt->attemptQuestions as $aq) {
                $qv = $aq->questionVersion;
                $eq = $aq->examQuestion;
                $qType = $qv->question->question_type ?? 'single_mcq';
                $maxMarks = (float) $eq->marks;
                $negMarks = $negativeEnabled ? (float) $eq->negative_marks : 0.0;
                $answer = $aq->answer;

                if (in_array($qType, self::MANUAL_TYPES, true)) {
                    $hasManualQuestions = true;
                    EvaluationDetail::firstOrCreate(
                        ['evaluation_id' => $evaluation->id, 'attempt_question_id' => $aq->id],
                        [
                            'is_auto_evaluated' => false,
                            'max_marks' => $maxMarks,
                            'marks_awarded' => 0,
                            'negative_marks_applied' => 0,
                        ]
                    );
                    continue;
                }

                [$isCorrect, $marksAwarded, $negApplied] = $this->gradeObjective(
                    $qType,
                    $qv,
                    $answer?->answer_payload,
                    $answer?->answer_text,
                    $answer?->is_answered ?? false,
                    $maxMarks,
                    $negMarks,
                    $partialEnabled
                );

                $autoMarks += ($marksAwarded - $negApplied);

                EvaluationDetail::updateOrCreate(
                    ['evaluation_id' => $evaluation->id, 'attempt_question_id' => $aq->id],
                    [
                        'is_auto_evaluated' => true,
                        'is_correct' => $isCorrect,
                        'max_marks' => $maxMarks,
                        'marks_awarded' => $marksAwarded,
                        'negative_marks_applied' => $negApplied,
                        'graded_at' => now(),
                    ]
                );
            }

            $status = $hasManualQuestions ? 'pending' : 'completed';
            $evaluation->update([
                'status' => $status,
                'auto_marks' => round($autoMarks, 2),
                'total_obtained_marks' => round($autoMarks + (float) $evaluation->manual_marks, 2),
                'completed_at' => $hasManualQuestions ? null : now(),
            ]);

            if (!$hasManualQuestions) {
                $this->generateOrUpdateResult($attempt, $evaluation);
            }

            return $evaluation->fresh('details');
        });
    }

    public function generateOrUpdateResult(ExamAttempt $attempt, Evaluation $evaluation): Result
    {
        $attempt->load(['exam.settings', 'exam.subject', 'attemptQuestions.questionVersion.question.subject', 'attemptQuestions.answer']);
        $evaluation->load('details');

        $totalMarks = (float) $attempt->exam->total_marks;
        if ($totalMarks <= 0) {
            $totalMarks = (float) $attempt->attemptQuestions->sum(fn ($aq) => (float) $aq->examQuestion->marks);
        }

        $obtained = max(0, (float) $evaluation->total_obtained_marks);
        $percentage = $totalMarks > 0 ? round(($obtained / $totalMarks) * 100, 2) : 0.0;

        $correctCount = $evaluation->details->where('is_correct', true)->count();
        $unansweredCount = $attempt->attemptQuestions->filter(fn ($aq) => !($aq->answer?->is_answered ?? false))->count();
        $incorrectCount = max(0, $attempt->attemptQuestions->count() - $correctCount - $unansweredCount);
        $negTotal = (float) $evaluation->details->sum('negative_marks_applied');

        $passStatus = $percentage >= (float) $attempt->exam->passing_percentage ? 'pass' : 'fail';
        $grade = $this->resolveGrade($attempt->institution_id, $percentage);

        $shouldAutoPublish = in_array($attempt->exam->settings?->result_visibility, ['immediate'], true);

        $result = Result::updateOrCreate(
            ['exam_attempt_id' => $attempt->id],
            [
                'institution_id' => $attempt->institution_id,
                'exam_id' => $attempt->exam_id,
                'student_id' => $attempt->student_id,
                'total_marks' => $totalMarks,
                'obtained_marks' => $obtained,
                'percentage' => $percentage,
                'grade' => $grade,
                'correct_count' => $correctCount,
                'incorrect_count' => $incorrectCount,
                'unanswered_count' => $unansweredCount,
                'negative_marks' => $negTotal,
                'time_taken_seconds' => $attempt->time_spent_seconds,
                'pass_status' => $passStatus,
                'approval_status' => $shouldAutoPublish ? 'approved' : 'pending',
                'is_published' => $shouldAutoPublish,
                'published_at' => $shouldAutoPublish ? now() : null,
                'report_number' => 'RPT-' . strtoupper(Str::random(8)),
            ]
        );

        $this->recalculateRanks($attempt->exam_id);

        return $result->fresh();
    }

    public function recalculateRanks(int $examId): void
    {
        $results = Result::where('exam_id', $examId)
            ->orderByDesc('obtained_marks')
            ->orderBy('time_taken_seconds')
            ->get();

        $total = $results->count();
        if ($total === 0) {
            return;
        }

        $rank = 0;
        $prevMarks = null;
        foreach ($results as $idx => $res) {
            if ($prevMarks === null || (float) $res->obtained_marks < $prevMarks) {
                $rank = $idx + 1;
                $prevMarks = (float) $res->obtained_marks;
            }
            $percentile = $total > 1 ? round((($total - $rank) / ($total - 1)) * 100, 2) : 100.0;
            $res->update(['rank' => $rank, 'percentile' => $percentile]);
        }
    }

    private function gradeObjective(
        string $qType,
        $qv,
        ?array $payload,
        ?string $text,
        bool $isAnswered,
        float $maxMarks,
        float $negMarks,
        bool $partialEnabled
    ): array {
        if (!$isAnswered) {
            return [null, 0.0, 0.0];
        }

        $correctKeys = $qv->options->where('is_correct', true)->pluck('option_key')->values()->all();

        switch ($qType) {
            case 'single_mcq':
            case 'true_false':
            case 'image_based':
            case 'passage_based':
            case 'assertion_reason':
                $selected = $payload['selected_option'] ?? $text;
                if ($selected !== null && in_array((string) $selected, $correctKeys, true)) {
                    return [true, $maxMarks, 0.0];
                }
                return [false, 0.0, $negMarks];

            case 'multiple_mcq':
                $selected = array_values(array_unique(array_map('strval', $payload['selected_options'] ?? [])));
                sort($selected);
                $expected = array_values(array_unique(array_map('strval', $correctKeys)));
                sort($expected);

                if ($selected === $expected) {
                    return [true, $maxMarks, 0.0];
                }

                if ($partialEnabled && !empty($selected) && empty(array_diff($selected, $expected))) {
                    $ratio = count($selected) / max(1, count($expected));
                    return [false, round($maxMarks * $ratio, 2), 0.0];
                }
                return [false, 0.0, $negMarks];

            case 'numerical':
                $val = $payload['value'] ?? $text;
                $expected = $qv->correct_answer['value'] ?? null;
                if ($val !== null && $expected !== null && is_numeric($val) && is_numeric($expected)) {
                    $tol = (float) ($qv->numerical_tolerance ?? 0);
                    if (abs((float) $val - (float) $expected) <= $tol) {
                        return [true, $maxMarks, 0.0];
                    }
                }
                return [false, 0.0, $negMarks];

            case 'fill_blank':
                $ans = trim((string) ($payload['text'] ?? $text ?? ''));
                $accepted = $qv->correct_answer['accepted'] ?? [$qv->correct_answer['value'] ?? ''];
                foreach ((array) $accepted as $acc) {
                    $accStr = trim((string) $acc);
                    if ($accStr === '') {
                        continue;
                    }
                    $match = $qv->case_sensitive ? ($ans === $accStr) : (mb_strtolower($ans) === mb_strtolower($accStr));
                    if ($match) {
                        return [true, $maxMarks, 0.0];
                    }
                }
                return [false, 0.0, $negMarks];

            case 'match_following':
                $pairs = $payload['pairs'] ?? [];
                $expectedPairs = $qv->matching_pairs ?? [];
                if (!empty($expectedPairs) && $pairs == $expectedPairs) {
                    return [true, $maxMarks, 0.0];
                }
                return [false, 0.0, $negMarks];

            default:
                return [false, 0.0, 0.0];
        }
    }

    private function resolveGrade(int $institutionId, float $percentage): string
    {
        $scale = GradeScale::where('institution_id', $institutionId)->where('is_default', true)->first();
        if (!$scale || empty($scale->ranges)) {
            return $percentage >= 40 ? 'P' : 'F';
        }
        foreach ($scale->ranges as $r) {
            if ($percentage >= (float) $r['min'] && $percentage <= (float) $r['max']) {
                return (string) $r['grade'];
            }
        }
        return 'N/A';
    }
}
