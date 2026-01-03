<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // تعديل enum لإضافة القيمة الجديدة imported_baseline
        DB::statement("ALTER TABLE employee_career_timeline MODIFY COLUMN event_type ENUM('appointment', 'allowance', 'promotion', 'academic_placement', 'imported_baseline') COMMENT 'نوع الحدث'");

        // إضافة حقول البيانات المستوردة لجدول المسار الوظيفي
        Schema::table('employee_career_timeline', function (Blueprint $table) {
            // حقول نقطة البداية المستوردة
            $table->boolean('is_imported_baseline')
                ->default(false)
                ->after('is_corrected')
                ->comment('هل هذا السجل نقطة بداية مستوردة؟');

            $table->boolean('has_prior_history')
                ->default(true)
                ->after('is_imported_baseline')
                ->comment('هل يوجد تاريخ سابق لهذا السجل؟');

            // تواريخ مستوردة من Excel
            $table->date('imported_job_grade_date')
                ->nullable()
                ->after('has_prior_history')
                ->comment('تاريخ دخول الدرجة المستورد من Excel');

            $table->date('imported_career_stage_date')
                ->nullable()
                ->after('imported_job_grade_date')
                ->comment('تاريخ دخول المرحلة المستورد من Excel');

            // البيانات الأصلية المستوردة (للرجوع إليها)
            $table->json('imported_data')
                ->nullable()
                ->after('imported_career_stage_date')
                ->comment('البيانات الأصلية المستوردة من Excel');

            // فهرس للبحث السريع عن السجلات المستوردة
            $table->index(['employee_id', 'is_imported_baseline'], 'ect_employee_baseline_idx');
        });

        // إضافة حقل للموظف يشير إلى اكتمال المسار الوظيفي
        Schema::table('employees', function (Blueprint $table) {
            $table->boolean('has_complete_career_history')
                ->default(false)
                ->after('total_penalty_months')
                ->comment('هل المسار الوظيفي كامل من التعيين؟');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_career_timeline', function (Blueprint $table) {
            $table->dropIndex('ect_employee_baseline_idx');
            $table->dropColumn([
                'is_imported_baseline',
                'has_prior_history',
                'imported_job_grade_date',
                'imported_career_stage_date',
                'imported_data',
            ]);
        });

        // إرجاع enum للحالة الأصلية (بدون imported_baseline)
        DB::statement("ALTER TABLE employee_career_timeline MODIFY COLUMN event_type ENUM('appointment', 'allowance', 'promotion', 'academic_placement') COMMENT 'نوع الحدث'");

        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('has_complete_career_history');
        });
    }
};
