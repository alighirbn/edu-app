<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\HR\EmployeePenalty;
use App\Models\HR\PenaltyType;
use Carbon\Carbon;

class PenaltyService
{
    /**
     * حساب التأخير بالأشهر من العقوبات منذ تاريخ معين
     */
    public function calculateDelayMonths(Employee $employee, Carbon $fromDate, string $affectsType = 'allowance'): int
    {
        $penalties = $this->getActivePenalties($employee, $fromDate, $affectsType);
        
        $totalDelayMonths = 0;

        foreach ($penalties as $penalty) {
            $totalDelayMonths += $penalty->delay_months;
        }

        return $totalDelayMonths;
    }

    /**
     * الحصول على العقوبات النافذة
     */
    public function getActivePenalties(Employee $employee, Carbon $fromDate, string $affectsType = 'allowance')
    {
        return EmployeePenalty::with('penaltyType')
            ->where('employee_id', $employee->id)
            ->where('penalty_date', '>=', $fromDate)
            ->where('is_cancelled', false)
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', now());
            })
            ->whereHas('penaltyType', function ($query) use ($affectsType) {
                if ($affectsType === 'allowance') {
                    $query->where('affects_allowance', true);
                } elseif ($affectsType === 'promotion') {
                    $query->where('affects_promotion', true);
                }
            })
            ->get();
    }

    /**
     * إضافة عقوبة لموظف
     */
    public function addPenalty(
        Employee $employee,
        int $penaltyTypeId,
        Carbon $penaltyDate,
        ?int $customDelayMonths = null,
        ?string $orderNumber = null,
        ?Carbon $startDate = null,
        ?Carbon $endDate = null,
        ?string $notes = null
    ): EmployeePenalty {
        $penaltyType = PenaltyType::findOrFail($penaltyTypeId);

        $penalty = EmployeePenalty::create([
            'employee_id' => $employee->id,
            'penalty_type_id' => $penaltyTypeId,
            'penalty_date' => $penaltyDate,
            'penalty_order_number' => $orderNumber,
            'delay_months' => $customDelayMonths ?? $penaltyType->delay_months,
            'start_date' => $startDate ?? $penaltyDate,
            'end_date' => $endDate,
            'notes' => $notes,
        ]);

        // إعادة حساب تواريخ الموظف
        $recalculationService = new EmployeeRecalculationService();
        $recalculationService->recalculateSingleEmployee($employee->id);

        return $penalty;
    }

    /**
     * إلغاء عقوبة
     */
    public function cancelPenalty(
        int $penaltyId,
        string $cancellationOrderNumber,
        ?Carbon $cancellationDate = null
    ): bool {
        $penalty = EmployeePenalty::findOrFail($penaltyId);

        $penalty->cancel($cancellationOrderNumber, $cancellationDate ?? now());

        // إعادة حساب تواريخ الموظف
        $recalculationService = new EmployeeRecalculationService();
        $recalculationService->recalculateSingleEmployee($penalty->employee_id);

        return true;
    }

    /**
     * الحصول على كل عقوبات الموظف
     */
    public function getEmployeePenalties(Employee $employee, bool $activeOnly = false)
    {
        $query = EmployeePenalty::with('penaltyType')
            ->where('employee_id', $employee->id);

        if ($activeOnly) {
            $query->where('is_cancelled', false)
                ->where(function ($q) {
                    $q->whereNull('end_date')
                        ->orWhere('end_date', '>=', now());
                });
        }

        return $query->orderBy('penalty_date', 'desc')->get();
    }

    /**
     * حساب مجموع التأخير للموظف منذ التعيين
     */
    public function getTotalDelayMonths(Employee $employee): int
    {
        if (!$employee->appointment_date) {
            return 0;
        }

        $appointmentDate = Carbon::parse($employee->appointment_date);
        return $this->calculateDelayMonths($employee, $appointmentDate);
    }

    /**
     * الحصول على الإحصائيات
     */
    public function getPenaltyStatistics(Employee $employee): array
    {
        $allPenalties = $this->getEmployeePenalties($employee);
        $activePenalties = $this->getEmployeePenalties($employee, true);

        return [
            'total_penalties' => $allPenalties->count(),
            'active_penalties' => $activePenalties->count(),
            'cancelled_penalties' => $allPenalties->where('is_cancelled', true)->count(),
            'total_delay_months' => $activePenalties->sum('delay_months'),
        ];
    }
}
