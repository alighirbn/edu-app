<?php

namespace Database\Seeders;

use App\Models\HR\JobCategory;
use App\Models\HR\JobTitleRule;
use App\Models\Basic\Employee\Job_Title;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JobCategoriesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * هذا Seeder يُنشئ فئات وظيفية كاملة مع مسمياتها وقواعدها
     * مع الربط الكامل عبر job_category_id
     */
    public function run(): void
    {
        DB::beginTransaction();

        try {
            // 1. الفئة القانونية
            $this->createLegalCategory();

            // 2. الفئة التدريسية
            $this->createTeachingCategory();

            // 3. الفئة الطبية
            $this->createMedicalCategory();

            // 4. الفئة الهندسية
            $this->createEngineeringCategory();

            // 5. الفئة الإدارية
            $this->createAdministrativeCategory();

            DB::commit();

            $this->command->info('✅ تم إنشاء الفئات الوظيفية بنجاح');
            $this->command->line('   📌 5 فئات وظيفية');
            $this->command->line('   📌 25 مسمى وظيفي');
            $this->command->line('   📌 25 قاعدة ترفيع');
            $this->command->line('   📌 ترابط كامل عبر job_category_id');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error('❌ خطأ: ' . $e->getMessage());
        }
    }

    /**
     * ✅ 1. الفئة القانونية
     */
    protected function createLegalCategory(): void
    {
        $category = JobCategory::create([
            'category_name' => 'قانوني',
            'category_name_en' => 'Legal',
            'description' => 'الوظائف القانونية والاستشارات القانونية في المؤسسة',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $titles = [
            ['name' => 'معاون قانوني', 'grade' => 7],
            ['name' => 'قانوني', 'grade' => 6],
            ['name' => 'مشاور قانوني مساعد', 'grade' => 5],
            ['name' => 'مشاور قانوني', 'grade' => 4],
            ['name' => 'مشاور قانوني أقدم', 'grade' => 3],
        ];

        $this->createTitlesAndRules($category, $titles);
    }

    /**
     * ✅ 2. الفئة التدريسية
     */
    protected function createTeachingCategory(): void
    {
        $category = JobCategory::create([
            'category_name' => 'تدريسي',
            'category_name_en' => 'Teaching',
            'description' => 'الكادر التدريسي في المؤسسات التعليمية',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $titles = [
            ['name' => 'مدرس رابع', 'grade' => 7],
            ['name' => 'مدرس ثالث', 'grade' => 6],
            ['name' => 'مدرس ثاني', 'grade' => 5],
            ['name' => 'مدرس أول', 'grade' => 4],
            ['name' => 'مدرس خبير', 'grade' => 3],
        ];

        $this->createTitlesAndRules($category, $titles);
    }

    /**
     * ✅ 3. الفئة الطبية
     */
    protected function createMedicalCategory(): void
    {
        $category = JobCategory::create([
            'category_name' => 'طبي',
            'category_name_en' => 'Medical',
            'description' => 'الكادر الطبي والصحي في المؤسسات الصحية',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $titles = [
            ['name' => 'طبيب مقيم', 'grade' => 7],
            ['name' => 'طبيب ممارس', 'grade' => 6],
            ['name' => 'طبيب أخصائي مساعد', 'grade' => 5],
            ['name' => 'طبيب أخصائي', 'grade' => 4],
            ['name' => 'طبيب استشاري', 'grade' => 3],
        ];

        $this->createTitlesAndRules($category, $titles);
    }

    /**
     * ✅ 4. الفئة الهندسية
     */
    protected function createEngineeringCategory(): void
    {
        $category = JobCategory::create([
            'category_name' => 'هندسي',
            'category_name_en' => 'Engineering',
            'description' => 'الكادر الهندسي في المشاريع والإنشاءات',
            'sort_order' => 4,
            'is_active' => true,
        ]);

        $titles = [
            ['name' => 'مهندس مساعد', 'grade' => 7],
            ['name' => 'مهندس', 'grade' => 6],
            ['name' => 'مهندس أقدم', 'grade' => 5],
            ['name' => 'مهندس خبير', 'grade' => 4],
            ['name' => 'مهندس استشاري', 'grade' => 3],
        ];

        $this->createTitlesAndRules($category, $titles);
    }

    /**
     * ✅ 5. الفئة الإدارية
     */
    protected function createAdministrativeCategory(): void
    {
        $category = JobCategory::create([
            'category_name' => 'إداري',
            'category_name_en' => 'Administrative',
            'description' => 'الكادر الإداري والموظفون في الأقسام الإدارية',
            'sort_order' => 5,
            'is_active' => true,
        ]);

        $titles = [
            ['name' => 'كاتب', 'grade' => 7],
            ['name' => 'موظف إداري', 'grade' => 6],
            ['name' => 'موظف إداري أقدم', 'grade' => 5],
            ['name' => 'رئيس قسم', 'grade' => 4],
            ['name' => 'مدير دائرة', 'grade' => 3],
        ];

        $this->createTitlesAndRules($category, $titles);
    }

    /**
     * ✅ Helper: إنشاء المسميات والقواعد مع الربط الكامل
     */
    protected function createTitlesAndRules(JobCategory $category, array $titles): void
    {
        $previousJobTitleId = null;

        foreach ($titles as $index => $titleData) {
            // ✅ إنشاء المسمى الوظيفي مع ربطه بالفئة
            $jobTitle = Job_Title::create([
                'job_title' => $titleData['name'],
                'job_category_id' => $category->id,  // ✅ ربط بالفئة
                'next_job_title_id' => null,
                'job_grade_id' => $titleData['grade'],
            ]);

            // ✅ إنشاء القاعدة مع الربط الكامل
            JobTitleRule::create([
                'job_category_id' => $category->id,  // ✅ ربط بالفئة (جديد)
                'job_title_id' => $jobTitle->id,
                'job_grade_id' => $titleData['grade'],
                'next_job_title_id' => null,
                'job_category' => $category->category_name,  // للتوافق مع البيانات القديمة
                'is_active' => true,
                'notes' => "تم الإنشاء تلقائياً - {$category->category_name}",
            ]);

            // ربط المسمى السابق بالحالي
            if ($previousJobTitleId) {
                // تحديث المسمى السابق
                Job_Title::where('id', $previousJobTitleId)
                    ->update(['next_job_title_id' => $jobTitle->id]);

                // تحديث القاعدة السابقة
                JobTitleRule::where('job_title_id', $previousJobTitleId)
                    ->where('job_category_id', $category->id)  // ✅ استخدام job_category_id
                    ->update(['next_job_title_id' => $jobTitle->id]);
            }

            $previousJobTitleId = $jobTitle->id;
        }

        $this->command->info("   ✓ {$category->category_name}: " . count($titles) . " مسمى (مع ربط job_category_id)");
    }
}
