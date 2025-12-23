<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Basic\Employee\Employee;
use App\Models\HR\EmployeeLeave;

echo "====================================\n";
echo "فحص إجازات الموظف وتأثيرها على العلاوة\n";
echo "====================================\n\n";

// البحث عن الموظف
$searchName = 'محمد شهيد شاكر';
$employee = Employee::where('full_name', 'LIKE', "%{$searchName}%")
    ->orWhere('full_name', 'LIKE', '%محمد%')
    ->where('full_name', 'LIKE', '%شهيد%')
    ->where('full_name', 'LIKE', '%شاكر%')
    ->first();

if (!$employee) {
    echo "❌ لم يتم العثور على الموظف\n";
    echo "\nمحاولة عرض جميع الموظفين الذين يحتوي اسمهم على 'محمد':\n\n";

    $employees = Employee::where('full_name', 'LIKE', '%محمد%')->limit(10)->get();
    foreach ($employees as $emp) {
        echo "ID: {$emp->id} | الاسم: {$emp->full_name} | الرقم الوظيفي: {$emp->job_number}\n";
    }
    exit;
}

echo "📋 معلومات الموظف:\n";
echo str_repeat('=', 80) . "\n";
echo "الاسم الكامل: {$employee->full_name}\n";
echo "الرقم الوظيفي: {$employee->job_number}\n";
echo "الدرجة: {$employee->job_grade_id} | المرحلة: {$employee->career_stage_id}\n";
echo "تاريخ المرحلة: " . ($employee->career_stage_date ?? 'غير محدد') . "\n";
echo "تاريخ الدرجة: " . ($employee->job_grade_date ?? 'غير محدد') . "\n";
echo "تاريخ التعيين: " . ($employee->appointment_date ?? 'غير محدد') . "\n";
echo "\n";

// فحص الإجازات
$leaves = EmployeeLeave::with('leaveType')
    ->where('employee_id', $employee->id)
    ->orderBy('start_date', 'desc')
    ->get();

echo "🔍 فحص الإجازات:\n";
echo str_repeat('=', 80) . "\n";

if ($leaves->isEmpty()) {
    echo "❌ لا توجد إجازات مسجلة للموظف\n";
    exit;
}

echo "إجمالي الإجازات: {$leaves->count()}\n\n";

$affectingCount = 0;
$totalAffectingDays = 0;
$totalAffectingMonths = 0;
$pendingReleaseCount = 0;

foreach ($leaves as $leave) {
    echo "\n" . str_repeat('-', 80) . "\n";
    echo "📌 إجازة رقم {$leave->id}:\n";
    echo "   النوع: {$leave->leaveType->name}\n";
    echo "   affects_service: {$leave->leaveType->affects_service}\n";
    echo "   من: " . ($leave->start_date ? $leave->start_date->format('Y-m-d') : 'غير محدد') . "\n";
    echo "   إلى: " . ($leave->end_date ? $leave->end_date->format('Y-m-d') : 'غير محدد') . "\n";

    if ($leave->release_date) {
        echo "   ✅ تاريخ الانفكاك: " . $leave->release_date->format('Y-m-d') . "\n";
        echo "   رقم أمر الانفكاك: " . ($leave->release_order_number ?? 'لا يوجد') . "\n";
    } else {
        echo "   🔴 تاريخ الانفكاك: ❌ لم يصدر\n";
        echo "   رقم أمر الانفكاك: لا يوجد\n";
        if ($leave->status === 'active') {
            $pendingReleaseCount++;
        }
    }

    if ($leave->return_date) {
        echo "   تاريخ المباشرة: " . $leave->return_date->format('Y-m-d') . "\n";
        echo "   رقم أمر المباشرة: " . ($leave->return_order_number ?? 'لا يوجد') . "\n";
    } else {
        echo "   تاريخ المباشرة: لم تتم بعد\n";
    }

    echo "   الحالة: {$leave->status}\n";

    // تحليل التأثير
    $impact = '❌ لا تؤثر';
    $reason = '';
    $affects = false;

    if (!$leave->release_date) {
        $reason = ' 🔴 السبب: لم يصدر أمر انفكاك (release_date = NULL)';
    } elseif ($leave->status === 'cancelled') {
        $reason = ' 🔴 السبب: الإجازة ملغاة';
    } elseif (!in_array($leave->leaveType->affects_service, ['allowance', 'both'])) {
        $reason = ' 🔴 السبب: نوع الإجازة لا يؤثر على العلاوة (affects_service = ' . $leave->leaveType->affects_service . ')';
    } else {
        $impact = '✅ تؤثر على العلاوة';
        $affects = true;
        $endDate = $leave->return_date ?? now();
        $days = $leave->release_date->diffInDays($endDate);
        $months = round($days / 30, 2);
        $reason = " ✅ المدة: {$days} يوم ({$months} شهر تقريباً)";

        $affectingCount++;
        $totalAffectingDays += $days;
        $totalAffectingMonths += $months;
    }

    echo "   \n";
    echo "   التأثير على العلاوة: {$impact}\n";
    echo "   {$reason}\n";
}

echo "\n" . str_repeat('=', 80) . "\n";
echo "📊 ملخص التأثير:\n";
echo str_repeat('=', 80) . "\n";
echo "إجمالي الإجازات: {$leaves->count()}\n";
echo "الإجازات المؤثرة على العلاوة: {$affectingCount}\n";
echo "الإجازات في انتظار الانفكاك: {$pendingReleaseCount}\n";
echo "إجمالي الأيام المؤثرة: {$totalAffectingDays} يوم\n";
echo "إجمالي الأشهر المؤثرة: " . round($totalAffectingMonths, 2) . " شهر\n";

if ($affectingCount > 0) {
    echo "\n✅ نعم، يجب أن يتأخر تاريخ الاستحقاق بمقدار " . round($totalAffectingMonths, 2) . " شهر\n";
} else {
    echo "\n";
    if ($pendingReleaseCount > 0) {
        echo "⚠️ السبب المحتمل: توجد {$pendingReleaseCount} إجازة نشطة لم يصدر لها أمر انفكاك\n";
        echo "   الحل: إصدار أمر انفكاك لهذه الإجازات من خلال النظام\n";
    } else {
        echo "⚠️ لا توجد إجازات مؤثرة على العلاوة\n";
    }
}

echo "\n" . str_repeat('=', 80) . "\n";

// فحص حساب العلاوة
echo "\n📈 فحص حساب استحقاق العلاوة:\n";
echo str_repeat('=', 80) . "\n";

try {
    $allowanceService = new \App\Services\EmployeeCalculation\AllowanceCalculationService();
    $allowanceDetails = $allowanceService->getAllowanceCalculationDetails($employee);

    if (isset($allowanceDetails['has_missing_data']) && $allowanceDetails['has_missing_data']) {
        echo "❌ بيانات ناقصة:\n";
        foreach ($allowanceDetails['missing_data'] as $missing) {
            echo "   - {$missing}\n";
        }
    } else {
        echo "تاريخ البداية: {$allowanceDetails['start_date']}\n";
        echo "المصدر: {$allowanceDetails['start_date_source']}\n";
        echo "الأشهر الأساسية: {$allowanceDetails['base_months']}\n";
        echo "القدم (كتب شكر): -{$allowanceDetails['advancement_months']} شهر\n";
        echo "التأخير (عقوبات): +{$allowanceDetails['delay_months']} شهر\n";

        if (isset($allowanceDetails['leave_excluded_months'])) {
            echo "🔴 الإجازات المؤثرة: +{$allowanceDetails['leave_excluded_months']} شهر\n";
        }

        echo "\nتاريخ الاستحقاق النهائي: {$allowanceDetails['next_allowance_date']}\n";
        echo "الأشهر المتبقية: {$allowanceDetails['months_remaining']}\n";

        if ($allowanceDetails['leave_excluded_months'] > 0) {
            echo "\n✅ الإجازات مؤثرة في الحساب!\n";
        } else {
            echo "\n⚠️ لا توجد إجازات مؤثرة في الحساب\n";
        }
    }
} catch (\Exception $e) {
    echo "❌ خطأ في حساب العلاوة: " . $e->getMessage() . "\n";
}

echo "\n";
