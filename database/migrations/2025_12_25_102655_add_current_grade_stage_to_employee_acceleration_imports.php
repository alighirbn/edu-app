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
        // التحقق من وجود الأعمدة قبل الإضافة
        $hasGradeColumn = Schema::hasColumn('employee_acceleration_imports', 'current_job_grade_id');
        $hasStageColumn = Schema::hasColumn('employee_acceleration_imports', 'current_career_stage_id');

        if (!$hasGradeColumn || !$hasStageColumn) {
            Schema::table('employee_acceleration_imports', function (Blueprint $table) use ($hasGradeColumn, $hasStageColumn) {
                // الدرجة والمرحلة الحالية للموظف (قبل التسريع)
                if (!$hasGradeColumn) {
                    $table->unsignedBigInteger('current_job_grade_id')->nullable()->after('extracted_job_title_id');
                }
                if (!$hasStageColumn) {
                    $table->unsignedBigInteger('current_career_stage_id')->nullable()->after('current_job_grade_id');
                }
            });
        }

        // إضافة Foreign Keys في استدعاء منفصل
        Schema::table('employee_acceleration_imports', function (Blueprint $table) {
            $table->foreign('current_job_grade_id')
                ->references('id')->on('job_grade')->onDelete('set null');
            $table->foreign('current_career_stage_id')
                ->references('id')->on('career_stage')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_acceleration_imports', function (Blueprint $table) {
            $table->dropForeign(['current_job_grade_id']);
            $table->dropForeign(['current_career_stage_id']);

            $table->dropColumn([
                'current_job_grade_id',
                'current_career_stage_id',
            ]);
        });
    }
};
