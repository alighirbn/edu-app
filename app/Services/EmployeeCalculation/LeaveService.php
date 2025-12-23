<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\HR\EmployeeLeave;
use App\Models\HR\LeaveType;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LeaveService
{
    /**
     * ✅ حساب عدد الأشهر المستثناة من الإجازات في فترة معينة
     *
     * الآن يستخدم تاريخ الانفكاك (release_date) كبداية التأثير
     * وليس start_date
     *
     * @param Employee $employee
     * @param Carbon $fromDate تاريخ البداية
     * @param Carbon $toDate تاريخ النهاية (افتراضياً الآن)
     * @param string $affectsType 'allowance', 'promotion', 'both'
     * @param int|null $filterByJobGradeId فلترة بالدرجة (null = بدون فلترة)
     * @param int|null $filterByCareerStageId فلترة بالمرحلة (null = بدون فلترة)
     * @return float عدد الأشهر المستثناة
     */
    public function calculateExcludedMonths(
        Employee $employee,
        Carbon $fromDate,
        ?Carbon $toDate = null,
        string $affectsType = 'both',
        ?int $filterByJobGradeId = null,
        ?int $filterByCareerStageId = null
    ): float {
        $toDate = $toDate ?? now();

        // الحصول على الإجازات المؤثرة في هذه الفترة
        $leaves = EmployeeLeave::getAffectingLeavesBetween(
            $employee->id,
            $fromDate,
            $toDate,
            $affectsType,
            $filterByJobGradeId,
            $filterByCareerStageId
        );

        $totalExcludedMonths = 0;

        foreach ($leaves as $leave) {
            // ✅ استخدام تاريخ الانفكاك كبداية التأثير
            $effectiveStart = $leave->getEffectiveStartDate();

            // إذا لم يصدر انفكاك بعد، لا يوجد تأثير
            if (!$effectiveStart) {
                continue;
            }

            $effectiveEnd = $leave->getEffectiveEndDate();

            // حساب الفترة المتداخلة بين الإجازة والفترة المطلوبة
            $overlapStart = max($effectiveStart, $fromDate);
            $overlapEnd = min($effectiveEnd, $toDate);

            if ($overlapStart <= $overlapEnd) {
                $excludedMonths = $overlapStart->diffInMonths($overlapEnd, true);
                $totalExcludedMonths += $excludedMonths;
            }
        }

        return round($totalExcludedMonths, 2);
    }

    /**
     * ✅ حساب التاريخ الفعلي مع احتساب الإجازات المؤثرة
     *
     * مثال: إذا كان تاريخ الاستحقاق 1-1-2024 وأخذ إجازة 6 أشهر
     * يصبح التاريخ الفعلي 1-7-2024
     *
     * @param Carbon $originalDate التاريخ الأصلي
     * @param Employee $employee
     * @param string $affectsType
     * @param Carbon|null $startDate تاريخ البداية للحساب (إذا لم يحدد، يستخدم فترة طويلة)
     * @param int|null $filterByJobGradeId فلترة بالدرجة (null = بدون فلترة)
     * @param int|null $filterByCareerStageId فلترة بالمرحلة (null = بدون فلترة)
     * @return Carbon التاريخ المعدل
     */
    public function adjustDateForLeaves(
        Carbon $originalDate,
        Employee $employee,
        string $affectsType = 'both',
        ?Carbon $startDate = null,
        ?int $filterByJobGradeId = null,
        ?int $filterByCareerStageId = null
    ): Carbon {
        // ✅ إذا لم يتم تحديد تاريخ البداية، نستخدم فترة طويلة للبحث
        // استخدام 20 سنة للتأكد من التقاط جميع الإجازات
        $searchStartDate = $startDate ?? $originalDate->copy()->subYears(20);

        // ✅ حساب الأشهر المستثناة من تاريخ البداية حتى تاريخ بعيد
        // استخدام تاريخ بعيد (100 سنة) للتقاط الإجازات الجارية والمستقبلية بناءً على end_date
        $excludedMonths = $this->calculateExcludedMonths(
            $employee,
            $searchStartDate,           // ✅ من تاريخ البداية الفعلي
            now()->copy()->addYears(100), // ✅ حتى تاريخ بعيد (للتقاط end_date للإجازات النشطة)
            $affectsType,
            $filterByJobGradeId,
            $filterByCareerStageId
        );

        // إضافة الأشهر المستثناة للتاريخ الأصلي
        return $originalDate->copy()->addMonths((int)ceil($excludedMonths));
    }

    /**
     * الحصول على الإجازات الجارية للموظف
     */
    public function getActiveLeaves(Employee $employee)
    {
        return EmployeeLeave::with('leaveType')
            ->where('employee_id', $employee->id)
            ->active()
            ->orderBy('start_date', 'desc')
            ->get();
    }

    /**
     * الحصول على جميع إجازات الموظف
     */
    public function getEmployeeLeaves(Employee $employee, bool $activeOnly = false)
    {
        $query = EmployeeLeave::with('leaveType')
            ->where('employee_id', $employee->id);

        if ($activeOnly) {
            $query->active();
        }

        return $query->orderBy('start_date', 'desc')->get();
    }

    /**
     * ✅ إضافة إجازة جديدة (بدون انفكاك)
     */
    public function addLeave(
        Employee $employee,
        int $leaveTypeId,
        Carbon $startDate,
        ?Carbon $endDate = null,
        ?string $orderNumber = null,
        ?Carbon $orderDate = null,
        ?string $notes = null
    ): EmployeeLeave {
        DB::beginTransaction();

        try {
            $leave = EmployeeLeave::create([
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveTypeId,
                'start_date' => $startDate,
                'end_date' => $endDate,

                // ✅ حفظ الدرجة والمرحلة وقت الإجازة
                'job_grade_id_at_leave' => $employee->job_grade_id,
                'career_stage_id_at_leave' => $employee->career_stage_id,

                'status' => 'active',
                'leave_order_number' => $orderNumber,
                'leave_order_date' => $orderDate,
                'notes' => $notes,
            ]);

            // ملاحظة: لا نعيد حساب التواريخ هنا لأن الانفكاك لم يصدر بعد
            // سيتم إعادة الحساب عند إصدار أمر الانفكاك

            DB::commit();

            return $leave;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في إضافة إجازة: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * ✅ تسجيل الانفكاك (هنا يبدأ التأثير الفعلي)
     */
    public function recordRelease(
        int $leaveId,
        Carbon $releaseDate,
        string $orderNumber,
        Carbon $orderDate
    ): bool {
        DB::beginTransaction();

        try {
            $leave = EmployeeLeave::findOrFail($leaveId);
            $leave->recordRelease($releaseDate, $orderNumber, $orderDate);

            // ✅ الآن نعيد حساب تواريخ الاستحقاق لأن الانفكاك صدر
            $recalculationService = new EmployeeRecalculationService();
            $recalculationService->recalculateSingleEmployee($leave->employee_id);

            DB::commit();

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في تسجيل الانفكاك: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * تسجيل المباشرة من الإجازة
     */
    public function recordReturn(
        int $leaveId,
        Carbon $returnDate,
        string $orderNumber,
        Carbon $orderDate
    ): bool {
        DB::beginTransaction();

        try {
            $leave = EmployeeLeave::findOrFail($leaveId);
            $leave->recordReturn($returnDate, $orderNumber, $orderDate);

            // إعادة حساب تواريخ الاستحقاق (لتحديث نهاية التأثير)
            $recalculationService = new EmployeeRecalculationService();
            $recalculationService->recalculateSingleEmployee($leave->employee_id);

            DB::commit();

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في تسجيل المباشرة: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * إلغاء إجازة
     */
    public function cancelLeave(int $leaveId, ?string $notes = null): bool
    {
        DB::beginTransaction();

        try {
            $leave = EmployeeLeave::findOrFail($leaveId);
            $employeeId = $leave->employee_id;
            $leave->cancel($notes);

            // إعادة حساب تواريخ الاستحقاق
            $recalculationService = new EmployeeRecalculationService();
            $recalculationService->recalculateSingleEmployee($employeeId);

            DB::commit();

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في إلغاء الإجازة: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * ✅ حساب إحصائيات الإجازات للموظف
     */
    public function getLeaveStatistics(Employee $employee): array
    {
        $allLeaves = $this->getEmployeeLeaves($employee);
        $activeLeaves = $this->getActiveLeaves($employee);

        $totalExcludedMonths = 0;
        foreach ($allLeaves as $leave) {
            if ($leave->isCompleted() || ($leave->isActive() && $leave->hasReleaseOrder())) {
                $totalExcludedMonths += $leave->getExcludedMonths();
            }
        }

        // إحصائيات حالات الانفكاك
        $pendingRelease = $allLeaves->where('status', 'active')
            ->filter(fn($l) => !$l->hasReleaseOrder())
            ->count();

        $releasedNotReturned = $allLeaves->where('status', 'active')
            ->filter(fn($l) => $l->hasReleaseOrder() && !$l->return_date)
            ->count();

        return [
            'total_leaves' => $allLeaves->count(),
            'active_leaves' => $activeLeaves->count(),
            'completed_leaves' => $allLeaves->where('status', 'completed')->count(),
            'cancelled_leaves' => $allLeaves->where('status', 'cancelled')->count(),
            'pending_release' => $pendingRelease,
            'released_not_returned' => $releasedNotReturned,
            'total_excluded_months' => round($totalExcludedMonths, 2),
        ];
    }

    /**
     * ✅ الحصول على تفاصيل تأثير الإجازات على فترة معينة
     *
     * @param Employee $employee
     * @param Carbon $fromDate
     * @param Carbon|null $toDate
     * @param string $affectsType
     * @param int|null $filterByJobGradeId فلترة بالدرجة (null = بدون فلترة)
     * @param int|null $filterByCareerStageId فلترة بالمرحلة (null = بدون فلترة)
     * @return array
     */
    public function getLeaveImpactDetails(
        Employee $employee,
        Carbon $fromDate,
        ?Carbon $toDate = null,
        string $affectsType = 'both',
        ?int $filterByJobGradeId = null,
        ?int $filterByCareerStageId = null
    ): array {
        $toDate = $toDate ?? now();

        $leaves = EmployeeLeave::getAffectingLeavesBetween(
            $employee->id,
            $fromDate,
            $toDate,
            $affectsType,
            $filterByJobGradeId,
            $filterByCareerStageId
        );

        $details = [];
        $totalExcluded = 0;

        foreach ($leaves as $leave) {
            $effectiveStart = $leave->getEffectiveStartDate();

            // تجاهل الإجازات التي لم يصدر لها انفكاك
            if (!$effectiveStart) {
                continue;
            }

            $effectiveEnd = $leave->getEffectiveEndDate();

            $overlapStart = max($effectiveStart, $fromDate);
            $overlapEnd = min($effectiveEnd, $toDate);

            if ($overlapStart <= $overlapEnd) {
                $excludedMonths = $overlapStart->diffInMonths($overlapEnd, true);
                $totalExcluded += $excludedMonths;

                $details[] = [
                    'leave_id' => $leave->id,
                    'leave_type' => $leave->leaveType->name,
                    'start_date' => $leave->start_date->format('Y-m-d'),
                    'release_date' => $effectiveStart->format('Y-m-d'),
                    'return_date' => $leave->return_date?->format('Y-m-d'),
                    'end_date' => $effectiveEnd->format('Y-m-d'),
                    'overlap_start' => $overlapStart->format('Y-m-d'),
                    'overlap_end' => $overlapEnd->format('Y-m-d'),
                    'excluded_months' => round($excludedMonths, 2),
                    'leave_order_number' => $leave->leave_order_number,
                    'release_order_number' => $leave->release_order_number,
                    'return_order_number' => $leave->return_order_number,
                ];
            }
        }

        return [
            'period_start' => $fromDate->format('Y-m-d'),
            'period_end' => $toDate->format('Y-m-d'),
            'total_excluded_months' => round($totalExcluded, 2),
            'leaves_count' => count($details),
            'leaves' => $details,
        ];
    }

    /**
     * ✅ التحقق من وجود إجازة جارية مؤثرة
     * (صدر لها انفكاك ولم تنته بعد)
     *
     * الإجازة تعتبر جارية إذا:
     * - صدر لها أمر انفكاك (release_date موجود)
     * - ولم يباشر الموظف بعد (return_date null أو في المستقبل)
     * - وليست ملغاة
     */
    public function hasActiveAffectingLeave(Employee $employee, string $affectsType = 'both'): bool
    {
        $query = EmployeeLeave::where('employee_id', $employee->id)
            ->whereNotNull('release_date') // ✅ يجب أن يكون صدر انفكاك
            ->where(function ($q) {
                // ✅ لم يباشر بعد أو تاريخ المباشرة في المستقبل
                $q->whereNull('return_date')
                  ->orWhere('return_date', '>', now());
            })
            ->where('status', '!=', 'cancelled'); // ✅ ليست ملغاة

        if ($affectsType === 'allowance') {
            $query->affectingAllowance();
        } elseif ($affectsType === 'promotion') {
            $query->affectingPromotion();
        }

        return $query->exists();
    }

    /**
     * ✅ الحصول على الإجازات في انتظار الانفكاك
     */
    public function getLeavesPendingRelease(Employee $employee = null)
    {
        $query = EmployeeLeave::with(['employee', 'leaveType'])
            ->active()
            ->whereNull('release_date');

        if ($employee) {
            $query->where('employee_id', $employee->id);
        }

        return $query->orderBy('start_date', 'asc')->get();
    }

    /**
     * ✅ الحصول على الإجازات المنفكة وفي انتظار المباشرة
     */
    public function getLeavesReleasedNotReturned(Employee $employee = null)
    {
        $query = EmployeeLeave::with(['employee', 'leaveType'])
            ->active()
            ->whereNotNull('release_date')
            ->whereNull('return_date');

        if ($employee) {
            $query->where('employee_id', $employee->id);
        }

        return $query->orderBy('release_date', 'asc')->get();
    }
}
