<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('work_schedule_mode', 20)->default('regular')->after('max_gps_accuracy_meters');
            $table->boolean('ignore_national_holidays')->default(false)->after('work_schedule_mode');
            $table->unsignedTinyInteger('max_weekly_off_days')->default(2)->after('ignore_national_holidays');
        });

        Schema::create('company_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 80);
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_overnight')->default(false);
            $table->unsignedSmallInteger('late_tolerance_minutes')->default(15);
            $table->unsignedSmallInteger('check_in_open_before_minutes')->default(60);
            $table->unsignedSmallInteger('check_in_close_after_minutes')->default(180);
            $table->unsignedSmallInteger('check_out_close_after_minutes')->default(180);
            $table->unsignedInteger('sort_order')->default(1);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['company_id', 'is_active']);
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->foreignId('company_shift_id')->nullable()->after('placement_id')
                ->constrained('company_shifts')->nullOnDelete();
            $table->string('shift_name_snapshot', 80)->nullable()->after('company_shift_id');
            $table->time('shift_start_snapshot')->nullable()->after('shift_name_snapshot');
            $table->time('shift_end_snapshot')->nullable()->after('shift_start_snapshot');
            $table->boolean('shift_is_overnight')->default(false)->after('shift_end_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_shift_id');
            $table->dropColumn([
                'shift_name_snapshot',
                'shift_start_snapshot',
                'shift_end_snapshot',
                'shift_is_overnight',
            ]);
        });

        Schema::dropIfExists('company_shifts');

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'work_schedule_mode',
                'ignore_national_holidays',
                'max_weekly_off_days',
            ]);
        });
    }
};
