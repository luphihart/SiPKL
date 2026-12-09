<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supervisor_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supervisor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('activity_type', 40); // exploration, handover, monitoring, withdrawal
            $table->date('visit_date')->index();
            $table->unsignedTinyInteger('duration_days')->default(1);
            $table->string('nip', 50)->nullable();
            $table->string('rank_grade', 100)->nullable();
            $table->string('destination_name', 180);
            $table->text('destination_address');
            $table->string('issue_city', 100)->default('Pati');
            $table->text('activity_report');
            $table->string('photo_path');
            $table->string('photo_name', 200)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supervisor_visits');
    }
};
