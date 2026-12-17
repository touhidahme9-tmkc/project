<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AcademicSession;
use App\Models\Batch;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Section;
use App\Models\StudentGroup;
use App\Models\Subject;
use App\Models\Topic;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademicController extends Controller
{
    use ApiResponse;

    public function overview(Request $request): JsonResponse
    {
        $institutionId = $request->user()->isSuperAdmin() && $request->filled('institution_id')
            ? $request->integer('institution_id')
            : $request->user()->institution_id;

        $scope = fn ($model) => $institutionId ? $model::where('institution_id', $institutionId) : $model::query();

        return $this->success([
            'sessions' => $scope(AcademicSession::class)->latest()->get(),
            'courses' => $scope(Course::class)->withCount('classes')->get(),
            'classes' => $scope(AcademicClass::class)->with('course:id,name')->get(),
            'batches' => $scope(Batch::class)->with(['academicClass:id,name', 'session:id,name', 'sections:id,batch_id,name'])->get(),
            'subjects' => $scope(Subject::class)->with(['course:id,name', 'chapters.topics'])->get(),
            'student_groups' => $scope(StudentGroup::class)->withCount('students')->get(),
        ], 'Academic structure retrieved.');
    }

    public function storeSession(Request $request): JsonResponse
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_current' => ['boolean'],
        ]);
        $item = AcademicSession::create(['institution_id' => $this->resolveInstitutionId($request), ...$v]);
        return $this->success($item, 'Academic session created.', 201);
    }

    public function storeCourse(Request $request): JsonResponse
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
        ]);
        $item = Course::create(['institution_id' => $this->resolveInstitutionId($request), ...$v]);
        return $this->success($item, 'Course created.', 201);
    }

    public function storeClass(Request $request): JsonResponse
    {
        $v = $request->validate([
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:50'],
        ]);
        $item = AcademicClass::create(['institution_id' => $this->resolveInstitutionId($request), ...$v]);
        return $this->success($item->load('course:id,name'), 'Class created.', 201);
    }

    public function storeBatch(Request $request): JsonResponse
    {
        $v = $request->validate([
            'academic_session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:50'],
        ]);
        $item = Batch::create(['institution_id' => $this->resolveInstitutionId($request), ...$v]);
        return $this->success($item, 'Batch created.', 201);
    }

    public function storeSection(Request $request): JsonResponse
    {
        $v = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'name' => ['required', 'string', 'max:80'],
        ]);
        $item = Section::create(['institution_id' => $this->resolveInstitutionId($request), ...$v]);
        return $this->success($item, 'Section created.', 201);
    }

    public function storeSubject(Request $request): JsonResponse
    {
        $v = $request->validate([
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
        ]);
        $item = Subject::create(['institution_id' => $this->resolveInstitutionId($request), ...$v]);
        return $this->success($item, 'Subject created.', 201);
    }

    public function storeChapter(Request $request): JsonResponse
    {
        $v = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'name' => ['required', 'string', 'max:150'],
            'sort_order' => ['integer'],
        ]);
        $item = Chapter::create(['institution_id' => $this->resolveInstitutionId($request), ...$v]);
        return $this->success($item, 'Chapter created.', 201);
    }

    public function storeTopic(Request $request): JsonResponse
    {
        $v = $request->validate([
            'chapter_id' => ['required', 'integer', 'exists:chapters,id'],
            'name' => ['required', 'string', 'max:150'],
            'sort_order' => ['integer'],
        ]);
        $item = Topic::create(['institution_id' => $this->resolveInstitutionId($request), ...$v]);
        return $this->success($item, 'Topic created.', 201);
    }

    public function storeStudentGroup(Request $request): JsonResponse
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'student_ids' => ['array'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ]);

        $group = StudentGroup::create([
            'institution_id' => $this->resolveInstitutionId($request),
            'name' => $v['name'],
            'description' => $v['description'] ?? null,
        ]);

        if (!empty($v['student_ids'])) {
            $group->students()->sync($v['student_ids']);
        }

        return $this->success($group->loadCount('students'), 'Student group created.', 201);
    }
}
