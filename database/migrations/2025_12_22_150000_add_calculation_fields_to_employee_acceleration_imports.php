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
        Schema::table('employee_acceleration_imports', function (Blueprint $table) {
            // معلومات الشهادة المستخرجة
            $table->unsignedBigInteger('academic_achievement_id')->nullable()->after('notes');
            $table->foreign('academic_achievement_id')
                ->references('id')->on('academic_achievements')->onDelete('set null');

            // العنوان الوظيفي المستخرج (الدرجة الحالية)
            $table->unsignedBigInteger('extracted_job_title_id')->nullable()->after('academic_achievement_id');
            $table->foreign('extracted_job_title_id')
                ->references('id')->on('job_title')->onDelete('set null');

            // الراتب القديم (النهائي)
            $table->decimal('old_salary', 10, 2)->nullable()->after('extracted_job_title_id');

            // الدرجة والمرحلة النهائية (مستخرجة من old_salary)
            $table->unsignedTinyInteger('target_job_grade_id')->nullable()->after('old_salary');
            $table->unsignedTinyInteger('target_career_stage_id')->nullable()->after('target_job_grade_id');

            // ربط بأمر الاحتساب (بعد الإنشاء)
            $table->unsignedBigInteger('academic_placement_order_id')->nullable()->after('processed_by');
            $table->foreign('academic_placement_order_id', 'emp_accel_import_order_fk')
                ->references('id')->on('academic_placement_orders')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_acceleration_imports', function (Blueprint $table) {
            $table->dropForeign(['academic_achievement_id']);
            $table->dropForeign(['extracted_job_title_id']);
            $table->dropForeign('emp_accel_import_order_fk');

            $table->dropColumn([
                'academic_achievement_id',
                'extracted_job_title_id',
                'old_salary',
                'target_job_grade_id',
                'target_career_stage_id',
                'academic_placement_order_id',
            ]);
        });
    }
};
