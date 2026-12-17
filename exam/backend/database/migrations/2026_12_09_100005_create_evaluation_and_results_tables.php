<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('evaluator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['pending', 'in_progress', 'completed'])->default('pending');
            $table->decimal('auto_marks', 8, 2)->default(0);
            $table->decimal('manual_marks', 8, 2)->default(0);
            $table->decimal('total_obtained_marks', 8, 2)->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique('exam_attempt_id');
            $table->index(['institution_id', 'status']);
        });

        Schema::create('evaluation_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('evaluations')->cascadeOnDelete();
            $table->foreignId('attempt_question_id')->constrained('attempt_questions')->cascadeOnDelete();
            $table->boolean('is_auto_evaluated')->default(false);
            $table->boolean('is_correct')->nullable();
            $table->decimal('max_marks', 8, 2)->default(0);
            $table->decimal('marks_awarded', 8, 2)->default(0);
            $table->decimal('negative_marks_applied', 8, 2)->default(0);
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();

            $table->unique(['evaluation_id', 'attempt_question_id'], 'eval_attempt_question_unique');
        });

        Schema::create('grade_scales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->string('name', 100);
            $table->json('ranges'); // [{min: 90, max: 100, grade: 'A+', gpa: 4.0, remarks: 'Outstanding'}]
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->restrictOnDelete();
            $table->decimal('total_marks', 8, 2);
            $table->decimal('obtained_marks', 8, 2);
            $table->decimal('percentage', 6, 2);
            $table->string('grade', 20)->nullable();
            $table->unsignedInteger('correct_count')->default(0);
            $table->unsignedInteger('incorrect_count')->default(0);
            $table->unsignedInteger('unanswered_count')->default(0);
            $table->decimal('negative_marks', 8, 2)->default(0);
            $table->unsignedInteger('time_taken_seconds')->default(0);
            $table->enum('pass_status', ['pass', 'fail'])->default('fail');
            $table->unsignedInteger('rank')->nullable();
            $table->decimal('percentile', 5, 2)->nullable();
            $table->json('subject_breakdown')->nullable();
            $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->string('report_number', 60)->nullable()->unique();
            $table->timestamps();

            $table->unique('exam_attempt_id');
            $table->index(['institution_id', 'exam_id', 'is_published']);
            $table->index(['student_id', 'is_published']);
        });

        Schema::create('result_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('published_by')->constrained('users')->restrictOnDelete();
            $table->enum('mode', ['bulk', 'individual', 'scheduled'])->default('bulk');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reevaluation_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('result_id')->constrained('results')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->text('reason');
            $table->enum('status', ['pending', 'in_review', 'approved', 'rejected'])->default('pending');
            $table->decimal('previous_marks', 8, 2);
            $table->decimal('revised_marks', 8, 2)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('admin_remarks')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('exam_id')->nullable()->constrained('exams')->nullOnDelete();
            $table->foreignId('result_id')->nullable()->constrained('results')->nullOnDelete();
            $table->enum('type', ['completion', 'achievement', 'participation', 'merit', 'custom'])->default('completion');
            $table->string('title');
            $table->string('verification_code', 64)->unique();
            $table->string('template_key', 60)->default('classic');
            $table->json('metadata')->nullable();
            $table->dateTime('issued_at');
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['institution_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('reevaluation_requests');
        Schema::dropIfExists('result_publications');
        Schema::dropIfExists('results');
        Schema::dropIfExists('grade_scales');
        Schema::dropIfExists('evaluation_details');
        Schema::dropIfExists('evaluations');
    }
};
