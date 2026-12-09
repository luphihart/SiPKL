<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->constrained('internship_placements')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 24)->index(); // permission, sick, late, early_leave, official_duty
            $table->date('start_date')->index();
            $table->date('end_date')->index();
            $table->time('requested_time')->nullable();
            $table->text('reason');
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->constrained('internship_placements')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->date('attendance_date')->index();
            $table->string('status', 24)->default('present')->index();
            $table->timestamp('check_in_at')->nullable();
            $table->decimal('check_in_lat', 10, 7)->nullable();
            $table->decimal('check_in_lng', 10, 7)->nullable();
            $table->decimal('check_in_accuracy', 8, 2)->nullable();
            $table->decimal('check_in_distance_m', 10, 2)->nullable();
            $table->string('check_in_photo_path')->nullable();
            $table->timestamp('check_out_at')->nullable();
            $table->decimal('check_out_lat', 10, 7)->nullable();
            $table->decimal('check_out_lng', 10, 7)->nullable();
            $table->decimal('check_out_accuracy', 8, 2)->nullable();
            $table->decimal('check_out_distance_m', 10, 2)->nullable();
            $table->string('check_out_photo_path')->nullable();
            $table->unsignedSmallInteger('late_minutes')->default(0);
            $table->unsignedSmallInteger('early_leave_minutes')->default(0);
            $table->boolean('is_manual')->default(false);
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('correction_reason')->nullable();
            $table->foreignId('leave_request_id')->nullable()->constrained('leave_requests')->nullOnDelete();
            $table->timestamps();

            $table->unique(['placement_id', 'attendance_date']);
        });

        Schema::create('daily_journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->constrained('internship_placements')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->date('journal_date')->index();
            $table->string('title', 180);
            $table->text('activity_description');
            $table->text('competencies_learned')->nullable();
            $table->string('status', 24)->default('draft')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->index(['placement_id', 'journal_date']);
        });

        Schema::create('journal_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_journal_id')->constrained('daily_journals')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->timestamps();
        });

        Schema::create('journal_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_journal_id')->constrained('daily_journals')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->string('action', 24); // approved, needs_revision
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_reviews');
        Schema::dropIfExists('journal_attachments');
        Schema::dropIfExists('daily_journals');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('leave_requests');
    }
};
