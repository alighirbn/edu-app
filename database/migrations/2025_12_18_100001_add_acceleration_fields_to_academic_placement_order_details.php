<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_placement_order_details', function (Blueprint $table) {
            // آلية التسريع وفق قرار (103)
            $table->boolean('is_acceleration_eligible')->default(false)->after('notes')
                ->comment('هل الموظف مشمول بآلية التسريع');

            $table->string('acceleration_type', 50)->nullable()->after('is_acceleration_eligible')
                ->comment('نوع التسريع: same_category أو different_category أو no_acceleration');

            $table->date('acceleration_eligibility_date')->nullable()->after('acceleration_type')
                ->comment('تاريخ الاستحقاق للتسريع (تاريخ التخرج أو تاريخ الأمر الإداري)');

            $table->unsignedBigInteger('target_job_grade')->nullable()->after('acceleration_eligibility_date')
                ->comment('الدرجة المستهدفة للوصول إليها (الدرجة التي كان يشغلها قبل الاحتساب)');

            $table->unsignedBigInteger('target_career_stage')->nullable()->after('target_job_grade')
                ->comment('المرحلة المستهدفة للوصول إليها');

            $table->text('acceleration_notes')->nullable()->after('target_career_stage')
                ->comment('ملاحظات خاصة بآلية التسريع');
        });
    }

    public function down(): void
    {
        Schema::table('academic_placement_order_details', function (Blueprint $table) {
            $table->dropColumn([
                'is_acceleration_eligible',
                'acceleration_type',
                'acceleration_eligibility_date',
                'target_job_grade',
                'target_career_stage',
                'acceleration_notes'
            ]);
        });
    }
};
