<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Institution;
use App\Models\Question;
use App\Models\Result;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamSystemFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_authentication_and_role_permissions(): void
    {
        $res = $this->postJson('/api/v1/auth/login', [
            'email' => 'student@apex.edu',
            'password' => 'Password@123',
        ]);

        $res->assertOk()->assertJsonPath('success', true);
        $token = $res->json('data.token');

        // Student cannot access admin roles endpoint
        $this->withToken($token)
            ->getJson('/api/v1/roles')
            ->assertStatus(403);

        // Student can access student exams endpoint
        $this->withToken($token)
            ->getJson('/api/v1/student/exams')
            ->assertOk();
    }

    public function test_tenant_isolation_prevents_cross_institution_access(): void
    {
        $otherInst = Institution::create([
            'name' => 'Other College',
            'code' => 'OTHER01',
            'status' => 'active',
        ]);

        $otherAdmin = User::create([
            'institution_id' => $otherInst->id,
            'name' => 'Other Admin',
            'email' => 'other@college.edu',
            'password' => 'Password@123',
            'status' => 'active',
        ]);
        $otherAdmin->roles()->attach(Role::where('slug', 'institution_admin')->first()->id);

        $apexExam = Exam::withoutGlobalScope('institution')->first();

        $this->actingAs($otherAdmin)
            ->getJson('/api/v1/exams')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Also cannot view Apex institution details
        $this->actingAs($otherAdmin)
            ->getJson('/api/v1/institutions/' . $apexExam->institution_id)
            ->assertStatus(403);
    }

    public function test_question_versioning_preserves_historical_versions(): void
    {
        $examiner = User::where('email', 'examiner@apex.edu')->first();
        $q = Question::withoutGlobalScope('institution')->first();
        $originalVersion = $q->current_version;

        $this->actingAs($examiner)
            ->putJson("/api/v1/questions/{$q->id}", [
                'content' => 'Updated question content v2',
                'max_marks' => 3,
                'negative_marks' => 0.5,
            ])
            ->assertOk();

        $q->refresh();
        $this->assertEquals($originalVersion + 1, $q->current_version);
        $this->assertEquals(2, $q->versions()->count());
    }

    public function test_exam_engine_start_autosave_refresh_recovery_and_idempotent_submit(): void
    {
        $studentUser = User::where('email', 'student@apex.edu')->first();
        $exam = Exam::withoutGlobalScope('institution')->where('code', 'CS401-MT-2026')->first();

        // 1. Start attempt
        $startRes = $this->actingAs($studentUser)
            ->postJson("/api/v1/student/exams/{$exam->id}/start", [
                'instructions_acknowledged' => true,
            ])
            ->assertOk();

        $attemptId = $startRes->json('data.attempt_id');
        $questions = $startRes->json('data.questions');
        $this->assertNotEmpty($questions);

        // Verify correct answers are NEVER leaked in student CBT payload
        foreach ($questions as $q) {
            foreach ($q['options'] ?? [] as $opt) {
                $this->assertArrayNotHasKey('is_correct', $opt);
            }
        }

        // 2. Resume / refresh recovery returns same attempt
        $resumeRes = $this->actingAs($studentUser)
            ->postJson("/api/v1/student/exams/{$exam->id}/start", [
                'instructions_acknowledged' => true,
            ])
            ->assertOk();

        $this->assertEquals($attemptId, $resumeRes->json('data.attempt_id'));

        // 3. Save answers (MCQ + Numerical) with sequence numbers
        $q1 = collect($questions)->firstWhere('question_type', 'single_mcq');
        $this->actingAs($studentUser)
            ->putJson("/api/v1/attempts/{$attemptId}/answers", [
                'attempt_question_id' => $q1['attempt_question_id'],
                'answer_payload' => ['selected_option' => 'B'],
                'is_answered' => true,
                'client_sequence' => 2,
            ])
            ->assertOk();

        // Stale sequence (1 < 2) should not overwrite sequence 2
        $this->actingAs($studentUser)
            ->putJson("/api/v1/attempts/{$attemptId}/answers", [
                'attempt_question_id' => $q1['attempt_question_id'],
                'answer_payload' => ['selected_option' => 'A'],
                'is_answered' => true,
                'client_sequence' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('data.stale_ignored', true);

        // 4. Submit & verify duplicate submission prevention
        $this->actingAs($studentUser)
            ->postJson("/api/v1/attempts/{$attemptId}/submit", ['idempotency_key' => 'sub-1'])
            ->assertOk()
            ->assertJsonPath('data.already_submitted', false)
            ->assertJsonPath('data.status', 'submitted');

        $this->actingAs($studentUser)
            ->postJson("/api/v1/attempts/{$attemptId}/submit", ['idempotency_key' => 'sub-1'])
            ->assertOk()
            ->assertJsonPath('data.already_submitted', true);

        // 5. Answer modification after submit must return 409 Conflict
        $this->actingAs($studentUser)
            ->putJson("/api/v1/attempts/{$attemptId}/answers", [
                'attempt_question_id' => $q1['attempt_question_id'],
                'answer_payload' => ['selected_option' => 'C'],
                'is_answered' => true,
                'client_sequence' => 3,
            ])
            ->assertStatus(409);
    }

    public function test_manual_evaluation_and_result_publication_flow(): void
    {
        $studentUser = User::where('email', 'student@apex.edu')->first();
        $examinerUser = User::where('email', 'examiner@apex.edu')->first();
        $adminUser = User::where('email', 'admin@apex.edu')->first();
        $exam = Exam::withoutGlobalScope('institution')->where('code', 'CS401-MT-2026')->first();

        $startRes = $this->actingAs($studentUser)
            ->postJson("/api/v1/student/exams/{$exam->id}/start", ['instructions_acknowledged' => true])
            ->assertOk();

        $attemptId = $startRes->json('data.attempt_id');
        $this->actingAs($studentUser)->postJson("/api/v1/attempts/{$attemptId}/submit")->assertOk();

        // Examiner grades descriptive question
        $evalRes = $this->actingAs($examinerUser)
            ->getJson("/api/v1/evaluations/attempts/{$attemptId}")
            ->assertOk();

        $manualDetail = collect($evalRes->json('data.details'))->firstWhere('is_auto_evaluated', false);
        $this->assertNotNull($manualDetail);

        $this->actingAs($examinerUser)
            ->postJson("/api/v1/evaluations/attempts/{$attemptId}/grade", [
                'grades' => [
                    [
                        'evaluation_detail_id' => $manualDetail['id'],
                        'marks_awarded' => 4,
                        'feedback' => 'Well structured comparison.',
                    ],
                ],
                'complete' => true,
            ])
            ->assertOk();

        // Unpublished result must NOT be visible to student
        $this->actingAs($studentUser)
            ->getJson('/api/v1/student/results')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Admin publishes results
        $this->actingAs($adminUser)
            ->postJson("/api/v1/results/exams/{$exam->id}/publish")
            ->assertOk();

        // Now student sees published result & can verify report number publicly
        $studentResults = $this->actingAs($studentUser)
            ->getJson('/api/v1/student/results')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $reportNo = $studentResults->json('data.0.report_number');
        $this->getJson("/api/v1/certificates/verify/{$reportNo}")
            ->assertOk()
            ->assertJsonPath('data.valid', true);
    }
}
