<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1. job_categories.is_teaching: العناوين التدريسية (معلم...) ما تخضع لقاعدة مطابقة الشهادة وسنوات الخدمة
 *    (PromotionLimitService::isTeachingTitle). القاعدة للعناوين الإدارية بس.
 * 2. الدبلوم يتعيّن بالمرحلة 5 من الدرجة 8 (قانون الرواتب 22 لسنة 2008، المادة 4 أولاً/هـ: المعاهد سنتين بعد الإعدادية).
 * 3. الإعدادية تتعيّن بالمرحلة 1 من الدرجة 8 (المادة 4 أولاً/د)، مو الدرجة 10.
 */
return new class extends Migration
{
    /** الفئات التدريسية الموجودة (TeacherJobTitlesSeeder + فئة "تدريسي" الأصلية) */
    private array $teachingCategories = ['معلم', 'معلم جامعي', 'تدريسي'];

    public function up(): void
    {
        if (!Schema::hasColumn('job_categories', 'is_teaching')) {
            Schema::table('job_categories', function (Blueprint $table) {
                $table->boolean('is_teaching')->default(false)->after('is_active')
                    ->comment('عنوان تدريسي: بدون شرط مطابقة الشهادة وسنوات الخدمة');
            });
        }

        DB::table('job_categories')->whereIn('category_name', $this->teachingCategories)->update(['is_teaching' => true]);

        DB::table('academic_achievements')
            ->where('academic_achievement', 'دبلوم')
            ->where('min_job_grade_id', 8)
            ->update(['min_career_stage_id' => 5]);

        DB::table('academic_achievements')
            ->where('academic_achievement', 'اعدادية')
            ->where('min_job_grade_id', 10)
            ->update(['min_job_grade_id' => 8, 'min_career_stage_id' => 1]);
    }

    public function down(): void
    {
        DB::table('academic_achievements')
            ->where('academic_achievement', 'اعدادية')
            ->where('min_job_grade_id', 8)
            ->update(['min_job_grade_id' => 10]);

        DB::table('academic_achievements')
            ->where('academic_achievement', 'دبلوم')
            ->where('min_job_grade_id', 8)
            ->update(['min_career_stage_id' => 1]);

        if (Schema::hasColumn('job_categories', 'is_teaching')) {
            Schema::table('job_categories', function (Blueprint $table) {
                $table->dropColumn('is_teaching');
            });
        }
    }
};
