<?php

namespace Database\Seeders;

use App\Models\HR\PenaltyType;
use Illuminate\Database\Seeder;

class PenaltyTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * تم إنشاء هذا Seeder بناءً على:
     * - المادة 8 من قانون انضباط موظفي الدولة العراقي
     * - المادة 9 (تطبيق العقوبة الأشد)
     * - المادة 21 (إلغاء العقوبة بالشكر)
     */
    public function run(): void
    {
        $penaltyTypes = [
            // ✅ 1. لفت النظر - المادة 8 أولاً
            [
                'penalty_name' => 'لفت النظر',
                'penalty_code' => 'attention',
                'base_delay_months' => 3, // ✅ 3 أشهر حسب القانون
                'requires_custom_calculation' => false,
                'calculation_formula' => null,
                'affects_allowance' => true,
                'affects_promotion' => true,
                'severity_level' => 1, // الأخف
                'can_be_cancelled_by_appreciation' => true, // ✅ المادة 21 ثانياً
                'appreciations_required_to_cancel' => 1, // ✅ شكر واحد
                'legal_description' => 'يكون بإشعار الموظف تحريرياً بالمخالفة التي ارتكبها وتوجيهه لتحسين سلوكه الوظيفي ويترتب على هذه العقوبة تأخير الترفيع أو الزيادة مدة ثلاثة أشهر.',
                'notes' => 'يمكن إلغاء العقوبة بشكر واحد (المادة 21 ثانياً)',
                'is_active' => true,
            ],

            // ✅ 2. الإنذار - المادة 8 ثانياً
            [
                'penalty_name' => 'الإنذار',
                'penalty_code' => 'warning',
                'base_delay_months' => 6, // ✅ 6 أشهر حسب القانون
                'requires_custom_calculation' => false,
                'calculation_formula' => null,
                'affects_allowance' => true,
                'affects_promotion' => true,
                'severity_level' => 2,
                'can_be_cancelled_by_appreciation' => true, // ✅ المادة 21 ثانياً
                'appreciations_required_to_cancel' => 2, // ✅ شكرين
                'legal_description' => 'يكون بإشعار الموظف تحريرياً بالمخالفة التي ارتكبها وتحذيره من الإخلال بواجبات وظيفته مستقبلاً ويترتب على هذه العقوبة تأخير الترفيع أو الزيادة مدة ستة أشهر.',
                'notes' => 'يمكن إلغاء العقوبة بشكرين (المادة 21 ثانياً)',
                'is_active' => true,
            ],

            // ✅ 3. قطع الراتب - المادة 8 ثالثاً
            [
                'penalty_name' => 'قطع الراتب',
                'penalty_code' => 'salary_cut',
                'base_delay_months' => null, // يعتمد على عدد الأيام
                'requires_custom_calculation' => true, // ✅ يحتاج حساب خاص
                'calculation_formula' => 'days <= 5 ? 5 : days', // ✅ القانون: 5 أشهر إذا ≤5 أيام، وإلا شهر عن كل يوم
                'affects_allowance' => true,
                'affects_promotion' => true,
                'severity_level' => 3,
                'can_be_cancelled_by_appreciation' => false,
                'appreciations_required_to_cancel' => 0,
                'legal_description' => 'يكون بحسم القسط اليومي من راتب الموظف لمدة لا تتجاوز عشرة أيام. التأخير: 5 أشهر إذا كانت المدة ≤ 5 أيام، أو شهر عن كل يوم إذا تجاوزت 5 أيام.',
                'notes' => 'يجب تحديد عدد الأيام (1-10)، ويتم حساب التأخير تلقائياً',
                'is_active' => true,
            ],

            // ✅ 4. التوبيخ - المادة 8 رابعاً
            [
                'penalty_name' => 'التوبيخ',
                'penalty_code' => 'reprimand',
                'base_delay_months' => 12, // ✅ سنة واحدة حسب القانون
                'requires_custom_calculation' => false,
                'calculation_formula' => null,
                'affects_allowance' => true,
                'affects_promotion' => true,
                'severity_level' => 4,
                'can_be_cancelled_by_appreciation' => false,
                'appreciations_required_to_cancel' => 0,
                'legal_description' => 'يكون بإشعار الموظف تحريرياً بالمخالفة التي ارتكبها والأسباب التي جعلت سلوكه غير مرض ويطلب إليه وجوب اجتناب المخالفة وتحسين سلوكه الوظيفي ويترتب على هذه العقوبة تأخير الترفيع أو الزيادة مدة سنة واحدة.',
                'notes' => 'من العقوبات الشديدة التي تدخل في حساب الفصل (المادة 8 سابعاً)',
                'is_active' => true,
            ],

            // ✅ 5. إنقاص الراتب - المادة 8 خامساً
            [
                'penalty_name' => 'إنقاص الراتب',
                'penalty_code' => 'salary_reduction',
                'base_delay_months' => 24, // ✅ سنتان حسب القانون
                'requires_custom_calculation' => false,
                'calculation_formula' => null,
                'affects_allowance' => true,
                'affects_promotion' => true,
                'severity_level' => 5,
                'can_be_cancelled_by_appreciation' => false,
                'appreciations_required_to_cancel' => 0,
                'legal_description' => 'يكون بقطع مبلغ من راتب الموظف بنسبة لا تتجاوز 10% من راتبه الشهري لمدة لا تقل عن ستة أشهر ولا تزيد على سنتين ويترتب على هذه العقوبة تأخير الترفيع أو الزيادة مدة سنتين.',
                'notes' => 'يجب تحديد: نسبة الخصم (حتى 10%) ومدة الخصم (6-24 شهر). من العقوبات الشديدة التي تدخل في حساب الفصل.',
                'is_active' => true,
            ],

            // ✅ 6. تنزيل الدرجة - المادة 8 سادساً
            [
                'penalty_name' => 'تنزيل الدرجة',
                'penalty_code' => 'grade_demotion',
                'base_delay_months' => 36, // ✅ 3 سنوات (فترة التنزيل)
                'requires_custom_calculation' => false,
                'calculation_formula' => null,
                'affects_allowance' => true,
                'affects_promotion' => true,
                'severity_level' => 6,
                'can_be_cancelled_by_appreciation' => false,
                'appreciations_required_to_cancel' => 0,
                'legal_description' => 'يكون بتنزيل راتب الموظف إلى الدرجة الأدنى. يعاد الموظف إلى راتبه الأصلي بعد 3 سنوات مع تدوير المدة المقضية.',
                'notes' => 'من العقوبات الشديدة التي تدخل في حساب الفصل. معقدة ولها تطبيقات مختلفة حسب نظام الخدمة.',
                'is_active' => true,
            ],

            // ✅ 7. الفصل - المادة 8 سابعاً
            [
                'penalty_name' => 'الفصل',
                'penalty_code' => 'dismissal',
                'base_delay_months' => null, // لا يوجد تأخير (الموظف مفصول)
                'requires_custom_calculation' => false,
                'calculation_formula' => null,
                'affects_allowance' => false,
                'affects_promotion' => false,
                'severity_level' => 7,
                'can_be_cancelled_by_appreciation' => false,
                'appreciations_required_to_cancel' => 0,
                'legal_description' => 'تنحية الموظف عن الوظيفة لمدة (1-3 سنوات) أو مدة بقائه في السجن. يمكن إعادة توظيفه بعد انتهاء المدة.',
                'notes' => 'عقوبة قاسية جداً. لا يترتب عليها تأخير لأن الموظف يُفصل من الخدمة مؤقتاً.',
                'is_active' => true,
            ],

            // ✅ 8. العزل - المادة 8 ثامناً
            [
                'penalty_name' => 'العزل',
                'penalty_code' => 'termination',
                'base_delay_months' => null, // لا يوجد تأخير (الموظف معزول نهائياً)
                'requires_custom_calculation' => false,
                'calculation_formula' => null,
                'affects_allowance' => false,
                'affects_promotion' => false,
                'severity_level' => 8, // الأشد
                'can_be_cancelled_by_appreciation' => false,
                'appreciations_required_to_cancel' => 0,
                'legal_description' => 'تنحية الموظف عن الوظيفة نهائياً ولا تجوز إعادة توظيفه في دوائر الدولة والقطاع الاشتراكي.',
                'notes' => 'أشد العقوبات. تطبق في حالات خطيرة جداً. لا يمكن إلغاؤها.',
                'is_active' => true,
            ],
        ];

        foreach ($penaltyTypes as $penaltyType) {
            PenaltyType::create($penaltyType);
        }

        // ✅ رسالة للمطور
        $this->command->info('✅ تم إنشاء أنواع العقوبات الثمانية حسب المادة 8 من قانون انضباط موظفي الدولة العراقي');
        $this->command->info('📝 ملاحظات مهمة:');
        $this->command->line('   - لفت النظر والإنذار يمكن إلغاؤهما بالشكر (المادة 21)');
        $this->command->line('   - قطع الراتب يحتاج حساب خاص حسب عدد الأيام');
        $this->command->line('   - إنقاص الراتب يحتاج تحديد النسبة والمدة');
        $this->command->line('   - التوبيخ وإنقاص الراتب وتنزيل الدرجة تدخل في حساب الفصل');
        $this->command->line('   - الفصل والعزل لا يترتب عليهما تأخير (الموظف خارج الخدمة)');
    }
}
