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
     * حساب عدد الأشهر المستثناة من الإجازات في فترة معينة
     * 
     * @param Employee $employee
     * @param Carbon $fromDate تاريخ البداية
     * @param Carbon $toDate تاريخ النهاية (افتراضياً الآن)
     * @param string $affectsType 'allowance', 'promotion', 'both'
     * @return float عدد الأشهر المستثناة
     */
    public function calculateExcludedMonths(
        Employee $employee,
        Carbon $fromDate,
        ?Carbon $toDate = null,
        string $affectsType = 'both'
    ): float {
        $toDate = $toDate ?? now();

        // الحصول على الإجازات المؤثرة في هذه الفترة
        $leaves = EmployeeLeave::getAffectingLeavesBetween(
            $employee->id,
            $fromDate,
            $toDate,
            $affectsType
        );

        $totalExcludedMonths = 0;

        foreach ($leaves as $leave) {
            // حساب الفترة المتداخلة بين الإجازة والفترة المطلوبة
            $leaveStart = max($leave->start_date, $fromDate);
            $leaveEnd = min(
                $leave->return_date ?? $leave->end_date ?? now(),
                $toDate
            );

            if ($leaveStart <= $leaveEnd) {
                $excludedMonths = $leaveStart->diffInMonths($leaveEnd, true);
                $totalExcludedMonths += $excludedMonths;
            }
        }

        return round($totalExcludedMonths, 2);
    }

    /**
     * حساب التاريخ الفعلي مع احتساب الإجازات المؤثرة
     * 
     * مثال: إذا كان تاريخ الاستحقاق 1-1-2024 وأخذ إجازة 6 أشهر
     * يصبح التاريخ الفعلي 1-7-2024
     * 
     * @param Carbon $originalDate التاريخ الأصلي
     * @param Employee $employee
     * @param string $affectsType
     * @return Carbon التاريخ المعدل
     */
    public function adjustDateForLeaves(
        Carbon $originalDate,
        Employee $employee,
        string $affectsType = 'both'
    ): Carbon {
        // حساب الأشهر المستثناة من تاريخ البداية حتى التاريخ الأصلي
        $excludedMonths = $this->calculateExcludedMonths(
            $employee,
            $originalDate->copy()->subYears(10), // البحث في آخر 10 سنوات
            $originalDate,
            $affectsType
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
     * إضافة إجازة جديدة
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
                'status' => 'active',
                'leave_order_number' => $orderNumber,
                'leave_order_date' => $orderDate,
                'notes' => $notes,
            ]);

            // إعادة حساب تواريخ الاستحقاق
            $recalculationService = new EmployeeRecalculationService();
            $recalculationService->recalculateSingleEmployee($employee->id);

            DB::commit();

            return $leave;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في إضافة إجازة: ' . $e->getMessage());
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

            // إعادة حساب تواريخ الاستحقاق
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
     * حساب إحصائيات الإجازات للموظف
     */
    public function getLeaveStatistics(Employee $employee): array
    {
        $allLeaves = $this->getEmployeeLeaves($employee);
        $activeLeaves = $this->getActiveLeaves($employee);

        $totalExcludedMonths = 0;
        foreach ($allLeaves as $leave) {
            if ($leave->isCompleted() || $leave->isActive()) {
                $totalExcludedMonths += $leave->getExcludedMonths();
            }
        }

        return [
            'total_leaves' => $allLeaves->count(),
            'active_leaves' => $activeLeaves->count(),
            'completed_leaves' => $allLeaves->where('status', 'completed')->count(),
            'cancelled_leaves' => $allLeaves->where('status', 'cancelled')->count(),
            'total_excluded_months' => round($totalExcludedMonths, 2),
        ];
    }

    /**
     * الحصول على تفاصيل تأثير الإجازات على فترة معينة
     */
    public function getLeaveImpactDetails(
        Employee $employee,
        Carbon $fromDate,
        ?Carbon $toDate = null,
        string $affectsType = 'both'
    ): array {
        $toDate = $toDate ?? now();

        $leaves = EmployeeLeave::getAffectingLeavesBetween(
            $employee->id,
            $fromDate,
            $toDate,
            $affectsType
        );

        $details = [];
        $totalExcluded = 0;

        foreach ($leaves as $leave) {
            $leaveStart = max($leave->start_date, $fromDate);
            $leaveEnd = min(
                $leave->return_date ?? $leave->end_date ?? now(),
                $toDate
            );

            if ($leaveStart <= $leaveEnd) {
                $excludedMonths = $leaveStart->diffInMonths($leaveEnd, true);
                $totalExcluded += $excludedMonths;

                $details[] = [
                    'leave_id' => $leave->id,
                    'leave_type' => $leave->leaveType->name,
                    'start_date' => $leave->start_date->format('Y-m-d'),
                    'end_date' => ($leave->return_date ?? $leave->end_date)?->format('Y-m-d'),
                    'overlap_start' => $leaveStart->format('Y-m-d'),
                    'overlap_end' => $leaveEnd->format('Y-m-d'),
                    'excluded_months' => round($excludedMonths, 2),
                    'order_number' => $leave->leave_order_number,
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
     * التحقق من وجود إجازة جارية مؤثرة
     */
    public function hasActiveAffectingLeave(Employee $employee, string $affectsType = 'both'): bool
    {
        $query = EmployeeLeave::where('employee_id', $employee->id)
            ->active();

        if ($affectsType === 'allowance') {
            $query->affectingAllowance();
        } elseif ($affectsType === 'promotion') {
            $query->affectingPromotion();
        }

        return $query->exists();
    }
}
