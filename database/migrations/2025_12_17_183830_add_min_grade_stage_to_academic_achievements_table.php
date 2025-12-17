<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('academic_achievements', function (Blueprint $table) {
            $table->unsignedBigInteger('min_job_grade_id')->nullable()->after('amount')->comment('الحد الأدنى للدرجة الوظيفية');
            $table->unsignedBigInteger('min_career_stage_id')->nullable()->after('min_job_grade_id')->comment('الحد الأدنى للمرحلة الوظيفية');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('academic_achievements', function (Blueprint $table) {
            $table->dropColumn(['min_job_grade_id', 'min_career_stage_id']);
        });
    }
};
