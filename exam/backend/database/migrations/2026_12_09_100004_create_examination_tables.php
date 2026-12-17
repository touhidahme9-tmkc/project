<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('academic_session_id')->nullable()->constrained('academic_sessions')->nullOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->string('code', 60);
            $table->string('category', 60)->default('class_test');
            $table->text('description')->nullable();
            $table->longText('instructions')->nullable();
            $table->string('cover_image_url')->nullable();
            $table->enum('schedule_mode', ['fixed_window', 'flexible_duration'])->default('flexible_duration');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->unsignedInteger('grace_period_minutes')->default(5);
            $table->string('timezone', 64)->default('UTC');
            $table->decimal('total_marks', 8, 2)->default(0);
            $table->decimal('passing_percentage', 5, 2)->default(40.00);
            $table->enum('status', ['draft', 'scheduled', 'published', 'ongoing', 'completed', 'cancelled'])->default('draft');
            $table->boolean('requires_access_code')->default(false);
            $table->string('access_code', 30)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'code']);
            $table->index(['institution_id', 'status', 'starts_at']);
        });

        Schema::create('exam_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->decimal('section_marks', 8, 2)->default(0);
            $table->unsignedInteger('min_compulsory_questions')->nullable();
            $table->timestamps();
        });

        Schema::create('exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('exam_section_id')->nullable()->constrained('exam_sections')->nullOnDelete();
            $table->foreignId('question_id')->constrained('questions')->restrictOnDelete();
            $table->foreignId('question_version_id')->constrained('question_versions')->restrictOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->decimal('marks', 8, 2)->default(1.00);
            $table->decimal('negative_marks', 8, 2)->default(0.00);
            $table->boolean('is_compulsory')->default(true);
            $table->timestamps();

            $table->unique(['exam_id', 'question_id']);
            $table->index(['exam_id', 'sort_order']);
        });

        Schema::create('exam_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->string('assignable_type', 40); // institution, course, class, batch, section, student_group, student
            $table->unsignedBigInteger('assignable_id');
            $table->string('access_code', 30)->nullable();
            $table->timestamps();

            $table->index(['exam_id', 'assignable_type', 'assignable_id'], 'exam_assign_idx');
        });

        Schema::create('exam_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->unsignedInteger('max_attempts')->default(1);
            $table->boolean('negative_marking_enabled')->default(false);
            $table->boolean('partial_marking_enabled')->default(false);
            $table->boolean('randomize_questions')->default(false);
            $table->boolean('randomize_options')->default(false);
            $table->boolean('allow_backward_navigation')->default(true);
            $table->boolean('allow_answer_review')->default(true);
            $table->boolean('require_fullscreen')->default(false);
            $table->boolean('auto_submit_on_expiry')->default(true);
            $table->boolean('allow_late_entry')->default(false);
            $table->enum('result_visibility', ['immediate', 'after_exam_end', 'manual_publish', 'scheduled'])->default('manual_publish');
            $table->boolean('show_correct_answers_in_review')->default(true);
            $table->boolean('instant_practice_feedback')->default(false);
            $table->boolean('show_leaderboard')->default(false);
            $table->unsignedInteger('default_extra_time_minutes')->default(0);
            $table->timestamps();

            $table->unique('exam_id');
        });

        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->unsignedInteger('attempt_number')->default(1);
            $table->enum('status', ['in_progress', 'submitted', 'auto_submitted', 'terminated', 'restarted'])->default('in_progress');
            $table->string('active_session_token', 64)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->dateTime('started_at');
            $table->dateTime('expires_at');
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('last_activity_at')->nullable();
            $table->unsignedInteger('extra_time_minutes')->default(0);
            $table->unsignedInteger('time_spent_seconds')->default(0);
            $table->boolean('instructions_acknowledged')->default(true);
            $table->string('submission_idempotency_key', 64)->nullable();
            $table->timestamps();

            $table->unique(['exam_id', 'student_id', 'attempt_number'], 'exam_student_attempt_unique');
            $table->index(['institution_id', 'exam_id', 'status']);
            $table->index(['expires_at', 'status']);
        });

        Schema::create('attempt_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('exam_question_id')->constrained('exam_questions')->restrictOnDelete();
            $table->foreignId('question_version_id')->constrained('question_versions')->restrictOnDelete();
            $table->unsignedInteger('display_order');
            $table->json('option_order')->nullable();
            $table->boolean('is_visited')->default(false);
            $table->boolean('is_marked_for_review')->default(false);
            $table->unsignedInteger('time_spent_seconds')->default(0);
            $table->timestamps();

            $table->unique(['exam_attempt_id', 'exam_question_id']);
            $table->index(['exam_attempt_id', 'display_order']);
        });

        Schema::create('attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('attempt_question_id')->constrained('attempt_questions')->cascadeOnDelete();
            $table->json('answer_payload')->nullable();
            $table->text('answer_text')->nullable();
            $table->string('uploaded_file_path')->nullable();
            $table->boolean('is_answered')->default(false);
            $table->unsignedInteger('client_sequence')->default(0);
            $table->timestamp('client_saved_at')->nullable();
            $table->timestamp('server_saved_at')->nullable();
            $table->timestamps();

            $table->unique(['exam_attempt_id', 'attempt_question_id'], 'attempt_question_answer_unique');
        });

        Schema::create('exam_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->string('event_type', 60);
            $table->json('payload')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('occurred_at');
            $table->timestamps();

            $table->index(['exam_attempt_id', 'event_type']);
        });

        Schema::create('exam_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('incident_type', 60);
            $table->enum('severity', ['low', 'medium', 'high'])->default('low');
            $table->text('description')->nullable();
            $table->json('metadata')->nullable();
            $table->enum('review_status', ['pending', 'dismissed', 'confirmed'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['institution_id', 'exam_id', 'review_status']);
        });

        Schema::create('exam_interventions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('performed_by')->constrained('users')->restrictOnDelete();
            $table->string('action', 60); // grant_extra_time, permit_restart, revoke_access, force_submit
            $table->json('parameters')->nullable();
            $table->text('reason');
            $table->timestamps();

            $table->index(['exam_attempt_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_interventions');
        Schema::dropIfExists('exam_incidents');
        Schema::dropIfExists('exam_activity_logs');
        Schema::dropIfExists('attempt_answers');
        Schema::dropIfExists('attempt_questions');
        Schema::dropIfExists('exam_attempts');
        Schema::dropIfExists('exam_settings');
        Schema::dropIfExists('exam_assignments');
        Schema::dropIfExists('exam_questions');
        Schema::dropIfExists('exam_sections');
        Schema::dropIfExists('exams');
    }
};
