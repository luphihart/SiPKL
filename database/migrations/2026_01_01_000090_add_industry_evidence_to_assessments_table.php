<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->string('industry_evidence_path')->nullable()->after('industry_notes');
            $table->string('industry_evidence_name')->nullable()->after('industry_evidence_path');
            $table->boolean('industry_entered_by_school')->default(false)->after('industry_evidence_name');
        });
    }

    public function down(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->dropColumn([
                'industry_evidence_path',
                'industry_evidence_name',
                'industry_entered_by_school',
            ]);
        });
    }
};
