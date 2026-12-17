<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\QuestionTag;
use App\Models\QuestionVersion;
use App\Services\AuditService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuestionBankController extends Controller
{
    use ApiResponse;

    public const TYPES = [
        'single_mcq', 'multiple_mcq', 'true_false', 'fill_blank',
        'short_answer', 'long_descriptive', 'numerical', 'match_following',
        'image_based', 'passage_based', 'assertion_reason', 'file_upload',
    ];

    public function index(Request $request): JsonResponse
    {
        $query = Question::with(['latestVersion.options', 'subject:id,name', 'chapter:id,name', 'topic:id,name', 'tags:id,name', 'creator:id,name']);

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }
        if ($request->filled('chapter_id')) {
            $query->where('chapter_id', $request->integer('chapter_id'));
        }
        if ($request->filled('topic_id')) {
            $query->where('topic_id', $request->integer('topic_id'));
        }
        if ($request->filled('question_type')) {
            $query->where('question_type', $request->input('question_type'));
        }
        if ($request->filled('difficulty')) {
            $query->where('difficulty', $request->input('difficulty'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->whereHas('latestVersion', fn ($q) => $q->where('content', 'like', "%{$s}%")->orWhere('title', 'like', "%{$s}%"));
        }

        return $this->paginated($query->latest()->paginate($request->integer('per_page', 20)));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateQuestion($request);
        $user = $request->user();
        $institutionId = $this->resolveInstitutionId($request);

        $question = DB::transaction(function () use ($validated, $user, $institutionId) {
            $hash = hash('sha256', strtolower(trim(strip_tags($validated['content']))));

            $question = Question::create([
                'institution_id' => $institutionId,
                'subject_id' => $validated['subject_id'] ?? null,
                'chapter_id' => $validated['chapter_id'] ?? null,
                'topic_id' => $validated['topic_id'] ?? null,
                'created_by' => $user->id,
                'question_type' => $validated['question_type'],
                'difficulty' => $validated['difficulty'],
                'status' => $validated['status'] ?? 'draft',
                'current_version' => 1,
                'content_hash' => $hash,
                'approved_by' => ($validated['status'] ?? 'draft') === 'approved' ? $user->id : null,
                'approved_at' => ($validated['status'] ?? 'draft') === 'approved' ? now() : null,
            ]);

            $this->createVersion($question, 1, $validated, $user->id);
            $this->syncTags($question, $validated['tags'] ?? [], $institutionId);

            return $question;
        });

        AuditService::log('question.created', Question::class, $question->id);

        return $this->success($question->load(['latestVersion.options', 'tags']), 'Question created.', 201);
    }

    public function show(Question $question): JsonResponse
    {
        return $this->success($question->load(['versions.options', 'latestVersion.options', 'subject', 'chapter', 'topic', 'tags']));
    }

    public function update(Request $request, Question $question): JsonResponse
    {
        $validated = $this->validateQuestion($request, true);
        $user = $request->user();

        DB::transaction(function () use ($question, $validated, $user) {
            $newVersionNumber = $question->current_version + 1;
            $hash = hash('sha256', strtolower(trim(strip_tags($validated['content']))));

            $question->update([
                'subject_id' => $validated['subject_id'] ?? $question->subject_id,
                'chapter_id' => $validated['chapter_id'] ?? $question->chapter_id,
                'topic_id' => $validated['topic_id'] ?? $question->topic_id,
                'question_type' => $validated['question_type'] ?? $question->question_type,
                'difficulty' => $validated['difficulty'] ?? $question->difficulty,
                'current_version' => $newVersionNumber,
                'content_hash' => $hash,
            ]);

            // Create a brand new immutable QuestionVersion so historical exams never mutate
            $this->createVersion($question, $newVersionNumber, $validated, $user->id);
            if (isset($validated['tags'])) {
                $this->syncTags($question, $validated['tags'], $question->institution_id);
            }
        });

        AuditService::log('question.version_created', Question::class, $question->id, null, ['version' => $question->current_version]);

        return $this->success($question->fresh(['latestVersion.options', 'versions', 'tags']), 'New question version saved.');
    }

    public function updateStatus(Request $request, Question $question): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:draft,approved,archived'],
        ]);

        $question->update([
            'status' => $validated['status'],
            'approved_by' => $validated['status'] === 'approved' ? $request->user()->id : $question->approved_by,
            'approved_at' => $validated['status'] === 'approved' ? now() : $question->approved_at,
        ]);

        AuditService::log('question.status_changed', Question::class, $question->id, null, ['status' => $validated['status']]);

        return $this->success($question, 'Question status updated.');
    }

    public function duplicate(Request $request, Question $question): JsonResponse
    {
        $question->load('latestVersion.options', 'tags');
        $latest = $question->latestVersion;

        $copy = DB::transaction(function () use ($question, $latest, $request) {
            $newQ = Question::create([
                'institution_id' => $question->institution_id,
                'subject_id' => $question->subject_id,
                'chapter_id' => $question->chapter_id,
                'topic_id' => $question->topic_id,
                'created_by' => $request->user()->id,
                'question_type' => $question->question_type,
                'difficulty' => $question->difficulty,
                'status' => 'draft',
                'current_version' => 1,
                'content_hash' => $question->content_hash,
            ]);

            $newV = QuestionVersion::create([
                'question_id' => $newQ->id,
                'version_number' => 1,
                'title' => ($latest->title ?? 'Question') . ' (Copy)',
                'content' => $latest->content,
                'passage_text' => $latest->passage_text,
                'equation_latex' => $latest->equation_latex,
                'explanation' => $latest->explanation,
                'model_answer' => $latest->model_answer,
                'marking_rubric' => $latest->marking_rubric,
                'correct_answer' => $latest->correct_answer,
                'matching_pairs' => $latest->matching_pairs,
                'max_marks' => $latest->max_marks,
                'negative_marks' => $latest->negative_marks,
                'estimated_time_seconds' => $latest->estimated_time_seconds,
                'case_sensitive' => $latest->case_sensitive,
                'numerical_tolerance' => $latest->numerical_tolerance,
                'created_by' => $request->user()->id,
            ]);

            foreach ($latest->options as $opt) {
                QuestionOption::create([
                    'question_version_id' => $newV->id,
                    'option_key' => $opt->option_key,
                    'content' => $opt->content,
                    'image_url' => $opt->image_url,
                    'is_correct' => $opt->is_correct,
                    'sort_order' => $opt->sort_order,
                ]);
            }

            $newQ->tags()->sync($question->tags->pluck('id'));
            return $newQ;
        });

        return $this->success($copy->load(['latestVersion.options', 'tags']), 'Question duplicated.', 201);
    }

    public function checkDuplicate(Request $request): JsonResponse
    {
        $request->validate(['content' => ['required', 'string']]);
        $hash = hash('sha256', strtolower(trim(strip_tags($request->input('content')))));
        $matches = Question::with('latestVersion:id,question_id,title,content')
            ->where('content_hash', $hash)
            ->get();

        return $this->success([
            'has_duplicates' => $matches->isNotEmpty(),
            'matches' => $matches,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $questions = Question::with(['latestVersion.options', 'subject:id,name'])->get();

        return response()->streamDownload(function () use ($questions) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'type', 'difficulty', 'status', 'subject', 'title', 'content', 'max_marks', 'negative_marks']);
            foreach ($questions as $q) {
                fputcsv($out, [
                    $q->id,
                    $q->question_type,
                    $q->difficulty,
                    $q->status,
                    $q->subject?->name,
                    $q->latestVersion?->title,
                    $q->latestVersion?->content,
                    $q->latestVersion?->max_marks,
                    $q->latestVersion?->negative_marks,
                ]);
            }
            fclose($out);
        }, 'question_bank_export.csv', ['Content-Type' => 'text/csv']);
    }

    public function importCsv(Request $request): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);
        $user = $request->user();
        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = fgetcsv($handle);
        if (!$header) {
            return $this->error('Empty CSV file.', 422, 'EMPTY_CSV');
        }
        $header = array_map(fn ($h) => strtolower(trim($h)), $header);
        $imported = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($header)) {
                continue;
            }
            $data = array_combine($header, $row);
            if (empty($data['content'])) {
                continue;
            }

            $institutionId = $this->resolveInstitutionId($request);
            DB::transaction(function () use ($data, $user, $institutionId) {
                $type = in_array($data['type'] ?? '', self::TYPES, true) ? $data['type'] : 'single_mcq';
                $q = Question::create([
                    'institution_id' => $institutionId,
                    'subject_id' => !empty($data['subject_id']) ? (int) $data['subject_id'] : null,
                    'created_by' => $user->id,
                    'question_type' => $type,
                    'difficulty' => in_array($data['difficulty'] ?? '', ['easy', 'medium', 'hard', 'expert'], true) ? $data['difficulty'] : 'medium',
                    'status' => 'approved',
                    'current_version' => 1,
                    'content_hash' => hash('sha256', strtolower(trim($data['content']))),
                    'approved_by' => $user->id,
                    'approved_at' => now(),
                ]);

                $qv = QuestionVersion::create([
                    'question_id' => $q->id,
                    'version_number' => 1,
                    'title' => $data['title'] ?? null,
                    'content' => $data['content'],
                    'max_marks' => (float) ($data['max_marks'] ?? 1),
                    'negative_marks' => (float) ($data['negative_marks'] ?? 0),
                    'created_by' => $user->id,
                ]);

                foreach (['A', 'B', 'C', 'D'] as $idx => $key) {
                    $col = 'option_' . strtolower($key);
                    if (!empty($data[$col])) {
                        QuestionOption::create([
                            'question_version_id' => $qv->id,
                            'option_key' => $key,
                            'content' => $data[$col],
                            'is_correct' => strtoupper(trim($data['correct_option'] ?? '')) === $key,
                            'sort_order' => $idx + 1,
                        ]);
                    }
                }
            });
            $imported++;
        }
        fclose($handle);

        return $this->success(['imported' => $imported], "Imported {$imported} questions.");
    }

    private function validateQuestion(Request $request, bool $isUpdate = false): array
    {
        return $request->validate([
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'chapter_id' => ['nullable', 'integer', 'exists:chapters,id'],
            'topic_id' => ['nullable', 'integer', 'exists:topics,id'],
            'question_type' => [$isUpdate ? 'sometimes' : 'required', 'in:' . implode(',', self::TYPES)],
            'difficulty' => [$isUpdate ? 'sometimes' : 'required', 'in:easy,medium,hard,expert'],
            'status' => ['nullable', 'in:draft,approved,archived'],
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'passage_text' => ['nullable', 'string'],
            'equation_latex' => ['nullable', 'string'],
            'explanation' => ['nullable', 'string'],
            'model_answer' => ['nullable', 'string'],
            'marking_rubric' => ['nullable', 'array'],
            'correct_answer' => ['nullable', 'array'],
            'matching_pairs' => ['nullable', 'array'],
            'max_marks' => ['required', 'numeric', 'min:0.25'],
            'negative_marks' => ['nullable', 'numeric', 'min:0'],
            'estimated_time_seconds' => ['nullable', 'integer', 'min:5'],
            'case_sensitive' => ['nullable', 'boolean'],
            'numerical_tolerance' => ['nullable', 'numeric', 'min:0'],
            'options' => ['nullable', 'array'],
            'options.*.option_key' => ['required_with:options', 'string', 'max:20'],
            'options.*.content' => ['required_with:options', 'string'],
            'options.*.is_correct' => ['boolean'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:80'],
        ]);
    }

    private function createVersion(Question $question, int $versionNumber, array $validated, int $userId): QuestionVersion
    {
        $qv = QuestionVersion::create([
            'question_id' => $question->id,
            'version_number' => $versionNumber,
            'title' => $validated['title'] ?? null,
            'content' => $validated['content'],
            'passage_text' => $validated['passage_text'] ?? null,
            'equation_latex' => $validated['equation_latex'] ?? null,
            'explanation' => $validated['explanation'] ?? null,
            'model_answer' => $validated['model_answer'] ?? null,
            'marking_rubric' => $validated['marking_rubric'] ?? null,
            'correct_answer' => $validated['correct_answer'] ?? null,
            'matching_pairs' => $validated['matching_pairs'] ?? null,
            'max_marks' => $validated['max_marks'],
            'negative_marks' => $validated['negative_marks'] ?? 0,
            'estimated_time_seconds' => $validated['estimated_time_seconds'] ?? 60,
            'case_sensitive' => $validated['case_sensitive'] ?? false,
            'numerical_tolerance' => $validated['numerical_tolerance'] ?? null,
            'created_by' => $userId,
        ]);

        if (!empty($validated['options'])) {
            foreach ($validated['options'] as $idx => $opt) {
                QuestionOption::create([
                    'question_version_id' => $qv->id,
                    'option_key' => $opt['option_key'],
                    'content' => $opt['content'],
                    'image_url' => $opt['image_url'] ?? null,
                    'is_correct' => (bool) ($opt['is_correct'] ?? false),
                    'sort_order' => $idx + 1,
                ]);
            }
        }

        return $qv;
    }

    private function syncTags(Question $question, array $tagNames, int $institutionId): void
    {
        $tagIds = [];
        foreach ($tagNames as $name) {
            $trimmed = trim($name);
            if ($trimmed === '') {
                continue;
            }
            $tag = QuestionTag::firstOrCreate(['institution_id' => $institutionId, 'name' => $trimmed]);
            $tagIds[] = $tag->id;
        }
        $question->tags()->sync($tagIds);
    }
}
