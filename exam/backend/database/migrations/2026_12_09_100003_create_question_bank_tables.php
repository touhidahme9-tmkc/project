<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('chapter_id')->nullable()->constrained('chapters')->nullOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained('topics')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('question_type', 40);
            $table->enum('difficulty', ['easy', 'medium', 'hard', 'expert'])->default('medium');
            $table->enum('status', ['draft', 'approved', 'archived'])->default('draft');
            $table->unsignedInteger('current_version')->default(1);
            $table->string('content_hash', 64)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'subject_id', 'status']);
            $table->index(['institution_id', 'question_type', 'difficulty']);
            $table->index(['institution_id', 'content_hash']);
        });

        Schema::create('question_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('title')->nullable();
            $table->longText('content');
            $table->longText('passage_text')->nullable();
            $table->text('equation_latex')->nullable();
            $table->longText('explanation')->nullable();
            $table->longText('model_answer')->nullable();
            $table->json('marking_rubric')->nullable();
            $table->json('correct_answer')->nullable();
            $table->json('matching_pairs')->nullable();
            $table->decimal('max_marks', 8, 2)->default(1.00);
            $table->decimal('negative_marks', 8, 2)->default(0.00);
            $table->unsignedInteger('estimated_time_seconds')->default(60);
            $table->boolean('case_sensitive')->default(false);
            $table->decimal('numerical_tolerance', 10, 4)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['question_id', 'version_number']);
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_version_id')->constrained('question_versions')->cascadeOnDelete();
            $table->string('option_key', 20);
            $table->longText('content');
            $table->string('image_url')->nullable();
            $table->boolean('is_correct')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('question_version_id');
        });

        Schema::create('question_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->string('name', 80);
            $table->timestamps();

            $table->unique(['institution_id', 'name']);
        });

        Schema::create('question_tag_pivot', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->foreignId('question_tag_id')->constrained('question_tags')->cascadeOnDelete();

            $table->unique(['question_id', 'question_tag_id']);
        });

        Schema::create('question_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_version_id')->constrained('question_versions')->cascadeOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_attachments');
        Schema::dropIfExists('question_tag_pivot');
        Schema::dropIfExists('question_tags');
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('question_versions');
        Schema::dropIfExists('questions');
    }
};
