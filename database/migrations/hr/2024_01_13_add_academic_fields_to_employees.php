<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * إضافة حقول الفترة المدورة والقدم الأكاديمي
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            // الفترة المدورة من الخدمة السابقة (بالأشهر)
            // تُستخدم عند التسكين داخل نفس الدرجة
            $table->integer('carried_service_months')->default(0)->after('career_stage_id');
            
            // قدم الشهادة الأكاديمية (بالأشهر)
            // مثلاً: ماجستير = 12 شهر
            $table->integer('academic_credit_months')->default(0)->after('carried_service_months');
            
            // تاريخ آخر تسكين أكاديمي
            $table->date('last_academic_placement_date')->nullable()->after('academic_credit_months');
            
            // الدرجة والمرحلة قبل التسكين الأخير
            $table->integer('previous_job_grade_id')->nullable()->after('last_academic_placement_date');
            $table->integer('previous_career_stage_id')->nullable()->after('previous_job_grade_id');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn([
                'carried_service_months',
                'academic_credit_months',
                'last_academic_placement_date',
                'previous_job_grade_id',
                'previous_career_stage_id',
            ]);
        });
    }
};
