<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Certificate;
use App\Models\Evaluation;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Examiner;
use App\Models\Question;
use App\Models\Result;
use App\Models\Student;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardAndReportController extends Controller
{
    use ApiResponse;

    public function adminDashboard(Request $request): JsonResponse
    {
        $totalStudents = Student::count();
        $totalExaminers = Examiner::count();
        $activeExams = Exam::whereIn('status', ['published', 'ongoing'])->count();
        $upcomingExams = Exam::where('status', 'published')->where('starts_at', '>', now())->count();
        $completedExams = Exam::where('status', 'completed')->count();
        $totalQuestions = Question::count();
        $pendingEvaluations = Evaluation::whereIn('status', ['pending', 'in_progress'])->count();

        $totalResults = Result::count();
        $passedResults = Result::where('pass_status', 'pass')->count();
        $avgPassPercentage = $totalResults > 0 ? round(($passedResults / $totalResults) * 100, 1) : 0;

        $passFailDistribution = [
            ['name' => 'Pass', 'value' => $passedResults],
            ['name' => 'Fail', 'value' => max(0, $totalResults - $passedResults)],
        ];

        $subjectPerformance = Result::join('exams', 'results.exam_id', '=', 'exams.id')
            ->join('subjects', 'exams.subject_id', '=', 'subjects.id')
            ->select('subjects.name as subject', DB::raw('ROUND(AVG(results.percentage), 1) as avg_percentage'), DB::raw('COUNT(*) as attempts'))
            ->groupBy('subjects.id', 'subjects.name')
            ->get();

        $recentSubmissions = ExamAttempt::with(['student.user:id,name', 'exam:id,title,code'])
            ->whereIn('status', ['submitted', 'auto_submitted'])
            ->latest('submitted_at')
            ->limit(8)
            ->get();

        $upcomingSchedule = Exam::with('subject:id,name')
            ->whereIn('status', ['published', 'scheduled'])
            ->orderBy('starts_at')
            ->limit(6)
            ->get();

        return $this->success([
            'kpis' => [
                'total_students' => $totalStudents,
                'total_examiners' => $totalExaminers,
                'active_exams' => $activeExams,
                'upcoming_exams' => $upcomingExams,
                'completed_exams' => $completedExams,
                'total_questions' => $totalQuestions,
                'pending_evaluations' => $pendingEvaluations,
                'avg_pass_percentage' => $avgPassPercentage,
            ],
            'pass_fail_distribution' => $passFailDistribution,
            'subject_performance' => $subjectPerformance,
            'recent_submissions' => $recentSubmissions,
            'upcoming_schedule' => $upcomingSchedule,
        ]);
    }

    public function studentDashboard(Request $request): JsonResponse
    {
        $student = $request->user()->student;
        if (!$student) {
            return $this->error('Student profile not found.', 404, 'STUDENT_NOT_FOUND');
        }

        $publishedResults = Result::with('exam.subject:id,name')
            ->where('student_id', $student->id)
            ->where('is_published', true)
            ->orderBy('published_at')
            ->get();

        $avgScore = $publishedResults->count() > 0 ? round($publishedResults->avg('percentage'), 1) : 0;
        $passRate = $publishedResults->count() > 0
            ? round(($publishedResults->where('pass_status', 'pass')->count() / $publishedResults->count()) * 100, 1)
            : 0;

        $performanceTrend = $publishedResults->map(fn ($r) => [
            'exam' => $r->exam->code,
            'title' => $r->exam->title,
            'percentage' => (float) $r->percentage,
        ])->values();

        $availableExams = Exam::with('subject:id,name')
            ->withCount('examQuestions')
            ->where('institution_id', $student->institution_id)
            ->whereIn('status', ['published', 'ongoing'])
            ->orderBy('starts_at')
            ->limit(6)
            ->get();

        $unreadNotifications = AppNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        $certificatesCount = Certificate::where('student_id', $student->id)->count();

        return $this->success([
            'kpis' => [
                'completed_exams' => ExamAttempt::where('student_id', $student->id)->whereIn('status', ['submitted', 'auto_submitted'])->count(),
                'average_score' => $avgScore,
                'pass_percentage' => $passRate,
                'certificates_count' => $certificatesCount,
                'unread_notifications' => $unreadNotifications,
            ],
            'performance_trend' => $performanceTrend,
            'available_exams' => $availableExams,
            'recent_results' => $publishedResults->reverse()->take(5)->values(),
        ]);
    }

    public function reportsSummary(Request $request): JsonResponse
    {
        $examStats = Exam::with('subject:id,name')
            ->withCount([
                'attempts',
                'attempts as submitted_count' => fn ($q) => $q->whereIn('status', ['submitted', 'auto_submitted']),
                'results as pass_count' => fn ($q) => $q->where('pass_status', 'pass'),
            ])
            ->withAvg('results', 'percentage')
            ->latest()
            ->limit(25)
            ->get();

        $difficultyStats = Question::select('difficulty', DB::raw('COUNT(*) as count'))
            ->groupBy('difficulty')
            ->get();

        return $this->success([
            'exam_reports' => $examStats,
            'question_difficulty_distribution' => $difficultyStats,
        ]);
    }

    public function exportResultsCsv(Request $request): StreamedResponse
    {
        $query = Result::with(['exam:id,title,code', 'student.user:id,name,email']);
        if ($request->filled('exam_id')) {
            $query->where('exam_id', $request->integer('exam_id'));
        }
        $rows = $query->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['report_number', 'exam_code', 'student_name', 'email', 'obtained_marks', 'total_marks', 'percentage', 'grade', 'pass_status', 'rank']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->report_number,
                    $r->exam?->code,
                    $r->student?->user?->name,
                    $r->student?->user?->email,
                    $r->obtained_marks,
                    $r->total_marks,
                    $r->percentage,
                    $r->grade,
                    $r->pass_status,
                    $r->rank,
                ]);
            }
            fclose($out);
        }, 'exam_results_report.csv', ['Content-Type' => 'text/csv']);
    }
}
