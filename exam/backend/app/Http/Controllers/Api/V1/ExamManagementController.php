<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\ExamQuestion;
use App\Models\ExamSection;
use App\Models\ExamSetting;
use App\Models\Question;
use App\Services\AuditService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamManagementController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = Exam::with(['subject:id,name', 'settings'])
            ->withCount(['examQuestions', 'attempts', 'assignments']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }
        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(fn ($q) => $q->where('title', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%"));
        }

        return $this->paginated($query->latest()->paginate($request->integer('per_page', 20)));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:60'],
            'category' => ['required', 'string', 'max:60'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'academic_session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
            'description' => ['nullable', 'string'],
            'instructions' => ['nullable', 'string'],
            'schedule_mode' => ['in:fixed_window,flexible_duration'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'duration_minutes' => ['integer', 'min:1'],
            'grace_period_minutes' => ['integer', 'min:0'],
            'timezone' => ['string', 'max:64'],
            'passing_percentage' => ['numeric', 'min:0', 'max:100'],
            'requires_access_code' => ['boolean'],
            'access_code' => ['nullable', 'string', 'max:30'],
        ]);

        $user = $request->user();
        $institutionId = $this->resolveInstitutionId($request);
        $exam = DB::transaction(function () use ($validated, $user, $institutionId) {
            $exam = Exam::create([
                'institution_id' => $institutionId,
                'created_by' => $user->id,
                'status' => 'draft',
                ...$validated,
            ]);

            ExamSetting::create(['exam_id' => $exam->id]);
            return $exam;
        });

        AuditService::log('exam.created', Exam::class, $exam->id);

        return $this->success($exam->load('settings'), 'Examination created.', 201);
    }

    public function show(Exam $exam): JsonResponse
    {
        return $this->success($exam->load([
            'subject:id,name',
            'settings',
            'sections',
            'examQuestions.questionVersion.options',
            'examQuestions.question:id,question_type,difficulty',
            'assignments',
        ]));
    }

    public function update(Request $request, Exam $exam): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'category' => ['sometimes', 'string', 'max:60'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'description' => ['nullable', 'string'],
            'instructions' => ['nullable', 'string'],
            'schedule_mode' => ['in:fixed_window,flexible_duration'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'duration_minutes' => ['integer', 'min:1'],
            'grace_period_minutes' => ['integer', 'min:0'],
            'timezone' => ['string', 'max:64'],
            'passing_percentage' => ['numeric', 'min:0', 'max:100'],
            'requires_access_code' => ['boolean'],
            'access_code' => ['nullable', 'string', 'max:30'],
        ]);

        $exam->update($validated);
        return $this->success($exam->fresh('settings'), 'Examination updated.');
    }

    public function syncSettings(Request $request, Exam $exam): JsonResponse
    {
        $validated = $request->validate([
            'max_attempts' => ['integer', 'min:1', 'max:100'],
            'negative_marking_enabled' => ['boolean'],
            'partial_marking_enabled' => ['boolean'],
            'randomize_questions' => ['boolean'],
            'randomize_options' => ['boolean'],
            'allow_backward_navigation' => ['boolean'],
            'allow_answer_review' => ['boolean'],
            'require_fullscreen' => ['boolean'],
            'auto_submit_on_expiry' => ['boolean'],
            'allow_late_entry' => ['boolean'],
            'result_visibility' => ['in:immediate,after_exam_end,manual_publish,scheduled'],
            'show_correct_answers_in_review' => ['boolean'],
            'instant_practice_feedback' => ['boolean'],
            'show_leaderboard' => ['boolean'],
            'default_extra_time_minutes' => ['integer', 'min:0'],
        ]);

        $settings = ExamSetting::updateOrCreate(['exam_id' => $exam->id], $validated);
        return $this->success($settings, 'Examination rules saved.');
    }

    public function syncPaper(Request $request, Exam $exam): JsonResponse
    {
        $validated = $request->validate([
            'sections' => ['nullable', 'array'],
            'sections.*.title' => ['required', 'string', 'max:150'],
            'sections.*.description' => ['nullable', 'string'],
            'sections.*.min_compulsory_questions' => ['nullable', 'integer', 'min:1'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.question_id' => ['required', 'integer', 'exists:questions,id'],
            'questions.*.section_index' => ['nullable', 'integer', 'min:0'],
            'questions.*.marks' => ['required', 'numeric', 'min:0.25'],
            'questions.*.negative_marks' => ['nullable', 'numeric', 'min:0'],
            'questions.*.is_compulsory' => ['boolean'],
        ]);

        DB::transaction(function () use ($exam, $validated) {
            $exam->examQuestions()->delete();
            $exam->sections()->delete();

            $sectionMap = [];
            foreach ($validated['sections'] ?? [] as $idx => $sData) {
                $sec = ExamSection::create([
                    'exam_id' => $exam->id,
                    'title' => $sData['title'],
                    'description' => $sData['description'] ?? null,
                    'sort_order' => $idx + 1,
                    'min_compulsory_questions' => $sData['min_compulsory_questions'] ?? null,
                ]);
                $sectionMap[$idx] = $sec->id;
            }

            $totalMarks = 0;
            foreach ($validated['questions'] as $idx => $qItem) {
                $q = Question::with('latestVersion')->findOrFail($qItem['question_id']);
                $sectionId = isset($qItem['section_index']) ? ($sectionMap[$qItem['section_index']] ?? null) : null;
                $marks = (float) $qItem['marks'];
                $totalMarks += $marks;

                ExamQuestion::create([
                    'exam_id' => $exam->id,
                    'exam_section_id' => $sectionId,
                    'question_id' => $q->id,
                    'question_version_id' => $q->latestVersion->id,
                    'sort_order' => $idx + 1,
                    'marks' => $marks,
                    'negative_marks' => (float) ($qItem['negative_marks'] ?? 0),
                    'is_compulsory' => $qItem['is_compulsory'] ?? true,
                ]);
            }

            $exam->update(['total_marks' => $totalMarks]);
        });

        return $this->success($exam->fresh(['sections', 'examQuestions.questionVersion']), 'Question paper saved.');
    }

    public function autoGeneratePaper(Request $request, Exam $exam): JsonResponse
    {
        $validated = $request->validate([
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'chapter_ids' => ['nullable', 'array'],
            'difficulties' => ['nullable', 'array'], // e.g. ['easy' => 5, 'medium' => 5, 'hard' => 2]
            'count' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $selected = collect();
        if (!empty($validated['difficulties'])) {
            foreach ($validated['difficulties'] as $diff => $qty) {
                if ((int) $qty <= 0) continue;
                $pool = Question::with('latestVersion')
                    ->where('status', 'approved')
                    ->when(!empty($validated['subject_id']), fn ($q) => $q->where('subject_id', $validated['subject_id']))
                    ->when(!empty($validated['chapter_ids']), fn ($q) => $q->whereIn('chapter_id', $validated['chapter_ids']))
                    ->where('difficulty', $diff)
                    ->inRandomOrder()
                    ->limit((int) $qty)
                    ->get();
                $selected = $selected->merge($pool);
            }
        } else {
            $selected = Question::with('latestVersion')
                ->where('status', 'approved')
                ->when(!empty($validated['subject_id']), fn ($q) => $q->where('subject_id', $validated['subject_id']))
                ->inRandomOrder()
                ->limit($validated['count'] ?? 10)
                ->get();
        }

        if ($selected->isEmpty()) {
            return $this->error('No approved questions match the selected criteria.', 422, 'NO_QUESTIONS_FOUND');
        }

        DB::transaction(function () use ($exam, $selected) {
            $exam->examQuestions()->delete();
            $totalMarks = 0;
            foreach ($selected->values() as $idx => $q) {
                $marks = (float) $q->latestVersion->max_marks;
                $totalMarks += $marks;
                ExamQuestion::create([
                    'exam_id' => $exam->id,
                    'question_id' => $q->id,
                    'question_version_id' => $q->latestVersion->id,
                    'sort_order' => $idx + 1,
                    'marks' => $marks,
                    'negative_marks' => (float) $q->latestVersion->negative_marks,
                    'is_compulsory' => true,
                ]);
            }
            $exam->update(['total_marks' => $totalMarks]);
        });

        return $this->success($exam->fresh(['examQuestions.questionVersion']), "Generated paper with {$selected->count()} questions.");
    }

    public function syncAssignments(Request $request, Exam $exam): JsonResponse
    {
        $validated = $request->validate([
            'assignments' => ['required', 'array'],
            'assignments.*.assignable_type' => ['required', 'in:institution,course,class,batch,section,student_group,student'],
            'assignments.*.assignable_id' => ['required', 'integer'],
        ]);

        DB::transaction(function () use ($exam, $validated) {
            $exam->assignments()->delete();
            foreach ($validated['assignments'] as $item) {
                ExamAssignment::create([
                    'institution_id' => $exam->institution_id,
                    'exam_id' => $exam->id,
                    'assignable_type' => $item['assignable_type'],
                    'assignable_id' => $item['assignable_id'],
                ]);
            }
        });

        return $this->success($exam->fresh('assignments'), 'Student assignments updated.');
    }

    public function publish(Exam $exam): JsonResponse
    {
        if ($exam->examQuestions()->count() === 0) {
            return $this->error('Cannot publish an examination with zero questions.', 422, 'NO_QUESTIONS');
        }

        $exam->update([
            'status' => 'published',
            'published_at' => now(),
        ]);

        AuditService::log('exam.published', Exam::class, $exam->id);

        return $this->success($exam, 'Examination published successfully.');
    }
}
