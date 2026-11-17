<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\HR\RecalculationLock;
use App\Jobs\RecalculateEmployeesBatchJob;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EmployeeRecalculationService
{
    protected AllowanceCalculationService $allowanceService;
    protected PromotionCalculationService $promotionService;
    protected AppreciationService $appreciationService;
    protected PenaltyService $penaltyService;

    /**
     * ✅ حجم الدفعة الواحدة (عدد الموظفين في كل Job)
     * تم نقله إلى config/hr.php
     * @deprecated استخدم config('hr.recalculation.batch_size') بدلاً منه
     */
    const BATCH_SIZE = 100; // للتوافق مع الكود القديم فقط

    public function __construct()
    {
        $this->allowanceService = new AllowanceCalculationService();
        $this->promotionService = new PromotionCalculationService();
        $this->appreciationService = new AppreciationService();
        $this->penaltyService = new PenaltyService();
    }

    /**
     * إعادة حساب موظف واحد
     */
    public function recalculateSingleEmployee(int $employeeId): array
    {
        try {
            $employee = Employee::findOrFail($employeeId);

            DB::beginTransaction();

            // 1. حساب تاريخ استحقاق العلاوة
            $nextAllowanceDate = $this->allowanceService->calculateNextAllowanceDate($employee);

            // 2. حساب تاريخ استحقاق الترفيع
            $nextPromotionDate = $this->promotionService->calculateNextPromotionDate($employee);

            // 3. حساب مجموع أشهر كتب الشكر
            $totalAppreciationMonths = $this->appreciationService->getTotalAdvancementMonths($employee);

            // 4. حساب مجموع أشهر العقوبات
            $totalPenaltyMonths = $this->penaltyService->getTotalDelayMonths($employee);

            // 5. تحديث بيانات الموظف
            $employee->update([
                'next_allowance_date'     => $nextAllowanceDate,
                'next_promotion_date'     => $nextPromotionDate,
                'total_appreciation_months' => $totalAppreciationMonths,
                'total_penalty_months'      => $totalPenaltyMonths,
                'last_recalculation_date'   => now(),
            ]);

            DB::commit();

            return [
                'success'                => true,
                'employee_id'            => $employee->id,
                'employee_name'          => $employee->full_name,
                'next_allowance_date'    => $nextAllowanceDate?->format('Y-m-d'),
                'next_promotion_date'    => $nextPromotionDate?->format('Y-m-d'),
                'total_appreciation_months' => $totalAppreciationMonths,
                'total_penalty_months'      => $totalPenaltyMonths,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("خطأ في إعادة حساب الموظف {$employeeId}: " . $e->getMessage());

            return [
                'success'     => false,
                'employee_id' => $employeeId,
                'message'     => $e->getMessage(),
            ];
        }
    }

    /**
     * ✅ إعادة حساب جميع الموظفين في الخلفية (محدّث)
     *
     * @param string $reason سبب إعادة الحساب
     * @param bool|null $async معالجة خلفية؟ (null = استخدام القيمة من config)
     * @return array
     */
    public function recalculateAllEmployees(string $reason = 'manual', ?bool $async = null): array
    {
        // ✅ استخدام القيمة من config إذا لم تُحدد
        $async = $async ?? config('hr.recalculation.use_queue', true);

        $totalCount = Employee::count();

        if ($async) {
            // ✅ معالجة خلفية - إرسال Jobs
            return $this->dispatchRecalculationJobs(null, $reason);
        }

        // ⚠️ معالجة متزامنة (للحالات الخاصة فقط)
        return $this->recalculateAllEmployeesSync();
    }

    /**
     * ✅ إرسال Jobs لإعادة حساب الموظفين (محدّث مع Lock)
     *
     * @param array|null $employeeIds معرفات محددة (أو null للكل)
     * @param string $reason
     * @param bool $queueIfBusy إضافة للـ Queue حتى لو كان هناك عملية جارية (default: false)
     * @return array
     */
    public function dispatchRecalculationJobs(?array $employeeIds = null, string $reason = 'manual', bool $queueIfBusy = false): array
    {
        // ✅ التحقق من وجود عملية قيد التنفيذ
        $hasActiveRecalculation = RecalculationLock::hasActiveRecalculation();

        if ($hasActiveRecalculation && !$queueIfBusy) {
            $activeLock = RecalculationLock::getActiveRecalculation();

            return [
                'success' => false,
                'message' => 'يوجد عملية إعادة حساب قيد التنفيذ حالياً',
                'active_lock' => [
                    'description' => $activeLock->description,
                    'progress' => $activeLock->progress_percentage . '%',
                    'started_at' => $activeLock->started_at->format('Y-m-d H:i:s'),
                    'estimated_time_remaining' => $activeLock->estimated_time_remaining,
                ],
            ];
        }

        // ✅ الحصول على حجم الدفعة من config
        $batchSize = config('hr.recalculation.batch_size', 100);

        $query = Employee::query();

        // ✅ null = كل الموظفين، [] = ولا موظف (قبل كانت [] تعيد حساب الكل)
        if ($employeeIds !== null) {
            $query->whereIn('id', $employeeIds);
        }

        $totalCount = $query->count();
        $jobsToDispatch = (int)ceil($totalCount / $batchSize);

        // ✅ بدون موظفين: لا ننشئ lock (total_jobs = 0 يخلي الـ lock عالق على processing)
        if ($totalCount === 0) {
            return [
                'success' => true,
                'total_employees' => 0,
                'jobs_dispatched' => 0,
                'queued' => false,
                'message' => 'لا يوجد موظفين لإعادة حسابهم',
            ];
        }

        $useQueue = (bool) config('hr.use_queue', false);

        if (!$useQueue && !app()->runningInConsole()) {
            // التنفيذ المباشر يصير داخل طلب HTTP
            @set_time_limit(600);
        }

        // ✅ إنشاء Lock قبل dispatch الـ Jobs (إذا لم يكن هناك عملية جارية)
        $lockKey = uniqid($reason . '_', true);
        $lock = RecalculationLock::create([
            'lock_key' => $lockKey,
            'lock_type' => 'recalculation',
            'status' => $hasActiveRecalculation ? 'queued' : 'processing',
            'total_jobs' => $jobsToDispatch,
            'total_employees' => $totalCount,
            'description' => $this->getDescriptionForReason($reason),
            'started_at' => $hasActiveRecalculation ? null : now(),
        ]);

        $jobsDispatched = 0;

        // تقسيم إلى دفعات وإرسال Jobs
        $query->select('id')
            ->chunk($batchSize, function ($employees) use (&$jobsDispatched, $reason, $lockKey, $useQueue) {
                $ids = $employees->pluck('id')->toArray();

                if ($useQueue) {
                    // ✅ تمرير lockKey للـ Job
                    RecalculateEmployeesBatchJob::dispatch($ids, $reason, $lockKey);
                } else {
                    try {
                        // ✅ تنفيذ مباشر: نفس الـ Job ونفس تحديث الـ lock، بس بدون Queue
                        RecalculateEmployeesBatchJob::dispatchSync($ids, $reason, $lockKey);
                    } catch (\Throwable $e) {
                        // failed() بالـ Job حدّث تقدم الـ lock، نكمل باقي الدفعات
                        Log::error('فشلت دفعة إعادة حساب (تنفيذ مباشر): ' . $e->getMessage(), ['lock_key' => $lockKey]);
                    }
                }
                $jobsDispatched++;
            });

        Log::info("تم إرسال Jobs لإعادة حساب الموظفين", [
            'lock_key' => $lockKey,
            'total_employees' => $totalCount,
            'jobs_dispatched' => $jobsDispatched,
            'batch_size' => $batchSize,
            'reason' => $reason,
            'queued_due_to_active_recalculation' => $hasActiveRecalculation,
        ]);

        if (!$useQueue) {
            $lock->refresh();
            $failedJobs = (int) $lock->failed_jobs;

            return [
                'success' => true,
                'lock_id' => $lock->id,
                'lock_key' => $lockKey,
                'total_employees' => $totalCount,
                'jobs_dispatched' => $jobsDispatched,
                'queued' => false,
                'message' => $failedJobs > 0
                    ? "تمت إعادة حساب {$totalCount} موظف مع فشل {$failedJobs} دفعة (راجع السجلات)"
                    : "تمت إعادة حساب {$totalCount} موظف",
            ];
        }

        $message = $hasActiveRecalculation
            ? "تم إضافة {$jobsDispatched} وظيفة لقائمة الانتظار. سيتم المعالجة بعد انتهاء العملية الحالية."
            : "تم إرسال {$jobsDispatched} وظيفة للمعالجة في الخلفية";

        return [
            'success' => true,
            'lock_id' => $lock->id,
            'lock_key' => $lockKey,
            'total_employees' => $totalCount,
            'jobs_dispatched' => $jobsDispatched,
            'queued' => $hasActiveRecalculation,
            'message' => $message,
            'estimated_time' => $this->estimateProcessingTime($totalCount),
        ];
    }

    /**
     * ✅ الحصول على وصف العملية بناءً على السبب
     */
    protected function getDescriptionForReason(string $reason): string
    {
        if (str_starts_with($reason, 'appreciation_letter:')) {
            $letterId = str_replace('appreciation_letter:', '', $reason);
            return "إعادة حساب بعد إضافة كتاب شكر جماعي (رقم: {$letterId})";
        }

        if (str_starts_with($reason, 'facility:')) {
            $facilityId = str_replace('facility:', '', $reason);
            return "إعادة حساب موظفي الدائرة (رقم: {$facilityId})";
        }

        if ($reason === 'manual') {
            return 'إعادة حساب يدوية لجميع الموظفين';
        }

        if ($reason === 'specific_employees') {
            return 'إعادة حساب موظفين محددين';
        }

        return "إعادة حساب: {$reason}";
    }

    /**
     * ✅ تقدير وقت المعالجة (جديد)
     */
    protected function estimateProcessingTime(int $employeeCount): string
    {
        // نفترض معالجة 50 موظف/دقيقة
        $minutes = ceil($employeeCount / 50);

        if ($minutes < 60) {
            return "{$minutes} دقيقة تقريباً";
        }

        $hours = floor($minutes / 60);
        $remainingMinutes = $minutes % 60;

        return "{$hours} ساعة و {$remainingMinutes} دقيقة تقريباً";
    }

    /**
     * ⚠️ إعادة حساب جميع الموظفين بشكل متزامن (للحالات الخاصة فقط)
     */
    protected function recalculateAllEmployeesSync(): array
    {
        $totalCount   = Employee::count();
        $successCount = 0;
        $errorCount   = 0;
        $errors       = [];

        Employee::chunk(500, function ($employees) use (&$successCount, &$errorCount, &$errors) {
            foreach ($employees as $employee) {
                $result = $this->recalculateSingleEmployee($employee->id);

                if ($result['success']) {
                    $successCount++;
                } else {
                    $errorCount++;
                    $errors[] = $result;
                }
            }
        });

        return [
            'total'         => $totalCount,
            'success'       => $successCount,
            'errors'        => $errorCount,
            'error_details' => $errors,
        ];
    }

    /**
     * ✅ إعادة حساب موظفين حسب الدائرة/المنشأة (محدّث مع دعم الخلفية)
     */
    public function recalculateEmployeesByFacility(int $facilityId, ?bool $async = null): array
    {
        // ✅ استخدام القيمة من config إذا لم تُحدد
        $async = $async ?? config('hr.recalculation.use_queue', true);

        $employeeIds = Employee::where('facility_id', $facilityId)
            ->pluck('id')
            ->toArray();

        if ($async) {
            return $this->dispatchRecalculationJobs($employeeIds, "facility:{$facilityId}");
        }

        // معالجة متزامنة
        $results = [
            'total'   => count($employeeIds),
            'success' => 0,
            'errors'  => 0,
        ];

        foreach ($employeeIds as $employeeId) {
            $result = $this->recalculateSingleEmployee($employeeId);

            if ($result['success']) {
                $results['success']++;
            } else {
                $results['errors']++;
            }
        }

        return $results;
    }

    /**
     * ✅ إعادة حساب بعد إضافة كتاب شكر جماعي (محدّث)
     */
    public function recalculateAfterCollectiveLetter(int $letterId, ?bool $async = null): array
    {
        // ✅ استخدام القيمة من config إذا لم تُحدد
        $async = $async ?? config('hr.recalculation.use_queue', true);

        if ($async) {
            // ✅ إرسال Jobs للخلفية - مع السماح بالإضافة للـ Queue حتى لو كانت هناك عملية جارية
            return $this->dispatchRecalculationJobs(
                employeeIds: null,
                reason: "appreciation_letter:{$letterId}",
                queueIfBusy: true  // ✅ السماح بالإضافة للـ Queue دائماً
            );
        }

        // معالجة متزامنة (للحالات الخاصة)
        return $this->recalculateAllEmployeesSync();
    }

    /**
     * ✅ إعادة حساب موظفين محددين (جديد)
     */
    public function recalculateSpecificEmployees(array $employeeIds, ?bool $async = null): array
    {
        // ✅ استخدام القيمة من config إذا لم تُحدد
        $async = $async ?? config('hr.recalculation.use_queue', true);

        if ($async) {
            return $this->dispatchRecalculationJobs($employeeIds, 'specific_employees');
        }

        $results = [
            'total'   => count($employeeIds),
            'success' => 0,
            'errors'  => 0,
        ];

        foreach ($employeeIds as $employeeId) {
            $result = $this->recalculateSingleEmployee($employeeId);

            if ($result['success']) {
                $results['success']++;
            } else {
                $results['errors']++;
            }
        }

        return $results;
    }

    /**
     * إعادة حساب الموظفين المستحقين للعلاوة
     */
    public function recalculateEligibleForAllowance(): array
    {
        $employees = Employee::whereNotNull('next_allowance_date')
            ->whereDate('next_allowance_date', '<=', now())
            ->where('career_stage_id', '<', 11)
            ->get();

        $results = [
            'total'     => $employees->count(),
            'processed' => 0,
        ];

        foreach ($employees as $employee) {
            if (! $this->allowanceService->isEligibleForAllowance($employee)) {
                continue;
            }

            $this->allowanceService->executeAllowance($employee);
            $results['processed']++;
        }

        return $results;
    }

    /**
     * إعادة حساب الموظفين المستحقين للترفيع
     */
    public function recalculateEligibleForPromotion(): array
    {
        $employees = Employee::whereNotNull('next_promotion_date')
            ->whereDate('next_promotion_date', '<=', now())
            ->where('job_grade_id', '>', 1)
            ->get();

        $results = [
            'total'     => $employees->count(),
            'processed' => 0,
        ];

        foreach ($employees as $employee) {
            if (! $this->promotionService->isEligibleForPromotion($employee)) {
                continue;
            }

            $this->promotionService->executePromotion($employee);
            $results['processed']++;
        }

        return $results;
    }

    /**
     * معالجة العلاوات والترفيعات الدورية
     */
    public function processAutomaticPromotionsAndAllowances(): array
    {
        $allowanceResults = $this->recalculateEligibleForAllowance();
        $promotionResults = $this->recalculateEligibleForPromotion();

        return [
            'allowances' => $allowanceResults,
            'promotions' => $promotionResults,
            'timestamp'  => now()->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * الحصول على تقرير الموظفين المستحقين
     */
    public function getEligibilityReport(): array
    {
        $allowanceCandidates = Employee::whereNotNull('next_allowance_date')
            ->whereDate('next_allowance_date', '<=', now())
            ->where('career_stage_id', '<', 11)
            ->get();

        $eligibleForAllowance = $allowanceCandidates->filter(function (Employee $employee) {
            return $this->allowanceService->isEligibleForAllowance($employee);
        })->count();

        $promotionCandidates = Employee::whereNotNull('next_promotion_date')
            ->whereDate('next_promotion_date', '<=', now())
            ->where('job_grade_id', '>', 1)
            ->get();

        $eligibleForPromotion = $promotionCandidates->filter(function (Employee $employee) {
            return $this->promotionService->isEligibleForPromotion($employee);
        })->count();

        $allowanceNextMonth = Employee::whereNotNull('next_allowance_date')
            ->whereDate('next_allowance_date', '<=', now()->addMonth())
            ->whereDate('next_allowance_date', '>', now())
            ->where('career_stage_id', '<', 11)
            ->count();

        $promotionNextMonth = Employee::whereNotNull('next_promotion_date')
            ->whereDate('next_promotion_date', '<=', now()->addMonth())
            ->whereDate('next_promotion_date', '>', now())
            ->where('job_grade_id', '>', 1)
            ->count();

        return [
            'eligible_for_allowance'   => $eligibleForAllowance,
            'eligible_for_promotion'   => $eligibleForPromotion,
            'allowance_next_month'     => $allowanceNextMonth,
            'promotion_next_month'     => $promotionNextMonth,
        ];
    }
}
