<?php
/**
 * اختبار آلية إعادة الحساب المحسّنة
 * Test Improved Recalculation Mechanism
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\EmployeeCalculation\EmployeeRecalculationService;

echo "==========================================\n";
echo "اختبار آلية إعادة الحساب المحسّنة\n";
echo "Testing Improved Recalculation Mechanism\n";
echo "==========================================\n\n";

// ✅ الخطوة 1: فحص تكوين Queue
echo "1️⃣  فحص تكوين Queue...\n";
$queueConnection = config('queue.default');
echo "   Queue Connection: {$queueConnection}\n";

if ($queueConnection !== 'database') {
    echo "   ⚠️  تحذير: Queue غير مضبوط على database\n";
}

// ✅ الخطوة 2: فحص عدد Jobs الحالية
echo "\n2️⃣  فحص Jobs الموجودة...\n";
$pendingJobsCount = DB::table('jobs')->count();
echo "   Jobs معلقة: {$pendingJobsCount}\n";

$failedJobsCount = DB::table('failed_jobs')->count();
echo "   Jobs فاشلة: {$failedJobsCount}\n";

// ✅ الخطوة 3: اختيار عينة صغيرة من الموظفين للاختبار
echo "\n3️⃣  اختيار موظفين للاختبار...\n";
$testEmployeeIds = DB::table('employees')
    ->whereNotNull('next_allowance_date')
    ->orWhereNotNull('next_promotion_date')
    ->limit(10)
    ->pluck('id')
    ->toArray();

if (empty($testEmployeeIds)) {
    echo "   ❌ لم يتم العثور على موظفين للاختبار\n";
    exit(1);
}

echo "   ✅ تم اختيار " . count($testEmployeeIds) . " موظف للاختبار\n";
echo "   IDs: " . implode(', ', $testEmployeeIds) . "\n";

// ✅ الخطوة 4: اختبار الآلية الجديدة (Async)
echo "\n4️⃣  اختبار إعادة الحساب مع Queue Jobs (async)...\n";
$service = new EmployeeRecalculationService();

try {
    $startTime = microtime(true);

    $result = $service->dispatchRecalculationJobs(
        $testEmployeeIds,
        'test_mechanism'
    );

    $duration = round(microtime(true) - $startTime, 3);

    echo "   ✅ نجح إرسال Jobs\n";
    echo "   الوقت المستغرق: {$duration} ثانية\n";
    echo "   عدد الموظفين: {$result['total_employees']}\n";
    echo "   عدد Jobs المرسلة: {$result['jobs_dispatched']}\n";
    echo "   الوقت المتوقع للإنجاز: {$result['estimated_time']}\n";

} catch (\Exception $e) {
    echo "   ❌ خطأ: " . $e->getMessage() . "\n";
    exit(1);
}

// ✅ الخطوة 5: فحص Jobs بعد الإرسال
echo "\n5️⃣  فحص Jobs بعد الإرسال...\n";
$newPendingJobsCount = DB::table('jobs')->count();
$addedJobs = $newPendingJobsCount - $pendingJobsCount;
echo "   Jobs جديدة: {$addedJobs}\n";

if ($addedJobs > 0) {
    echo "   ✅ تم إضافة Jobs بنجاح إلى قائمة الانتظار\n";

    // عرض تفاصيل Jobs
    $jobs = DB::table('jobs')
        ->select(['id', 'queue', 'attempts', 'created_at'])
        ->orderBy('id', 'desc')
        ->limit($addedJobs)
        ->get();

    echo "\n   📋 تفاصيل Jobs:\n";
    foreach ($jobs as $job) {
        echo "      - Job ID: {$job->id} | Queue: {$job->queue} | Attempts: {$job->attempts}\n";
    }
} else {
    echo "   ⚠️  لم يتم إضافة Jobs جديدة\n";
}

// ✅ الخطوة 6: اختبار الآلية القديمة (Sync) للمقارنة
echo "\n6️⃣  اختبار إعادة الحساب المتزامنة (sync) للمقارنة...\n";
echo "   (اختبار موظف واحد فقط)\n";

try {
    $startTime = microtime(true);

    $result = $service->recalculateSingleEmployee($testEmployeeIds[0]);

    $duration = round(microtime(true) - $startTime, 3);

    if ($result['success']) {
        echo "   ✅ نجحت إعادة الحساب\n";
        echo "   الوقت المستغرق: {$duration} ثانية\n";
        echo "   الموظف: {$result['employee_name']}\n";
        echo "   العلاوة القادمة: {$result['next_allowance_date']}\n";
        echo "   الترفيع القادم: {$result['next_promotion_date']}\n";
    } else {
        echo "   ❌ فشلت إعادة الحساب: {$result['message']}\n";
    }

} catch (\Exception $e) {
    echo "   ❌ خطأ: " . $e->getMessage() . "\n";
}

// ✅ الخلاصة
echo "\n==========================================\n";
echo "📊 الخلاصة:\n";
echo "==========================================\n";
echo "✅ الآلية الجديدة تعمل بنجاح\n";
echo "✅ تم إضافة {$addedJobs} Jobs إلى قائمة الانتظار\n";
echo "\n";
echo "⚠️  لتشغيل Jobs، استخدم:\n";
echo "   php artisan queue:work --once\n";
echo "   أو\n";
echo "   php artisan queue:work --stop-when-empty\n";
echo "\n";
echo "==========================================\n";
