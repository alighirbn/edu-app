<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Employee\Job_Title;
use App\Models\HR\JobTitleRule;

echo "=== بيانات الموظف ===\n";
$employee = Employee::where('name', 'like', '%اباذر%')->first();
echo "ID: " . $employee->id . "\n";
echo "الاسم: " . $employee->full_name . "\n";
echo "Job Title ID: " . $employee->job_title_id . "\n";
echo "Job Grade ID: " . $employee->job_grade_id . "\n\n";

// الحصول على اسم العنوان الوظيفي
$jobTitle = Job_Title::find($employee->job_title_id);
echo "العنوان الوظيفي: " . ($jobTitle ? $jobTitle->job_title : 'غير موجود') . "\n\n";

// البحث عن قاعدة العنوان الوظيفي
echo "=== البحث عن قاعدة الترفيع ===\n";
$rule = JobTitleRule::where('job_title_id', $employee->job_title_id)
    ->where('job_grade_id', $employee->job_grade_id)
    ->first();

if ($rule) {
    echo "✅ تم العثور على قاعدة!\n";
    echo "Next Job Title ID: " . $rule->next_job_title_id . "\n";
    echo "Is Active: " . ($rule->is_active ? 'نعم' : 'لا') . "\n";

    if ($rule->next_job_title_id) {
        $nextTitle = Job_Title::find($rule->next_job_title_id);
        echo "العنوان الوظيفي التالي: " . ($nextTitle ? $nextTitle->job_title : 'غير موجود') . "\n";
    } else {
        echo "⚠️ العنوان الوظيفي التالي: NULL (لا يوجد عنوان أعلى)\n";
    }
} else {
    echo "❌ لم يتم العثور على قاعدة!\n\n";

    // البحث عن كل القواعد لهذا العنوان الوظيفي
    echo "البحث عن جميع القواعد للعنوان الوظيفي {$employee->job_title_id}:\n";
    $allRules = JobTitleRule::where('job_title_id', $employee->job_title_id)->get();

    if ($allRules->isEmpty()) {
        echo "لا توجد أي قواعد لهذا العنوان الوظيفي في جدول job_title_rules\n";
    } else {
        foreach ($allRules as $r) {
            echo "- الدرجة {$r->job_grade_id}: العنوان التالي = {$r->next_job_title_id}, نشط = " . ($r->is_active ? 'نعم' : 'لا') . "\n";
        }
    }
}

echo "\n=== نتيجة canEmployeeBePromoted ===\n";
echo "يمكن ترفيعه؟ " . ($rule && $rule->next_job_title_id ? 'نعم' : 'لا') . "\n";
