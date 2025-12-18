<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// البحث عن الموظف
$employee = \App\Models\Basic\Employee\Employee::where('full_name', 'like', '%اباذر%')
    ->where('full_name', 'like', '%كريطي%')
    ->first();

if (!$employee) {
    echo "❌ لم يتم العثور على الموظف\n";
    exit(1);
}

echo "✅ تم العثور على الموظف: {$employee->full_name}\n";
echo "المعرف: {$employee->id}\n";
echo "الدرجة الحالية: {$employee->job_grade_id}\n";
echo "المرحلة الحالية: {$employee->career_stage_id}\n";
echo str_repeat("=", 80) . "\n\n";

// إنشاء الخدمة
$service = new \App\Services\EmployeeCalculation\AllowanceCalculationService();

// 1. معرفة المرحلة التي بدأ بها في الدرجة الحالية
$startingStage = $service->getStartingStageInCurrentGrade($employee);
echo "📍 المرحلة التي بدأ بها في الدرجة الحالية: {$startingStage}\n";

// 2. عد العلاوات الفعلية (مع الافتراضية)
$totalAllowances = $service->countAllowancesInCurrentGrade($employee);
echo "📊 إجمالي العلاوات (مع الافتراضية): {$totalAllowances}\n";

// 3. عد العلاوات من السجل فقط
$allowancesFromHistory = \App\Models\HR\AllowanceHistory::where('employee_id', $employee->id)
    ->where('job_grade_id', $employee->job_grade_id)
    ->count();
echo "📋 العلاوات من السجل فقط: {$allowancesFromHistory}\n";

// 4. حساب العلاوات الافتراضية
$implicitAllowances = $startingStage - 1;
echo "🎯 العلاوات الافتراضية (من التسريع): {$implicitAllowances}\n";

echo str_repeat("=", 80) . "\n\n";

// 5. الحصول على قاعدة الدرجة
$gradeRule = \App\Models\HR\JobGradeRule::forGrade($employee->job_grade_id);
if ($gradeRule) {
    echo "📜 قاعدة الدرجة:\n";
    echo "   - الحد الأقصى للعلاوات: {$gradeRule->max_allowances}\n";

    $remaining = $service->getRemainingAllowances($employee);
    if ($remaining === -1) {
        echo "   - العلاوات المتبقية: غير محدود (آخر درجة)\n";
    } else {
        echo "   - العلاوات المتبقية: {$remaining}\n";
    }

    echo "\n";
}

// 6. عرض تفاصيل الحساب الكاملة
echo "📊 تفاصيل حساب العلاوة:\n";
echo str_repeat("-", 80) . "\n";

$details = $service->getAllowanceCalculationDetails($employee);

if ($details['has_missing_data']) {
    echo "❌ بيانات ناقصة:\n";
    foreach ($details['missing_data'] as $missing) {
        echo "   - {$missing}\n";
    }
} else {
    echo "تاريخ البداية: {$details['start_date']} ({$details['start_date_source']})\n";
    echo "الأشهر الأساسية: {$details['base_months']}\n";
    echo "القدم من كتب الشكر: -{$details['advancement_months']} شهر\n";
    echo "التأخير من العقوبات: +{$details['delay_months']} شهر\n";
    echo "مجموع الأشهر المطلوبة: {$details['total_required_months']} شهر\n";
    echo "\nالتاريخ النظري (قبل الإجازات): {$details['raw_next_allowance_date']}\n";
    echo "الأشهر المضافة من الإجازات: {$details['leave_excluded_months']} شهر\n";
    echo "تاريخ الاستحقاق النهائي: {$details['next_allowance_date']}\n";
    echo "\nالأشهر الماضية: {$details['months_passed']}\n";
    echo "الأشهر المتبقية: {$details['months_remaining']}\n";
    echo "\nمستحق للعلاوة؟ " . ($details['is_eligible'] ? '✅ نعم' : '❌ لا') . "\n";
    echo "\nالمعادلة: {$details['calculation_formula']}\n";
}

echo "\n" . str_repeat("=", 80) . "\n";

// 7. التحقق من التسريع
echo "\n🚀 فحص سجل التسريع:\n";
echo str_repeat("-", 80) . "\n";

$accelerations = \App\Models\HR\AcademicPlacementAcceleration::where('employee_id', $employee->id)
    ->orderBy('acceleration_step')
    ->get();

if ($accelerations->isEmpty()) {
    echo "لا يوجد سجل تسريع لهذا الموظف\n";
} else {
    echo "عدد خطوات التسريع: {$accelerations->count()}\n\n";
    foreach ($accelerations as $acc) {
        echo "الخطوة {$acc->acceleration_step}: ";
        echo "من درجة {$acc->from_job_grade}/مرحلة {$acc->from_career_stage} ";
        echo "إلى درجة {$acc->to_job_grade}/مرحلة {$acc->to_career_stage} ";
        echo "- الحالة: {$acc->status}\n";
    }
}

echo "\n" . str_repeat("=", 80) . "\n";

// 8. عرض سجل الترفيعات
echo "\n📈 سجل الترفيعات:\n";
echo str_repeat("-", 80) . "\n";

$promotions = \App\Models\HR\PromotionHistory::where('employee_id', $employee->id)
    ->orderBy('promotion_date', 'desc')
    ->get();

if ($promotions->isEmpty()) {
    echo "لا يوجد سجل ترفيعات لهذا الموظف\n";
} else {
    foreach ($promotions as $promo) {
        echo "📅 {$promo->promotion_date}: ";
        echo "من درجة {$promo->from_job_grade}/مرحلة {$promo->from_career_stage} ";
        echo "إلى درجة {$promo->to_job_grade}/مرحلة {$promo->to_career_stage}\n";
    }
}

echo "\n" . str_repeat("=", 80) . "\n";

// 9. عرض سجل العلاوات في الدرجة الحالية
echo "\n💰 سجل العلاوات في الدرجة الحالية ({$employee->job_grade_id}):\n";
echo str_repeat("-", 80) . "\n";

$allowanceHistory = \App\Models\HR\AllowanceHistory::where('employee_id', $employee->id)
    ->where('job_grade_id', $employee->job_grade_id)
    ->orderBy('allowance_date')
    ->get();

if ($allowanceHistory->isEmpty()) {
    echo "لا يوجد سجل علاوات في الدرجة الحالية\n";
} else {
    foreach ($allowanceHistory as $idx => $allowance) {
        echo "العلاوة " . ($idx + 1) . " - {$allowance->allowance_date}: ";
        echo "من مرحلة {$allowance->from_career_stage} إلى {$allowance->to_career_stage} ";
        echo "({$allowance->old_salary} → {$allowance->new_salary})\n";
    }
}

echo "\n" . str_repeat("=", 80) . "\n";
echo "\n✅ الفحص اكتمل!\n";
