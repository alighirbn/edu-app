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
     * هذا Seeder يُنشئ الفئات الهيكلية الأساسية والإضافية من الجدول
     */
    public function run(): void
    {
        DB::beginTransaction();

        try {
            // =============================================================
            // 1. الفئات الهيكلية الأساسية الستة (7 -> 1)
            // =============================================================
            $this->createLegalCategory();
            $this->createTeachingCategory();
            $this->createMedicalCategory();
            $this->createEngineeringCategory();
            $this->createAdministrativeCategory();
            $this->createFinancialCategory();
            $this->createClerkCategory(); // كاتب
            $this->createAccountingClerkCategory(); // كاتب حسابات
            $this->createAccountantCategory(); // محاسب
            $this->createProgrammerCategory(); // مبرمج
            $this->createEngineerCategory(); // مهندس
            $this->createTranslatorCategory(); // مترجم
            $this->createResearcherCategory(); // باحث
            $this->createStatisticianCategory(); // احصائي
            $this->createLibrarianCategory(); // أمين مكتبة
            $this->createCashierCategory(); // أمين صندوق
            $this->createStorekeeperCategory(); // أمين مخزن
            $this->createAuditorCategory(); // مدقق
            $this->createLabAssistantCategory(); // م مختبر
            $this->createServiceAssistantCategory(); // م خدمة
            $this->createDriverCategory(); // سائق
            $this->createCraftsmanCategory(); // حرفي
            $this->createGuardCategory(); // حارس
            $this->createTypistCategory(); // كاتب طابعة
            $this->createTechnicalClerkCategory(); // كاتب فني / مشرف فني
            $this->createComputerOperatorCategory(); // مشغل حاسبة
            $this->createSwitchboardOperatorCategory(); // بدالة
            $this->createProofreaderCategory(); // مصحح
            $this->createDataRecorderCategory(); // مسجل بيانات

            // =============================================================
            // 3. الفئات التجميعية للدرجات الخاصة فقط
            // =============================================================
            $this->createBulkCategories();


            DB::commit();

            $this->command->info('✅ تم إنشاء جميع الفئات والعناوين الوظيفية بنجاح.');
            $this->command->line('   📌 تم تضمين الفئات الهيكلية الستة الأساسية + الفئات الإضافية من الجدول.');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error('❌ خطأ: ' . $e->getMessage());
        }
    }

    // =================================================================
    // الفئات الهيكلية الأساسية الستة
    // =================================================================

    protected function createLegalCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'قانوني', 'category_name_en' => 'Legal', 'sort_order' => 1, 'is_active' => true]);
        $titles = [
            ['name' => 'معاون قانوني', 'grade' => 7],
            ['name' => 'قانوني', 'grade' => 6],
            ['name' => 'مشاور قانوني مساعد', 'grade' => 5],
            ['name' => 'مشاور قانوني', 'grade' => 4],
            ['name' => 'مشاور قانوني أقدم', 'grade' => 3],
            ['name' => 'مستشار قانوني مساعد', 'grade' => 2],
            ['name' => 'مستشار قانوني', 'grade' => 1],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createTeachingCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'تدريسي', 'category_name_en' => 'Teaching', 'sort_order' => 2, 'is_active' => true]);
        $titles = [
            ['name' => 'مدرس رابع', 'grade' => 7],
            ['name' => 'مدرس ثالث', 'grade' => 6],
            ['name' => 'مدرس ثاني', 'grade' => 5],
            ['name' => 'مدرس أول', 'grade' => 4],
            ['name' => 'مدرس أقدم', 'grade' => 3],
            ['name' => 'مدرس أقدم ثاني', 'grade' => 2],
            ['name' => 'مدرس أقدم أول', 'grade' => 1],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createMedicalCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'طبي', 'category_name_en' => 'Medical', 'sort_order' => 3, 'is_active' => true]);
        $titles = [
            ['name' => 'طبيب تدرج', 'grade' => 7],
            ['name' => 'طبيب', 'grade' => 6],
            ['name' => 'طبيب ممارس بفرع', 'grade' => 5],
            ['name' => 'طبيب عمومي أقدم', 'grade' => 4],
            ['name' => 'طبيب اختصاص', 'grade' => 3],
            ['name' => 'طبيب اختصاص أقدم', 'grade' => 2],
            ['name' => 'رئيس أطباء اختصاص', 'grade' => 1],
        ];
        $this->createTitlesAndRules($category, $titles);
    }


    protected function createEngineeringCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'هندسي', 'category_name_en' => 'Engineering', 'sort_order' => 4, 'is_active' => true]);
        $titles = [
            ['name' => 'مهندس مساعد', 'grade' => 7],
            ['name' => 'مهندس', 'grade' => 6],
            ['name' => 'مهندس أقدم', 'grade' => 5],
            ['name' => 'معاون رئيس مهندسين', 'grade' => 4],
            ['name' => 'رئيس مهندسين', 'grade' => 3],
            ['name' => 'رئيس مهندسين أقدم', 'grade' => 2],
            ['name' => 'خبير / مهندس استشاري', 'grade' => 1],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createAdministrativeCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'إداري', 'category_name_en' => 'Administrative', 'sort_order' => 5, 'is_active' => true]);
        $titles = [
            ['name' => 'كاتب', 'grade' => 7],
            ['name' => 'موظف إداري', 'grade' => 6],
            ['name' => 'موظف إداري أقدم', 'grade' => 5],
            ['name' => 'معاون مدير', 'grade' => 4],
            ['name' => 'مدير', 'grade' => 3],
            ['name' => 'مدير أقدم', 'grade' => 2],
            ['name' => 'معاون مدير عام', 'grade' => 1],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createFinancialCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'مالي ومحاسبي', 'category_name_en' => 'Financial and Accounting', 'sort_order' => 6, 'is_active' => true]);
        $titles = [
            ['name' => 'معاون محاسب', 'grade' => 7],
            ['name' => 'محاسب', 'grade' => 6],
            ['name' => 'محاسب أقدم', 'grade' => 5],
            ['name' => 'معاون مدير حسابات', 'grade' => 4],
            ['name' => 'مدير حسابات', 'grade' => 3],
            ['name' => 'مدير حسابات أقدم', 'grade' => 2],
            ['name' => 'رئيس ديوان الرقابة المالية', 'grade' => 1],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    // =================================================================
    // الفئات الهيكلية الإضافية من الجدول
    // =================================================================

    protected function createClerkCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'كاتب', 'category_name_en' => 'Clerk', 'sort_order' => 7, 'is_active' => true]);
        $titles = [
            ['name' => 'كاتب', 'grade' => 8],
            ['name' => 'م ملاحظ', 'grade' => 7],
            ['name' => 'ملاحظ', 'grade' => 6],
            ['name' => 'ملاحظين', 'grade' => 5],
            ['name' => 'م مدير', 'grade' => 4],
            ['name' => 'مدير', 'grade' => 3],
            ['name' => 'مدير اقدم', 'grade' => 2],
            ['name' => 'مدير اقدم اول', 'grade' => 1],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createAccountingClerkCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'كاتب حسابات', 'category_name_en' => 'Accounting Clerk', 'sort_order' => 8, 'is_active' => true]);
        $titles = [
            ['name' => 'كاتب حسابات', 'grade' => 8],
            ['name' => 'م محاسب', 'grade' => 7],
            ['name' => 'محاسب', 'grade' => 6],
            ['name' => 'محاسب اقدم', 'grade' => 5],
            ['name' => 'م مدير حسابات', 'grade' => 4],
            ['name' => 'مدير حسابات', 'grade' => 3],
            ['name' => 'مدير حسابات اقدم', 'grade' => 2],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createAccountantCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'محاسب', 'category_name_en' => 'Accountant', 'sort_order' => 9, 'is_active' => true]);
        $titles = [
            ['name' => 'م محاسب', 'grade' => 7],
            ['name' => 'محاسب', 'grade' => 6],
            ['name' => 'محاسب اقدم', 'grade' => 5],
            ['name' => 'م مدير حسابات', 'grade' => 4],
            ['name' => 'مدير حسابات', 'grade' => 3],
            ['name' => 'مدير حسابات اقدم', 'grade' => 2],
            ['name' => 'مدير حسابات اقدم اول', 'grade' => 1],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createProgrammerCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'مبرمج', 'category_name_en' => 'Programmer', 'sort_order' => 10, 'is_active' => true]);
        $titles = [
            ['name' => 'م مبرمج', 'grade' => 7],
            ['name' => 'مبرمج', 'grade' => 6],
            ['name' => 'مبرمج اقدم', 'grade' => 5],
            ['name' => 'م رئيس مبرمجين', 'grade' => 4],
            ['name' => 'رئيس مبرمجين', 'grade' => 3],
            ['name' => 'رئيس مبرمجين اقدم', 'grade' => 2],
            ['name' => 'ر مبرمجين اقدم اول', 'grade' => 1],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createEngineerCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'مهندس', 'category_name_en' => 'Engineer', 'sort_order' => 11, 'is_active' => true]);
        $titles = [
            ['name' => 'م مهندس', 'grade' => 7],
            ['name' => 'مهندس', 'grade' => 6],
            ['name' => 'مهندس اقدم', 'grade' => 5],
            ['name' => 'م رئيس مهندسين', 'grade' => 4],
            ['name' => 'رئيس مهندسين', 'grade' => 3],
            ['name' => 'رئيس مهندسين اقدم', 'grade' => 2],
            ['name' => 'ر مهندسين اقدم اول', 'grade' => 1],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createTranslatorCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'مترجم', 'category_name_en' => 'Translator', 'sort_order' => 12, 'is_active' => true]);
        $titles = [
            ['name' => 'م مترجم', 'grade' => 7],
            ['name' => 'مترجم', 'grade' => 6],
            ['name' => 'مترجم اقدم', 'grade' => 5],
            ['name' => 'م رئيس مترجمين', 'grade' => 4],
            ['name' => 'رئيس مترجمين', 'grade' => 3],
            ['name' => 'رئيس مترجمين اقدم', 'grade' => 2],
            ['name' => 'ر مترجمين اقدم اول', 'grade' => 1],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createResearcherCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'باحث', 'category_name_en' => 'Researcher', 'sort_order' => 13, 'is_active' => true]);
        $titles = [
            ['name' => 'م باحث', 'grade' => 7],
            ['name' => 'باحث', 'grade' => 6],
            ['name' => 'باحث اقدم', 'grade' => 5],
            ['name' => 'م رئيس ابحاث', 'grade' => 4],
            ['name' => 'رئيس ابحاث', 'grade' => 3],
            ['name' => 'رئيس ابحاث اقدم', 'grade' => 2],
            ['name' => 'ر ابحاث اقدم اول', 'grade' => 1],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createStatisticianCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'احصائي', 'category_name_en' => 'Statistician', 'sort_order' => 14, 'is_active' => true]);
        $titles = [
            ['name' => 'م احصائي', 'grade' => 7],
            ['name' => 'احصائي', 'grade' => 6],
            ['name' => 'احصائي اقدم', 'grade' => 5],
            ['name' => 'م راحصائيين', 'grade' => 4],
            ['name' => 'راحصائيين', 'grade' => 3],
            ['name' => 'راحصائيين اقدم', 'grade' => 2],
            ['name' => 'ر احصائيين اقدم اول', 'grade' => 1],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createLibrarianCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'أمين مكتبة', 'category_name_en' => 'Librarian', 'sort_order' => 15, 'is_active' => true]);
        $titles = [
            ['name' => 'م امين مكتبة', 'grade' => 7],
            ['name' => 'امين مكتبة', 'grade' => 6],
            ['name' => 'امين مكتبة اقدم', 'grade' => 5],
            ['name' => 'م رامناء مكتبة اقدم', 'grade' => 4],
            ['name' => 'رامناء مكتبة اقدم', 'grade' => 3],
            ['name' => 'ر امناء مكتبة اقدم', 'grade' => 2],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createCashierCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'أمين صندوق', 'category_name_en' => 'Cashier', 'sort_order' => 16, 'is_active' => true]);
        $titles = [
            ['name' => 'امين صندوق', 'grade' => 8],
            ['name' => 'امين صندوق اقدم', 'grade' => 7],
            ['name' => 'ر امناء صناديق', 'grade' => 6],
            ['name' => 'ر امناء صناديق اقدم', 'grade' => 5],
            ['name' => 'معاون خدمة اقدم', 'grade' => 4],
            ['name' => 'م موظفة خدمة اقدم', 'grade' => 3],
            ['name' => 'ر موظف خدمة اقدم', 'grade' => 2],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createStorekeeperCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'أمين مخزن', 'category_name_en' => 'Storekeeper', 'sort_order' => 17, 'is_active' => true]);
        $titles = [
            ['name' => 'م امين مخزن', 'grade' => 7],
            ['name' => 'امين مخزن', 'grade' => 6],
            ['name' => 'امين مخزن فني', 'grade' => 5],
            ['name' => 'امين مخزن اقدم', 'grade' => 4],
            ['name' => 'مدير مخازن', 'grade' => 3],
            ['name' => 'مدير مخازن اقدم', 'grade' => 2],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createAuditorCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'مدقق', 'category_name_en' => 'Auditor', 'sort_order' => 18, 'is_active' => true]);
        $titles = [
            ['name' => 'م مدقق', 'grade' => 7],
            ['name' => 'مدقق', 'grade' => 6],
            ['name' => 'مدقق اقدم', 'grade' => 5],
            ['name' => 'م مدير تدقيق', 'grade' => 4],
            ['name' => 'مدير تدقيق', 'grade' => 3],
            ['name' => 'مدير تدقيق اقدم', 'grade' => 2],
            ['name' => 'مدير تدقيق اقدم اول', 'grade' => 1],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createLabAssistantCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'م مختبر', 'category_name_en' => 'Lab Assistant', 'sort_order' => 19, 'is_active' => true]);
        $titles = [
            ['name' => 'معاون مختبر', 'grade' => 8],
            ['name' => 'معاون مختبر متدرب', 'grade' => 7],
            ['name' => 'معاون مختبر اقدم', 'grade' => 6],
            ['name' => 'ر م مختبر اقدم', 'grade' => 5],
            ['name' => 'ر م مختبر اقدم', 'grade' => 4],
            ['name' => 'رئيس مساعد مختبر اقدم', 'grade' => 3],
            ['name' => 'رئيس مساعد مختبر اقدم ثاني', 'grade' => 2],
            ['name' => 'رئيس مساعد مختبر اقدم اول', 'grade' => 1],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createServiceAssistantCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'م خدمة', 'category_name_en' => 'Service Assistant', 'sort_order' => 20, 'is_active' => true]);
        $titles = [
            ['name' => 'موظف خدمات', 'grade' => 8],
            ['name' => 'م خدمة اقدم', 'grade' => 7],
            ['name' => 'م خدمة اقدم', 'grade' => 6],
            ['name' => 'ر م خدمة اقدم', 'grade' => 5],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createDriverCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'سائق', 'category_name_en' => 'Driver', 'sort_order' => 21, 'is_active' => true]);
        $titles = [
            ['name' => 'سائق ثاني', 'grade' => 10],
            ['name' => 'سائق اول', 'grade' => 9],
            ['name' => 'سائق اقدم', 'grade' => 8],
            ['name' => 'ر سواق اقدم', 'grade' => 6],
            ['name' => 'ر سواق اقدم اول', 'grade' => 4],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createCraftsmanCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'حرفي', 'category_name_en' => 'Craftsman', 'sort_order' => 22, 'is_active' => true]);
        $titles = [
            ['name' => 'حرفي', 'grade' => 10],
            ['name' => 'حرفي اول', 'grade' => 9],
            ['name' => 'حرفي اقدم', 'grade' => 8],
            ['name' => 'م ر حرفيين', 'grade' => 7],
            ['name' => 'ر حرفيين', 'grade' => 6],
            ['name' => 'ر حرفيين اقدم', 'grade' => 5],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createGuardCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'حارس', 'category_name_en' => 'Guard', 'sort_order' => 23, 'is_active' => true]);
        $titles = [
            ['name' => 'حارس ثاني', 'grade' => 10],
            ['name' => 'حارس اول', 'grade' => 9],
            ['name' => 'حارس اقدم', 'grade' => 8],
            ['name' => 'م ر حراس', 'grade' => 7],
            ['name' => 'ر حراس', 'grade' => 6],
            ['name' => 'ر حراس اقدم', 'grade' => 5],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createTypistCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'كاتب طابعة', 'category_name_en' => 'Typist', 'sort_order' => 24, 'is_active' => true]);
        $titles = [
            ['name' => 'كاتب طابعة ثالث', 'grade' => 10],
            ['name' => 'كاتب طابعة ثاني', 'grade' => 9],
            ['name' => 'كاتب طابعة اول', 'grade' => 8],
            ['name' => 'كاتب طابعة اقدم', 'grade' => 7],
            ['name' => 'م ر كتاب طابعة اقدم', 'grade' => 6],
            ['name' => 'ر كتاب طابعة اقدم', 'grade' => 5],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createTechnicalClerkCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'كاتب فني / مشرف فني', 'category_name_en' => 'Technical Clerk / Supervisor', 'sort_order' => 25, 'is_active' => true]);
        $titles = [
            ['name' => 'كاتب فني / فني', 'grade' => 8],
            ['name' => 'م ملاحظ فني', 'grade' => 7],
            ['name' => 'ملاحظ فني', 'grade' => 6],
            ['name' => 'ر ملاحظين فني', 'grade' => 5],
            ['name' => 'م مدير فني', 'grade' => 4],
            ['name' => 'مدير فني', 'grade' => 3],
            ['name' => 'مدير فني اقدم', 'grade' => 2],
            ['name' => 'م ف اقدم ثاني', 'grade' => 1],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createComputerOperatorCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'مشغل حاسبة', 'category_name_en' => 'Computer Operator', 'sort_order' => 26, 'is_active' => true]);
        $titles = [
            ['name' => 'مشغل حاسبة', 'grade' => 8],
            ['name' => 'مشغل حاسبة اقدم', 'grade' => 6],
            ['name' => 'ر مشغلي حاسبة', 'grade' => 5],
            ['name' => 'ر مشغلي حاسبة اقدم', 'grade' => 3],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createSwitchboardOperatorCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'بدالة', 'category_name_en' => 'Switchboard Operator', 'sort_order' => 27, 'is_active' => true]);
        $titles = [
            ['name' => 'مشغل بدالة', 'grade' => 10],
            ['name' => 'معاون بدالة اول', 'grade' => 9],
            ['name' => 'مأمور بدالة', 'grade' => 8],
            ['name' => 'مأمور بدالة اقدم', 'grade' => 7],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createProofreaderCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'مصحح', 'category_name_en' => 'Proofreader', 'sort_order' => 28, 'is_active' => true]);
        $titles = [
            ['name' => 'مصحح', 'grade' => 6],
            ['name' => 'مصحح اقدم', 'grade' => 5],
            ['name' => 'م ر مصححين', 'grade' => 4],
            ['name' => 'ر مصححين', 'grade' => 3],
            ['name' => 'ر مصححين اقدم', 'grade' => 2],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    protected function createDataRecorderCategory(): void
    {
        $category = JobCategory::create(['category_name' => 'مسجل بيانات', 'category_name_en' => 'Data Recorder', 'sort_order' => 29, 'is_active' => true]);
        $titles = [
            ['name' => 'مسجل بيانات', 'grade' => 8],
            ['name' => 'مشرف بيانات', 'grade' => 7],
            ['name' => 'مشرف بيانات اقدم', 'grade' => 6],
            ['name' => 'ر مشرف بيانات', 'grade' => 5],
        ];
        $this->createTitlesAndRules($category, $titles);
    }

    // =================================================================
    // الفئات التجميعية للدرجات الخاصة فقط
    // =================================================================

    protected function createBulkCategories(): void
    {
        // الدرجات الخاصة (أ) - ستُعطى grade_id = 0
        $this->createBulkTitleCategory('الدرجات العليا (أ)', 'Special_A', 0, [
            'وكيل وزارة',
            'محافظ',
            'مستشار',
            'رئيس المجلس العراقي للاختصاصات الطبية',
            'رئيس مجلس شورى الدولة',
            'رئيس الجهاز',
            'رئيس جهاز الاشراف',
            'سفير',
            'رئيس جامعة',
            'مفتش عام',
            'الامين العام',
            'رئيس الديوان',
            'رئيس المحكمة',
            'نواب رئيس المحكمة',
            'رئيس هيئة التقاعد الوطنية',
            'نائب رئيس ديوان الرقابة المالية',
            'مستشار الأمن القومي',
            'نائب المستشار',
            'نائب رئيس الهيئة الوطنية للاستثمار',
            'رئيس ديوان مجلس النواب',
            'قضاة المحكمة',
            'قضاة محكمة التمييز',
            'رئيس هيئة الاشراف القضائي',
            'رئيس الادعاء العام',
            'نائب رئيس هيئة النزاهة',
            'فريق اول',
            'فريق',
            'نائب رئيس المفوضية',
            'رئيس الهيئة العراقية للحاسبات والمعلوماتية',
        ]);

        $this->createBulkTitleCategory('الدرجات العليا (ب)', 'Special_B', 0, [
            'نائب محافظ',
            'قاضي',
            'قاضي / صنف اول',
            'قاضي / صنف ثاني',
            'قاضي / صنف ثالث',
            'قاضي / صنف رابع',
            'مدعي عام / صنف اول',
            'مدعي عام / صنف ثاني',
            'مدعي عام / صنف ثالث',
            'مدعي عام / صنف رابع',
            'مدير عام',
            'قائممقام',
            'عميد',
            'رئيس الهيئة',
            'مساعد رئيس جامعة',
            'مفتش اداري',
            'مستشار مساعد',
            'معاون رئيس الديوان',
            'وزير مفوض',
            'رئيس قسم علمي',
            'لواء',
        ]);
    }

    // =================================================================
    // وظائف المساعدة
    // =================================================================

    /**
     * Helper: إنشاء المسميات والقواعد مع الربط الكامل (للفئات الهيكلية)
     */
    protected function createTitlesAndRules(JobCategory $category, array $titles): void
    {
        $previousJobTitleId = null;

        foreach ($titles as $index => $titleData) {
            $jobTitle = Job_Title::create([
                'job_title' => $titleData['name'],
                'job_category_id' => $category->id,
                'next_job_title_id' => null,
                'job_grade_id' => $titleData['grade'],
            ]);

            JobTitleRule::create([
                'job_category_id' => $category->id,
                'job_title_id' => $jobTitle->id,
                'job_grade_id' => $titleData['grade'],
                'next_job_title_id' => null,
                'job_category' => $category->category_name,
                'is_active' => true,
                'notes' => "تم الإنشاء تلقائياً - {$category->category_name}",
            ]);

            if ($previousJobTitleId) {
                Job_Title::where('id', $previousJobTitleId)
                    ->update(['next_job_title_id' => $jobTitle->id]);

                JobTitleRule::where('job_title_id', $previousJobTitleId)
                    ->where('job_category_id', $category->id)
                    ->update(['next_job_title_id' => $jobTitle->id]);
            }

            $previousJobTitleId = $jobTitle->id;
        }

        $this->command->info("   ✓ {$category->category_name}: " . count($titles) . " مسمى (هيكلي)");
    }

    /**
     * Helper: إنشاء المسميات والقواعد بدون ربط (للفئات التجميعية)
     */
    protected function createBulkTitleCategory(string $categoryName, string $categoryNameEn, int $gradeId, array $titles, bool $isActive = true): void
    {
        $category = JobCategory::create([
            'category_name' => $categoryName,
            'category_name_en' => $categoryNameEn,
            'description' => "عناوين تجميعية للدرجات الخاصة",
            'sort_order' => 100 + $gradeId,
            'is_active' => $isActive,
        ]);

        foreach ($titles as $titleName) {
            $jobTitle = Job_Title::create([
                'job_title' => $titleName,
                'job_category_id' => $category->id,
                'next_job_title_id' => null,
                'job_grade_id' => $gradeId,
            ]);

            JobTitleRule::create([
                'job_category_id' => $category->id,
                'job_title_id' => $jobTitle->id,
                'job_grade_id' => $gradeId,
                'next_job_title_id' => null,
                'job_category' => $category->category_name,
                'is_active' => true,
                'notes' => "تم الإنشاء تلقائياً - {$category->category_name}",
            ]);
        }

        $this->command->line("   ➕ {$category->category_name}: " . count($titles) . " مسمى (تجميعي للدرجات الخاصة)");
    }
}
