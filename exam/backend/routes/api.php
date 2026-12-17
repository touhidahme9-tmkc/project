<?php

use App\Http\Controllers\Api\V1\AcademicController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CertificateController;
use App\Http\Controllers\Api\V1\DashboardAndReportController;
use App\Http\Controllers\Api\V1\EvaluationController;
use App\Http\Controllers\Api\V1\ExamManagementController;
use App\Http\Controllers\Api\V1\InstitutionController;
use App\Http\Controllers\Api\V1\MonitoringController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\QuestionBankController;
use App\Http\Controllers\Api\V1\ResultController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\StudentExamController;
use App\Http\Controllers\Api\V1\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public auth & verification endpoints
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
    Route::get('/certificates/verify/{code}', [CertificateController::class, 'verifyPublic']);

    // Authenticated endpoints
    Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
        // Auth & Profile
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
        Route::post('/auth/2fa/toggle', [AuthController::class, 'toggle2fa']);
        Route::get('/auth/sessions', [AuthController::class, 'sessions']);
        Route::delete('/auth/sessions/{tokenId}', [AuthController::class, 'revokeSession']);

        // Dashboards
        Route::get('/dashboard/admin', [DashboardAndReportController::class, 'adminDashboard']);
        Route::get('/dashboard/student', [DashboardAndReportController::class, 'studentDashboard']);

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::post('/push-subscriptions', [NotificationController::class, 'subscribePush']);

        // Institutions
        Route::get('/institutions', [InstitutionController::class, 'index']);
        Route::post('/institutions', [InstitutionController::class, 'store'])->middleware('permission:institutions.manage');
        Route::get('/institutions/{institution}', [InstitutionController::class, 'show']);
        Route::put('/institutions/{institution}', [InstitutionController::class, 'update'])->middleware('permission:institutions.settings');
        Route::patch('/institutions/{institution}/status', [InstitutionController::class, 'updateStatus'])->middleware('permission:institutions.manage');
        Route::put('/institutions/{institution}/settings', [InstitutionController::class, 'updateSettings'])->middleware('permission:institutions.settings');

        // Roles & Permissions
        Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:roles.manage');
        Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:roles.manage');
        Route::put('/roles/{role}/permissions', [RoleController::class, 'syncPermissions'])->middleware('permission:roles.manage');
        Route::get('/permissions', [RoleController::class, 'permissions'])->middleware('permission:roles.manage');

        // Users, Students, Examiners
        Route::get('/users', [UserManagementController::class, 'index'])->middleware('permission:users.manage');
        Route::post('/users', [UserManagementController::class, 'store'])->middleware('permission:users.manage');
        Route::patch('/users/{user}/status', [UserManagementController::class, 'updateStatus'])->middleware('permission:users.manage');
        Route::post('/students/import', [UserManagementController::class, 'importStudents'])->middleware('permission:users.manage');
        Route::get('/students/export', [UserManagementController::class, 'exportStudents'])->middleware('permission:users.manage');
        Route::post('/examiners/assign', [UserManagementController::class, 'assignExaminer'])->middleware('permission:users.manage');

        // Academics
        Route::get('/academics/overview', [AcademicController::class, 'overview']);
        Route::middleware('permission:academics.manage')->prefix('academics')->group(function () {
            Route::post('/sessions', [AcademicController::class, 'storeSession']);
            Route::post('/courses', [AcademicController::class, 'storeCourse']);
            Route::post('/classes', [AcademicController::class, 'storeClass']);
            Route::post('/batches', [AcademicController::class, 'storeBatch']);
            Route::post('/sections', [AcademicController::class, 'storeSection']);
            Route::post('/subjects', [AcademicController::class, 'storeSubject']);
            Route::post('/chapters', [AcademicController::class, 'storeChapter']);
            Route::post('/topics', [AcademicController::class, 'storeTopic']);
            Route::post('/student-groups', [AcademicController::class, 'storeStudentGroup']);
        });

        // Question Bank
        Route::get('/questions', [QuestionBankController::class, 'index'])->middleware('permission:questions.view');
        Route::get('/questions/export', [QuestionBankController::class, 'exportCsv'])->middleware('permission:questions.view');
        Route::post('/questions/check-duplicate', [QuestionBankController::class, 'checkDuplicate'])->middleware('permission:questions.manage');
        Route::post('/questions/import', [QuestionBankController::class, 'importCsv'])->middleware('permission:questions.manage');
        Route::post('/questions', [QuestionBankController::class, 'store'])->middleware('permission:questions.manage');
        Route::get('/questions/{question}', [QuestionBankController::class, 'show'])->middleware('permission:questions.view');
        Route::put('/questions/{question}', [QuestionBankController::class, 'update'])->middleware('permission:questions.manage');
        Route::post('/questions/{question}/duplicate', [QuestionBankController::class, 'duplicate'])->middleware('permission:questions.manage');
        Route::patch('/questions/{question}/status', [QuestionBankController::class, 'updateStatus'])->middleware('permission:questions.approve');

        // Examination Management (Admin / Examiner)
        Route::get('/exams', [ExamManagementController::class, 'index'])->middleware('permission:exams.view');
        Route::post('/exams', [ExamManagementController::class, 'store'])->middleware('permission:exams.manage');
        Route::get('/exams/{exam}', [ExamManagementController::class, 'show'])->middleware('permission:exams.view');
        Route::put('/exams/{exam}', [ExamManagementController::class, 'update'])->middleware('permission:exams.manage');
        Route::put('/exams/{exam}/settings', [ExamManagementController::class, 'syncSettings'])->middleware('permission:exams.manage');
        Route::put('/exams/{exam}/paper', [ExamManagementController::class, 'syncPaper'])->middleware('permission:exams.manage');
        Route::post('/exams/{exam}/auto-generate', [ExamManagementController::class, 'autoGeneratePaper'])->middleware('permission:exams.manage');
        Route::put('/exams/{exam}/assignments', [ExamManagementController::class, 'syncAssignments'])->middleware('permission:exams.manage');
        Route::post('/exams/{exam}/publish', [ExamManagementController::class, 'publish'])->middleware('permission:exams.publish');

        // Student Examination Engine
        Route::middleware('permission:exams.attempt')->group(function () {
            Route::get('/student/exams', [StudentExamController::class, 'index']);
            Route::get('/student/exams/{exam}/instructions', [StudentExamController::class, 'instructions']);
            Route::post('/student/exams/{exam}/start', [StudentExamController::class, 'start']);
            Route::get('/attempts/{attempt}/state', [StudentExamController::class, 'state']);
            Route::put('/attempts/{attempt}/answers', [StudentExamController::class, 'saveAnswer']);
            Route::post('/attempts/{attempt}/heartbeat', [StudentExamController::class, 'heartbeat']);
            Route::post('/attempts/{attempt}/events', [StudentExamController::class, 'logEvent']);
            Route::post('/attempts/{attempt}/submit', [StudentExamController::class, 'submit']);
        });

        // Live Monitoring & Interventions
        Route::get('/monitoring/exams/{exam}/live', [MonitoringController::class, 'liveExam'])->middleware('permission:monitoring.view');
        Route::post('/monitoring/attempts/{attempt}/interventions', [MonitoringController::class, 'intervene'])->middleware('permission:monitoring.intervene');
        Route::patch('/monitoring/incidents/{incident}/review', [MonitoringController::class, 'reviewIncident'])->middleware('permission:monitoring.intervene');

        // Evaluations
        Route::get('/evaluations', [EvaluationController::class, 'index'])->middleware('permission:evaluations.grade');
        Route::get('/evaluations/attempts/{attempt}', [EvaluationController::class, 'show'])->middleware('permission:evaluations.grade');
        Route::post('/evaluations/attempts/{attempt}/grade', [EvaluationController::class, 'grade'])->middleware('permission:evaluations.grade');

        // Results & Report Cards
        Route::get('/results', [ResultController::class, 'index'])->middleware('permission:results.manage');
        Route::post('/results/exams/{exam}/publish', [ResultController::class, 'publishExamResults'])->middleware('permission:results.manage');
        Route::get('/student/results', [ResultController::class, 'studentResults'])->middleware('permission:results.view_own');
        Route::get('/results/{result}', [ResultController::class, 'studentResultDetail']);
        Route::get('/results/{result}/report-card', [ResultController::class, 'downloadReportCard']);
        Route::post('/results/{result}/reevaluate', [ResultController::class, 'requestReevaluation'])->middleware('permission:results.view_own');

        // Certificates
        Route::get('/certificates', [CertificateController::class, 'index']);
        Route::post('/certificates', [CertificateController::class, 'issue'])->middleware('permission:certificates.manage');
        Route::get('/certificates/{certificate}/download', [CertificateController::class, 'download']);

        // Reports & Audit Logs
        Route::get('/reports/summary', [DashboardAndReportController::class, 'reportsSummary'])->middleware('permission:reports.view');
        Route::get('/reports/results/export', [DashboardAndReportController::class, 'exportResultsCsv'])->middleware('permission:reports.view');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit.view');
    });
});
