<?php

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Support\Facades\DB;

// تحميل Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// البحث عن الموظف
$employeeName = 'علي عمران موسى';
$employee = \App\Models\Basic\Employee\Employee::where('full_name', 'like', '%' . $employeeName . '%')
    ->first();

if (!$employee) {
    echo "❌ لم يتم العثور على الموظف: {$employeeName}\n";
    exit(1);
}

echo "═══════════════════════════════════════════════════════════════\n";
echo "        حساب موعد العلاوة القادمة للموظف\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

echo "📋 معلومات الموظف:\n";
echo str_repeat("─", 63) . "\n";
echo sprintf("  • الاسم: %s\n", $employee->full_name);
echo sprintf("  • الرقم الوظيفي: %s\n", $employee->id);
echo sprintf("  • الدرجة الوظيفية: %s\n", $employee->job_grade_id ?? 'غير محدد');
echo sprintf("  • المرحلة الحالية: %s\n", $employee->career_stage_id ?? 'غير محدد');
echo sprintf("  • الراتب الحالي: %s\n", number_format($employee->nominal_salary ?? 0, 2));
echo sprintf("  • تاريخ المرحلة: %s\n", $employee->career_stage_date ?? 'غير محدد');
echo sprintf("  • تاريخ الدرجة: %s\n", $employee->job_grade_date ?? 'غير محدد');
echo sprintf("  • تاريخ التعيين: %s\n", $employee->appointment_date ?? 'غير محدد');
echo "\n";

// إنشاء خدمة حساب العلاوات
$allowanceService = new \App\Services\EmployeeCalculation\AllowanceCalculationService();

echo "🔍 التحقق من البيانات المطلوبة:\n";
echo str_repeat("─", 63) . "\n";
$validation = $allowanceService->validateRequiredDataForAllowance($employee);
if ($validation['is_valid']) {
    echo "  ✅ جميع البيانات المطلوبة متوفرة\n\n";
} else {
    echo "  ❌ بيانات ناقصة:\n";
    foreach ($validation['missing_data'] as $missing) {
        echo "     - {$missing}\n";
    }
    echo "\n";
    exit(1);
}

echo "📊 تفاصيل حساب العلاوة:\n";
echo str_repeat("─", 63) . "\n";

// الحصول على تفاصيل الحساب
$details = $allowanceService->getAllowanceCalculationDetails($employee);

if (isset($details['has_missing_data']) && $details['has_missing_data']) {
    echo "  ❌ لا يمكن حساب العلاوة:\n";
    foreach ($details['missing_data'] as $missing) {
        echo "     - {$missing}\n";
    }
    exit(1);
}

if (isset($details['requires_promotion']) && $details['requires_promotion']) {
    echo "  ⚠️ {$details['message']}\n";
    exit(0);
}

if (isset($details['reached_maximum']) && $details['reached_maximum']) {
    echo "  ⚠️ {$details['message']}\n";
    exit(0);
}

if (isset($details['no_allowance_available']) && $details['no_allowance_available']) {
    echo "  ⚠️ {$details['message']}\n";
    exit(0);
}

// عرض التفاصيل
echo sprintf("  • مصدر تاريخ البداية: %s\n", $details['start_date_source']);
echo sprintf("  • تاريخ البداية: %s\n", $details['start_date']);
echo sprintf("  • وجود سجل تاريخي: %s\n\n", $details['has_historical_data'] ? 'نعم' : 'لا');

echo "📐 معادلة الحساب:\n";
echo str_repeat("─", 63) . "\n";
echo sprintf("  • الأشهر الأساسية: %d شهر\n", $details['base_months']);
echo sprintf("  • التقدم (كتب الشكر): -%d شهر\n", $details['advancement_months']);
echo sprintf("  • التأخير (العقوبات): +%d شهر\n", $details['delay_months']);
echo str_repeat("─", 63) . "\n";
echo sprintf("  • المجموع: %d شهر\n", $details['total_required_months']);
echo sprintf("  • المعادلة: %s\n\n", $details['calculation_formula']);

echo "📅 النتائج:\n";
echo str_repeat("─", 63) . "\n";
echo sprintf("  • التاريخ النظري (قبل الإجازات): %s\n", $details['raw_next_allowance_date']);
if ($details['leave_excluded_months'] > 0) {
    echo sprintf("  • التأخير بسبب الإجازات: %d شهر\n", $details['leave_excluded_months']);
}
echo sprintf("  • التاريخ النهائي (بعد الإجازات): %s\n", $details['next_allowance_date']);
echo sprintf("  • الأشهر المنقضية: %d شهر\n", $details['months_passed']);
echo sprintf("  • الأشهر المتبقية: %d شهر\n", $details['months_remaining']);
echo "\n";

echo "✅ حالة الاستحقاق:\n";
echo str_repeat("─", 63) . "\n";
if ($details['is_eligible']) {
    echo "  ✔️ الموظف مستحق للعلاوة الآن\n";
    echo sprintf("  📅 تاريخ الاستحقاق: %s\n", $details['next_allowance_date']);
} else {
    echo "  ⏳ الموظف غير مستحق بعد\n";
    echo sprintf("  📅 موعد الاستحقاق القادم: %s\n", $details['next_allowance_date']);
    echo sprintf("  ⏰ المدة المتبقية: %d شهر تقريباً\n", $details['months_remaining']);
}

echo "\n";
echo "═══════════════════════════════════════════════════════════════\n";
echo "                    انتهى الحساب\n";
echo "═══════════════════════════════════════════════════════════════\n";
