<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitoring_questions', function (Blueprint $table) {
            $table->id();
            $table->string('question_text', 255);
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('student_monitorings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->constrained('internship_placements')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('monitor_id')->constrained('users')->cascadeOnDelete();
            $table->string('monitor_role', 32);
            $table->date('monitoring_date')->index();
            $table->string('overall_rating', 16); // good, fair, poor
            $table->text('progress_notes');
            $table->text('obstacles')->nullable();
            $table->text('follow_up')->nullable();
            $table->timestamps();
        });

        Schema::create('monitoring_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_monitoring_id')->constrained('student_monitorings')->cascadeOnDelete();
            $table->foreignId('monitoring_question_id')->nullable()->constrained('monitoring_questions')->nullOnDelete();
            $table->string('question_text_snapshot', 255);
            $table->unsignedInteger('question_order_snapshot')->default(0);
            $table->string('rating', 16); // good, fair, poor
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('monitoring_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_monitoring_id')->constrained('student_monitorings')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->timestamps();
        });

        Schema::create('assessment_categories', function (Blueprint $table) {
            $table->id();
            $table->string('evaluator_role', 32)->index(); // school_supervisor, industry_supervisor
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->decimal('weight', 5, 2); // persentase bobot dlm role (total 100)
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->unique()->constrained('internship_placements')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('school_score_total', 6, 2)->nullable();
            $table->decimal('industry_score_total', 6, 2)->nullable();
            $table->decimal('school_weight_snapshot', 5, 2)->default(40.00);
            $table->decimal('industry_weight_snapshot', 5, 2)->default(60.00);
            $table->decimal('final_score', 6, 2)->nullable();
            $table->string('grade_letter', 5)->nullable();
            $table->text('school_notes')->nullable();
            $table->text('industry_notes')->nullable();
            $table->foreignId('school_submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('school_submitted_at')->nullable();
            $table->foreignId('industry_submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('industry_submitted_at')->nullable();
            $table->string('status', 20)->default('draft')->index(); // draft, in_review, finalized
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
        });

        Schema::create('assessment_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('assessment_category_id')->nullable()->constrained('assessment_categories')->nullOnDelete();
            $table->string('evaluator_role', 32);
            $table->string('category_name_snapshot', 150);
            $table->decimal('weight_snapshot', 5, 2);
            $table->decimal('score', 5, 2); // 0 - 100
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_scores');
        Schema::dropIfExists('assessments');
        Schema::dropIfExists('assessment_categories');
        Schema::dropIfExists('monitoring_attachments');
        Schema::dropIfExists('monitoring_answers');
        Schema::dropIfExists('student_monitorings');
        Schema::dropIfExists('monitoring_questions');
    }
};
