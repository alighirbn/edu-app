<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;

/**
 * ✅ Controller لمراقبة Jobs وإعادة الحساب
 * 
 * يوفر:
 * - عرض حالة Jobs
 * - إحصائيات الأداء
 * - إدارة Jobs الفاشلة
 * - إعادة حساب يدوية
 */
class RecalculationMonitorController extends Controller
{
    /**
     * صفحة المراقبة الرئيسية
     */
    public function index()
    {
        $stats = $this->getJobsStatistics();
        $recentJobs = $this->getRecentJobs();
        $failedJobs = $this->getRecentFailedJobs();
        $employeeStats = $this->getEmployeeStatistics();

        return view('hr.monitor.recalculation', compact(
            'stats',
            'recentJobs',
            'failedJobs',
            'employeeStats'
        ));
    }

    /**
     * ✅ إحصائيات Jobs
     */
    protected function getJobsStatistics(): array
    {
        $pendingJobs = DB::table('jobs')->count();
        $processingJobs = DB::table('jobs')
            ->whereNotNull('reserved_at')
            ->count();
        $failedJobs = DB::table('failed_jobs')->count();

        // Jobs المضافة في آخر ساعة
        $recentJobs = DB::table('jobs')
            ->where('created_at', '>=', now()->subHour())
            ->count();

        // Jobs المكتملة (تقريبي - حسب last_recalculation_date)
        $completedRecently = Employee::where('last_recalculation_date', '>=', now()->subHour())
            ->count();

        return [
            'pending' => $pendingJobs,
            'processing' => $processingJobs,
            'failed' => $failedJobs,
            'recent' => $recentJobs,
            'completed_recently' => $completedRecently,
            'total_employees' => Employee::count(),
        ];
    }

    /**
     * ✅ آخر Jobs المضافة
     */
    protected function getRecentJobs(): array
    {
        $jobs = DB::table('jobs')
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        return $jobs->map(function ($job) {
            $payload = json_decode($job->payload, true);

            return [
                'id' => $job->id,
                'queue' => $job->queue,
                'attempts' => $job->attempts,
                'created_at' => \Carbon\Carbon::createFromTimestamp($job->created_at)->diffForHumans(),
                'job_name' => $payload['displayName'] ?? 'Unknown',
            ];
        })->toArray();
    }

    /**
     * ✅ آخر Jobs الفاشلة
     */
    protected function getRecentFailedJobs(): array
    {
        $failedJobs = DB::table('failed_jobs')
            ->orderBy('failed_at', 'desc')
            ->limit(10)
            ->get();

        return $failedJobs->map(function ($job) {
            return [
                'id' => $job->id,
                'queue' => $job->queue,
                'exception' => substr($job->exception, 0, 200),
                'failed_at' => \Carbon\Carbon::parse($job->failed_at)->diffForHumans(),
            ];
        })->toArray();
    }

    /**
     * ✅ إحصائيات الموظفين
     */
    protected function getEmployeeStatistics(): array
    {
        $total = Employee::count();
        $withAllowanceDate = Employee::whereNotNull('next_allowance_date')->count();
        $withPromotionDate = Employee::whereNotNull('next_promotion_date')->count();
        $recentlyRecalculated = Employee::where('last_recalculation_date', '>=', now()->subDay())
            ->count();

        return [
            'total' => $total,
            'with_allowance_date' => $withAllowanceDate,
            'with_promotion_date' => $withPromotionDate,
            'recently_recalculated' => $recentlyRecalculated,
            'percentage_calculated' => $total > 0 ? round(($recentlyRecalculated / $total) * 100, 2) : 0,
        ];
    }

    /**
     * ✅ API: تحديث مباشر للإحصائيات
     */
    public function liveStats()
    {
        $stats = $this->getJobsStatistics();

        return response()->json([
            'success' => true,
            'stats' => $stats,
            'timestamp' => now()->toDateTimeString(),
        ]);
    }

    /**
     * ✅ إعادة محاولة جميع Jobs الفاشلة
     */
    public function retryAllFailed()
    {
        try {
            Artisan::call('queue:retry', ['id' => 'all']);

            $retriedCount = DB::table('failed_jobs')->count();
            DB::table('failed_jobs')->delete();

            return redirect()->back()->with(
                'success',
                "تم إعادة محاولة {$retriedCount} وظيفة فاشلة"
            );
        } catch (\Exception $e) {
            return redirect()->back()->with(
                'error',
                'حدث خطأ: ' . $e->getMessage()
            );
        }
    }

    /**
     * ✅ إعادة محاولة Job فاشل محدد
     */
    public function retryFailed($id)
    {
        try {
            Artisan::call('queue:retry', ['id' => $id]);

            DB::table('failed_jobs')->where('id', $id)->delete();

            return redirect()->back()->with(
                'success',
                "تم إعادة محاولة الوظيفة #{$id}"
            );
        } catch (\Exception $e) {
            return redirect()->back()->with(
                'error',
                'حدث خطأ: ' . $e->getMessage()
            );
        }
    }

    /**
     * ✅ حذف جميع Jobs الفاشلة
     */
    public function deleteAllFailed()
    {
        $deletedCount = DB::table('failed_jobs')->count();
        DB::table('failed_jobs')->delete();

        return redirect()->back()->with(
            'warning',
            "تم حذف {$deletedCount} وظيفة فاشلة"
        );
    }

    /**
     * ✅ حذف Job فاشل محدد
     */
    public function deleteFailed($id)
    {
        DB::table('failed_jobs')->where('id', $id)->delete();

        return redirect()->back()->with(
            'warning',
            "تم حذف الوظيفة #{$id}"
        );
    }

    /**
     * ✅ إلغاء جميع Jobs المعلقة
     */
    public function cancelPending()
    {
        $canceledCount = DB::table('jobs')->count();
        DB::table('jobs')->delete();

        return redirect()->back()->with(
            'warning',
            "تم إلغاء {$canceledCount} وظيفة معلقة"
        );
    }

    /**
     * ✅ عرض تفاصيل Job معين
     */
    public function showJob($id, $type = 'pending')
    {
        if ($type === 'failed') {
            $job = DB::table('failed_jobs')->where('id', $id)->first();
        } else {
            $job = DB::table('jobs')->where('id', $id)->first();
        }

        if (!$job) {
            return redirect()->back()->with('error', 'Job not found');
        }

        $payload = json_decode($job->payload ?? '{}', true);

        return view('hr.monitor.job_details', compact('job', 'payload', 'type'));
    }

    /**
     * ✅ تنظيف Jobs القديمة
     */
    public function cleanup(Request $request)
    {
        $days = $request->input('days', 7);

        // حذف Jobs الفاشلة القديمة
        $deletedFailed = DB::table('failed_jobs')
            ->where('failed_at', '<', now()->subDays($days))
            ->delete();

        return redirect()->back()->with(
            'success',
            "تم حذف {$deletedFailed} وظيفة فاشلة أقدم من {$days} أيام"
        );
    }

    /**
     * ✅ تصدير إحصائيات Jobs
     */
    public function exportStats()
    {
        $stats = [
            'timestamp' => now()->toDateTimeString(),
            'jobs' => $this->getJobsStatistics(),
            'employees' => $this->getEmployeeStatistics(),
            'recent_jobs' => $this->getRecentJobs(),
            'failed_jobs' => $this->getRecentFailedJobs(),
        ];

        return response()->json($stats);
    }

    /**
     * ✅ صفحة إعادة حساب يدوية
     */
    public function manualRecalculation()
    {
        $facilities = \App\Models\Basic\Facility\Facility::all();
        $stats = $this->getEmployeeStatistics();

        return view('hr.monitor.manual_recalculation', compact('facilities', 'stats'));
    }

    /**
     * ✅ تنفيذ إعادة حساب يدوية
     */
    public function executeManualRecalculation(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:all,facility,employees',
            'facility_id' => 'required_if:type,facility',
            'employee_ids' => 'required_if:type,employees|array',
        ]);

        $recalculationService = new \App\Services\EmployeeCalculation\EmployeeRecalculationService();

        switch ($validated['type']) {
            case 'all':
                $result = $recalculationService->recalculateAllEmployees(
                    reason: 'manual_all',
                    async: true
                );
                $message = "تم إرسال Jobs لإعادة حساب جميع الموظفين. {$result['message']}";
                break;

            case 'facility':
                $result = $recalculationService->recalculateEmployeesByFacility(
                    $validated['facility_id'],
                    async: true
                );
                $message = "تم إرسال Jobs لإعادة حساب موظفي الدائرة. {$result['message']}";
                break;

            case 'employees':
                $result = $recalculationService->recalculateSpecificEmployees(
                    $validated['employee_ids'],
                    async: true
                );
                $message = "تم إرسال Jobs لإعادة حساب " . count($validated['employee_ids']) . " موظف";
                break;

            default:
                $message = "نوع غير معروف";
        }

        return redirect()->back()->with('success', $message);
    }
}
