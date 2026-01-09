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
echo "    تشخيص مشكلة حساب كتب الشكر للموظف\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

echo "📋 معلومات الموظف:\n";
echo str_repeat("─", 63) . "\n";
echo sprintf("  • الاسم: %s\n", $employee->full_name);
echo sprintf("  • الرقم الوظيفي: %s\n", $employee->id);
echo sprintf("  • الدرجة: %s | المرحلة: %s\n", $employee->job_grade_id, $employee->career_stage_id);
echo sprintf("  • تاريخ المرحلة: %s\n", $employee->career_stage_date);
echo sprintf("  • تاريخ العلاوة القادم (محفوظ): %s\n", $employee->next_allowance_date ?? 'غير محدد');
echo "\n";

// 1. التحقق من كتب الشكر المرتبطة بالموظف
echo "📜 كتب الشكر المرتبطة بالموظف:\n";
echo str_repeat("─", 63) . "\n";

$appreciationLetters = DB::table('appreciation_letter_employee')
    ->join('appreciation_letters', 'appreciation_letter_employee.appreciation_letter_id', '=', 'appreciation_letters.id')
    ->where('appreciation_letter_employee.employee_id', $employee->id)
    ->select('appreciation_letters.*')
    ->orderBy('appreciation_letters.letter_date', 'asc')
    ->get();

if ($appreciationLetters->count() > 0) {
    echo sprintf("  ✅ عدد كتب الشكر: %d\n\n", $appreciationLetters->count());

    foreach ($appreciationLetters as $index => $letter) {
        echo sprintf("  [%d] رقم الكتاب: %s\n", $index + 1, $letter->letter_number);
        echo sprintf("      التاريخ: %s\n", $letter->letter_date);
        echo sprintf("      الحالة: %s\n", $letter->status);
        echo sprintf("      النوع: %s\n", $letter->letter_category ?? 'regular');
        echo "\n";
    }
} else {
    echo "  ⚠️ لا توجد كتب شكر مرتبطة بالموظف!\n\n";
}

// 2. التحقق من استخدام كتب الشكر
echo "🔍 حالة استخدام كتب الشكر:\n";
echo str_repeat("─", 63) . "\n";

$appreciationService = new \App\Services\EmployeeCalculation\AppreciationService();

// الحصول على تاريخ البداية
$allowanceService = new \App\Services\EmployeeCalculation\AllowanceCalculationService();
$allowancesInGrade = $allowanceService->countAllowancesInCurrentGrade($employee);

// تحديد نقطة البداية
if ($allowancesInGrade > 0) {
    $lastAllowance = \App\Models\HR\AllowanceHistory::where('employee_id', $employee->id)
        ->where('job_grade_id', $employee->job_grade_id)
        ->orderBy('allowance_date', 'desc')
        ->first();
    $startDate = $lastAllowance ? \Carbon\Carbon::parse($lastAllowance->allowance_date) : \Carbon\Carbon::parse($employee->career_stage_date);
} else {
    $startDate = \Carbon\Carbon::parse($employee->career_stage_date);
}

echo sprintf("  • تاريخ البداية للحساب: %s\n", $startDate->format('Y-m-d'));
echo sprintf("  • عدد العلاوات في الدرجة: %d\n\n", $allowancesInGrade);

// حساب أشهر القدم
$advancementMonths = $appreciationService->calculateAdvancementMonths(
    $employee,
    $startDate,
    'allowance',
    true
);

echo sprintf("  • أشهر القدم المحسوبة: %d شهر\n", $advancementMonths);

// الحصول على تفاصيل كتب الشكر غير المستخدمة
$unusedLetters = $appreciationService->getUnusedLetters($employee, 'allowance', true, $startDate);

echo sprintf("  • عدد الكتب غير المستخدمة: %d\n\n", count($unusedLetters));

if (!empty($unusedLetters)) {
    echo "  📋 تفاصيل الكتب غير المستخدمة:\n";
    foreach ($unusedLetters as $index => $letter) {
        echo sprintf("     [%d] رقم: %s | تاريخ: %s | أشهر: %d\n",
            $index + 1,
            $letter['letter_number'],
            $letter['letter_date'],
            $letter['advancement_months']
        );
    }
    echo "\n";
}

// 3. حساب تاريخ العلاوة بشكل صحيح
echo "📅 حساب تاريخ العلاوة:\n";
echo str_repeat("─", 63) . "\n";

$nextAllowanceDate = $allowanceService->calculateNextAllowanceDate($employee);

if ($nextAllowanceDate) {
    echo sprintf("  ✅ التاريخ المحسوب: %s\n", $nextAllowanceDate->format('Y-m-d'));
    echo sprintf("  📊 التاريخ المحفوظ في DB: %s\n", $employee->next_allowance_date ?? 'غير محدد');

    if ($employee->next_allowance_date) {
        $savedDate = \Carbon\Carbon::parse($employee->next_allowance_date);
        $diff = $savedDate->diffInMonths($nextAllowanceDate);

        if ($diff > 0) {
            echo sprintf("  ⚠️ الفرق: %d شهر\n", $diff);
            echo "  ❌ التاريخ المحفوظ غير صحيح!\n";
        } else {
            echo "  ✅ التاريخ المحفوظ صحيح\n";
        }
    }
} else {
    echo "  ❌ لم يتم حساب تاريخ العلاوة\n";
}

echo "\n";

// 4. التحقق من تاريخ آخر إعادة حساب
echo "🔄 تاريخ آخر إعادة حساب:\n";
echo str_repeat("─", 63) . "\n";
echo sprintf("  • %s\n", $employee->last_recalculation_date ?? 'لم يتم إعادة الحساب بعد');
echo "\n";

// 5. الخلاصة والتوصيات
echo "═══════════════════════════════════════════════════════════════\n";
echo "                    الخلاصة\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

if ($appreciationLetters->count() > 0 && $advancementMonths == 0) {
    echo "❌ المشكلة: كتب الشكر موجودة لكن لم يتم احتسابها!\n\n";
    echo "💡 السبب المحتمل:\n";
    echo "   • كتب الشكر تم استيرادها بعد إعادة الحساب\n";
    echo "   • أو هناك مشكلة في ربط كتب الشكر بالموظف\n";
    echo "   • أو تواريخ كتب الشكر خارج النطاق الزمني\n\n";
    echo "🔧 الحل:\n";
    echo "   1. إعادة حساب تواريخ الموظف يدوياً\n";
    echo "   2. أو التحقق من تواريخ كتب الشكر\n";
} elseif ($appreciationLetters->count() == 0) {
    echo "❌ المشكلة: لا توجد كتب شكر مرتبطة بالموظف!\n\n";
    echo "💡 السبب: كتب الشكر لم يتم استيرادها أو ربطها بالموظف\n\n";
    echo "🔧 الحل: التحقق من ملف Excel والتأكد من وجود كتب الشكر\n";
} elseif ($nextAllowanceDate && $employee->next_allowance_date
    && $nextAllowanceDate->format('Y-m-d') != $employee->next_allowance_date) {
    echo "⚠️ المشكلة: التاريخ المحفوظ لا يطابق التاريخ المحسوب!\n\n";
    echo "💡 السبب: عملية إعادة الحساب لم تحدث بعد استيراد كتب الشكر\n\n";
    echo "🔧 الحل: إعادة حساب تواريخ الموظف\n";
} else {
    echo "✅ لا توجد مشكلة واضحة - التواريخ متطابقة\n";
}

echo "\n";
echo "═══════════════════════════════════════════════════════════════\n";
