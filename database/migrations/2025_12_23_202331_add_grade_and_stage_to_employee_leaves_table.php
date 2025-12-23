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
        Schema::table('employee_leaves', function (Blueprint $table) {
            // ✅ إضافة الدرجة والمرحلة وقت الإجازة (bigInteger للتوافق)
            $table->unsignedBigInteger('job_grade_id_at_leave')->nullable()->after('employee_id');
            $table->unsignedBigInteger('career_stage_id_at_leave')->nullable()->after('job_grade_id_at_leave');

            // ✅ إضافة المفاتيح الخارجية
            $table->foreign('job_grade_id_at_leave')
                ->references('id')
                ->on('job_grade')  // ✅ اسم الجدول الصحيح
                ->onDelete('set null');

            $table->foreign('career_stage_id_at_leave')
                ->references('id')
                ->on('career_stage')  // ✅ اسم الجدول الصحيح
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_leaves', function (Blueprint $table) {
            // حذف المفاتيح الخارجية أولاً
            $table->dropForeign(['job_grade_id_at_leave']);
            $table->dropForeign(['career_stage_id_at_leave']);

            // ثم حذف الأعمدة
            $table->dropColumn(['job_grade_id_at_leave', 'career_stage_id_at_leave']);
        });
    }
};
