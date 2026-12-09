<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('majors', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('major_id')->constrained('majors')->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('grade_level', 10)->default('XI');
            $table->string('academic_year', 20)->default('2025/2026');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['major_id', 'name', 'academic_year']);
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('industry_type', 100)->nullable();
            $table->text('address');
            $table->string('phone', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('contact_person', 120)->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('radius_meters')->default(100);
            $table->unsignedInteger('max_gps_accuracy_meters')->default(100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nis', 30)->unique();
            $table->string('nisn', 30)->nullable()->unique();
            $table->foreignId('major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->string('gender', 1)->nullable(); // L / P
            $table->date('birth_date')->nullable();
            $table->text('address')->nullable();
            $table->string('parent_phone', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('supervisor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nip_or_id', 40)->nullable();
            $table->string('position', 100)->nullable();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1=Senin .. 7=Minggu (ISO-8601)
            $table->boolean('is_workday')->default(true);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedSmallInteger('late_tolerance_minutes')->default(15);
            $table->unsignedSmallInteger('check_in_open_before_minutes')->default(60);
            $table->unsignedSmallInteger('check_in_close_after_minutes')->default(180);
            $table->unsignedSmallInteger('check_out_close_after_minutes')->default(180);
            $table->timestamps();

            $table->unique(['company_id', 'day_of_week']);
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->string('name', 150);
            $table->string('scope', 20)->default('national'); // national, school, company
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('internship_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('academic_year', 20);
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('internship_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('internship_period_id')->constrained('internship_periods')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('school_supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('industry_supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('leave_approver_role', 32)->default('school_supervisor'); // school_supervisor, industry_supervisor, both
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['internship_period_id', 'student_id'], 'placements_period_student_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internship_placements');
        Schema::dropIfExists('internship_periods');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('work_schedules');
        Schema::dropIfExists('supervisor_profiles');
        Schema::dropIfExists('student_profiles');
        Schema::dropIfExists('companies');
        Schema::dropIfExists('school_classes');
        Schema::dropIfExists('majors');
    }
};
