<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\HR\EmployeeAbsence;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AbsenceService
{
    /**
     * حساب الأشهر المستثناة من الغيابات في فترة معينة
     *
     * @param Employee $employee
     * @param Carbon $fromDate
     * @param Carbon|null $toDate
     * @param int|null $filterByJobGradeId فلترة بالدرجة (null = بدون فلترة)
     * @param int|null $filterByCareerStageId فلترة بالمرحلة (null = بدون فلترة)
     * @return float
     */
    public function calculateExcludedMonths(
        Employee $employee,
        Carbon $fromDate,
        ?Carbon $toDate = null,
        ?int $filterByJobGradeId = null,
        ?int $filterByCareerStageId = null
    ): float {
        $toDate = $toDate ?? now();

        $absences = EmployeeAbsence::getAffectingAbsencesBetween(
            $employee->id,
            $fromDate,
            $toDate,
            $filterByJobGradeId,
            $filterByCareerStageId
        );

        $totalExcludedMonths = 0;

        foreach ($absences as $absence) {
            $effectiveStart = $absence->getEffectiveStartDate();
            $effectiveEnd = $absence->getEffectiveEndDate();

            if (!$effectiveStart || !$effectiveEnd) {
                continue;
            }

            // حساب الفترة المتداخلة بين الغياب والفترة المطلوبة
            $overlapStart = max($effectiveStart, $fromDate);
            $overlapEnd = min($effectiveEnd, $toDate);

            if ($overlapStart->lte($overlapEnd)) {
                // حساب الأيام المتداخلة
                $overlapDays = $overlapStart->diffInDays($overlapEnd) + 1;

                // طرح الأيام المستثناة من الأيام المتداخلة
                $excludedDatesInRange = $this->getExcludedDatesInRange(
                    $absence,
                    $overlapStart,
                    $overlapEnd
                );

                $actualOverlapDays = $overlapDays - count($excludedDatesInRange);

                // تحويل الأيام إلى أشهر
                $excludedMonths = round($actualOverlapDays / 30, 2);
                $totalExcludedMonths += $excludedMonths;
            }
        }

        return round($totalExcludedMonths, 2);
    }

    /**
     * الحصول على الأيام المستثناة ضمن نطاق معين
     */
    private function getExcludedDatesInRange(
        EmployeeAbsence $absence,
        Carbon $startDate,
        Carbon $endDate
    ): array {
        $excludedDates = $absence->getExcludedDatesArray();
        $datesInRange = [];

        foreach ($excludedDates as $date) {
            $carbonDate = Carbon::parse($date);
            if ($carbonDate->gte($startDate) && $carbonDate->lte($endDate)) {
                $datesInRange[] = $date;
            }
        }

        return $datesInRange;
    }

    /**
     * تعديل تاريخ الاستحقاق بسبب الغيابات
     *
     * @param Carbon $originalDate
     * @param Employee $employee
     * @param int|null $filterByJobGradeId فلترة بالدرجة (null = بدون فلترة)
     * @param int|null $filterByCareerStageId فلترة بالمرحلة (null = بدون فلترة)
     * @return Carbon
     */
    public function adjustDateForAbsences(
        Carbon $originalDate,
        Employee $employee,
        ?int $filterByJobGradeId = null,
        ?int $filterByCareerStageId = null
    ): Carbon {
        // حساب الأشهر المستثناة من الغيابات (البحث في آخر 10 سنوات)
        $excludedMonths = $this->calculateExcludedMonths(
            $employee,
            $originalDate->copy()->subYears(10),
            $originalDate,
            $filterByJobGradeId,
            $filterByCareerStageId
        );

        // إضافة الأشهر المستثناة للتاريخ الأصلي
        return $originalDate->copy()->addMonths((int)ceil($excludedMonths));
    }

    /**
     * إضافة غياب جديد
     *
     * @param Employee $employee
     * @param Carbon $startDate
     * @param Carbon $endDate
     * @param array $excludedDates
     * @param string $orderNumber
     * @param Carbon $orderDate
     * @param string|null $notes
     * @return EmployeeAbsence
     */
    public function addAbsence(
        Employee $employee,
        Carbon $startDate,
        Carbon $endDate,
        array $excludedDates,
        string $orderNumber,
        Carbon $orderDate,
        ?string $notes = null
    ): EmployeeAbsence {
        DB::beginTransaction();

        try {
            // حساب إجمالي الأيام
            $totalAllDays = $startDate->diffInDays($endDate) + 1;
            $excludedCount = count($excludedDates);
            $totalDays = $totalAllDays - $excludedCount;

            // حساب الأشهر المستثناة
            $excludedMonths = round($totalDays / 30, 2);

            $absence = EmployeeAbsence::create([
                'employee_id' => $employee->id,

                // ✅ حفظ الدرجة والمرحلة وقت الغياب
                'job_grade_id_at_absence' => $employee->job_grade_id,
                'career_stage_id_at_absence' => $employee->career_stage_id,

                'start_date' => $startDate,
                'end_date' => $endDate,
                'excluded_dates' => $excludedDates,
                'absence_order_number' => $orderNumber,
                'absence_order_date' => $orderDate,
                'status' => 'active',
                'total_days' => $totalDays,
                'excluded_months' => $excludedMonths,
                'notes' => $notes,
            ]);

            // إعادة حساب تواريخ الاستحقاق
            $recalculationService = new EmployeeRecalculationService();
            $recalculationService->recalculateSingleEmployee($employee->id);

            DB::commit();

            return $absence;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في إضافة غياب: ' . $e->getMessage(), [
                'employee_id' => $employee->id,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'exception' => $e,
            ]);
            throw $e;
        }
    }

    /**
     * إنهاء غياب
     *
     * @param int $absenceId
     * @return bool
     */
    public function completeAbsence(int $absenceId): bool
    {
        DB::beginTransaction();

        try {
            $absence = EmployeeAbsence::findOrFail($absenceId);
            $absence->complete();

            // إعادة حساب التواريخ
            $recalculationService = new EmployeeRecalculationService();
            $recalculationService->recalculateSingleEmployee($absence->employee_id);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في إنهاء الغياب: ' . $e->getMessage(), [
                'absence_id' => $absenceId,
                'exception' => $e,
            ]);
            throw $e;
        }
    }

    /**
     * إلغاء غياب بأمر إداري
     *
     * @param int $absenceId
     * @param string $orderNumber
     * @param Carbon $orderDate
     * @param string|null $reason
     * @return bool
     */
    public function cancelAbsence(
        int $absenceId,
        string $orderNumber,
        Carbon $orderDate,
        ?string $reason = null
    ): bool {
        DB::beginTransaction();

        try {
            $absence = EmployeeAbsence::findOrFail($absenceId);
            $employeeId = $absence->employee_id;

            $absence->cancel($orderNumber, $orderDate, $reason);

            // إعادة حساب التواريخ (لإزالة تأثير الغياب)
            $recalculationService = new EmployeeRecalculationService();
            $recalculationService->recalculateSingleEmployee($employeeId);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في إلغاء الغياب: ' . $e->getMessage(), [
                'absence_id' => $absenceId,
                'order_number' => $orderNumber,
                'exception' => $e,
            ]);
            throw $e;
        }
    }

    /**
     * الحصول على غيابات الموظف
     *
     * @param Employee $employee
     * @param bool $activeOnly
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getEmployeeAbsences(Employee $employee, bool $activeOnly = false)
    {
        $query = EmployeeAbsence::where('employee_id', $employee->id);

        if ($activeOnly) {
            $query->active();
        }

        return $query->orderBy('start_date', 'desc')->get();
    }

    /**
     * التحقق من وجود غياب نشط
     *
     * @param Employee $employee
     * @return bool
     */
    public function hasActiveAbsence(Employee $employee): bool
    {
        return EmployeeAbsence::where('employee_id', $employee->id)
            ->active()
            ->exists();
    }

    /**
     * إحصائيات الغيابات للموظف
     *
     * @param Employee $employee
     * @return array
     */
    public function getAbsenceStatistics(Employee $employee): array
    {
        $allAbsences = $this->getEmployeeAbsences($employee);
        $activeAbsences = $allAbsences->where('status', 'active');

        $totalExcludedMonths = 0;
        $totalExcludedDays = 0;

        foreach ($allAbsences as $absence) {
            if (!$absence->isCancelled()) {
                $totalExcludedMonths += $absence->getExcludedMonths();
                $totalExcludedDays += $absence->getExcludedDays();
            }
        }

        return [
            'total_absences' => $allAbsences->count(),
            'active_absences' => $activeAbsences->count(),
            'completed_absences' => $allAbsences->where('status', 'completed')->count(),
            'cancelled_absences' => $allAbsences->where('status', 'cancelled')->count(),
            'total_excluded_days' => $totalExcludedDays,
            'total_excluded_months' => round($totalExcludedMonths, 2),
        ];
    }

    /**
     * تفاصيل تأثير الغيابات على فترة معينة
     *
     * @param Employee $employee
     * @param Carbon $fromDate
     * @param Carbon|null $toDate
     * @param int|null $filterByJobGradeId فلترة بالدرجة (null = بدون فلترة)
     * @param int|null $filterByCareerStageId فلترة بالمرحلة (null = بدون فلترة)
     * @return array
     */
    public function getAbsenceImpactDetails(
        Employee $employee,
        Carbon $fromDate,
        ?Carbon $toDate = null,
        ?int $filterByJobGradeId = null,
        ?int $filterByCareerStageId = null
    ): array {
        $toDate = $toDate ?? now();

        $absences = EmployeeAbsence::getAffectingAbsencesBetween(
            $employee->id,
            $fromDate,
            $toDate,
            $filterByJobGradeId,
            $filterByCareerStageId
        );

        $details = [];
        $totalExcluded = 0;

        foreach ($absences as $absence) {
            $effectiveStart = $absence->getEffectiveStartDate();
            $effectiveEnd = $absence->getEffectiveEndDate();

            if (!$effectiveStart || !$effectiveEnd) {
                continue;
            }

            $overlapStart = max($effectiveStart, $fromDate);
            $overlapEnd = min($effectiveEnd, $toDate);

            if ($overlapStart->lte($overlapEnd)) {
                $overlapDays = $overlapStart->diffInDays($overlapEnd) + 1;

                // طرح الأيام المستثناة
                $excludedDatesInRange = $this->getExcludedDatesInRange(
                    $absence,
                    $overlapStart,
                    $overlapEnd
                );

                $actualOverlapDays = $overlapDays - count($excludedDatesInRange);
                $excludedMonths = round($actualOverlapDays / 30, 2);
                $totalExcluded += $excludedMonths;

                $details[] = [
                    'absence_id' => $absence->id,
                    'start_date' => $absence->start_date->format('Y-m-d'),
                    'end_date' => $absence->end_date->format('Y-m-d'),
                    'total_days' => $absence->total_days,
                    'excluded_dates_count' => count($absence->getExcludedDatesArray()),
                    'overlap_start' => $overlapStart->format('Y-m-d'),
                    'overlap_end' => $overlapEnd->format('Y-m-d'),
                    'overlap_days' => $actualOverlapDays,
                    'excluded_months' => $excludedMonths,
                    'absence_order_number' => $absence->absence_order_number,
                    'status' => $absence->status,
                ];
            }
        }

        return [
            'period_start' => $fromDate->format('Y-m-d'),
            'period_end' => $toDate->format('Y-m-d'),
            'total_excluded_months' => round($totalExcluded, 2),
            'absences_count' => count($details),
            'absences' => $details,
        ];
    }
}
