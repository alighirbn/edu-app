<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Basic\Employee\Employee;

echo "=== البحث عن الموظف بالاسم الكامل ===\n";
$employee = Employee::where('full_name', 'like', '%خليل%')->first();

if ($employee) {
    echo "✅ تم العثور على الموظف!\n";
    echo "ID: " . $employee->id . "\n";
    echo "الاسم: " . $employee->full_name . "\n";
    echo "Job Title ID: " . $employee->job_title_id . "\n";
    echo "Job Grade ID: " . $employee->job_grade_id . "\n";
} else {
    echo "❌ لم يتم العثور على موظف باسم يحتوي 'خليل'\n";
}
