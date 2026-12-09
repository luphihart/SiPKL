<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_categories', function (Blueprint $table) {
            $table->string('code', 20)->nullable()->after('evaluator_role');
            $table->boolean('is_major_specific')->default(false)->after('description');
            $table->decimal('weight', 5, 2)->default(0)->change();
        });

        Schema::create('assessment_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_category_id')->constrained('assessment_categories')->cascadeOnDelete();
            $table->foreignId('major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->string('code', 20)->nullable();
            $table->string('name', 255);
            $table->unsignedInteger('sort_order')->default(1);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['assessment_category_id', 'major_id', 'is_active'], 'idx_indicator_cat_major_active');
        });

        Schema::create('assessment_objective_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('assessment_category_id')->nullable()->constrained('assessment_categories')->nullOnDelete();
            $table->string('evaluator_role', 32)->index();
            $table->string('objective_code_snapshot', 20)->nullable();
            $table->string('objective_name_snapshot', 255);
            $table->unsignedInteger('objective_order_snapshot')->default(0);
            $table->decimal('average_score', 6, 2)->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::table('assessment_scores', function (Blueprint $table) {
            $table->foreignId('assessment_indicator_id')->nullable()->after('assessment_category_id')
                ->constrained('assessment_indicators')->nullOnDelete();
            $table->string('objective_code_snapshot', 20)->nullable()->after('evaluator_role');
            $table->string('objective_name_snapshot', 255)->nullable()->after('objective_code_snapshot');
            $table->unsignedInteger('objective_order_snapshot')->default(0)->after('objective_name_snapshot');
            $table->string('indicator_code_snapshot', 20)->nullable()->after('objective_order_snapshot');
            $table->unsignedInteger('indicator_order_snapshot')->default(0)->after('indicator_code_snapshot');
            $table->string('category_name_snapshot', 255)->change();
            $table->decimal('weight_snapshot', 5, 2)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('assessment_scores', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assessment_indicator_id');
            $table->dropColumn([
                'objective_code_snapshot',
                'objective_name_snapshot',
                'objective_order_snapshot',
                'indicator_code_snapshot',
                'indicator_order_snapshot',
            ]);
        });

        Schema::dropIfExists('assessment_objective_notes');
        Schema::dropIfExists('assessment_indicators');

        Schema::table('assessment_categories', function (Blueprint $table) {
            $table->dropColumn(['code', 'is_major_specific']);
        });
    }
};
