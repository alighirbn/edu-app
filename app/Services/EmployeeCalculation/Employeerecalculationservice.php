<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EmployeeRecalculationService
{
    protected AllowanceCalculationService $allowanceService;
    protected PromotionCalculationService $promotionService;
    protected AppreciationService $appreciationService;
    protected PenaltyService $penaltyService;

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
                'next_allowance_date' => $nextAllowanceDate,
                'next_promotion_date' => $nextPromotionDate,
                'total_appreciation_months' => $totalAppreciationMonths,
                'total_penalty_months' => $totalPenaltyMonths,
                'last_recalculation_date' => now(),
            ]);

            DB::commit();

            return [
                'success' => true,
                'employee_id' => $employee->id,
                'employee_name' => $employee->full_name,
                'next_allowance_date' => $nextAllowanceDate?->format('Y-m-d'),
                'next_promotion_date' => $nextPromotionDate?->format('Y-m-d'),
                'total_appreciation_months' => $totalAppreciationMonths,
                'total_penalty_months' => $totalPenaltyMonths,
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("خطأ في إعادة حساب الموظف {$employeeId}: " . $e->getMessage());

            return [
                'success' => false,
                'employee_id' => $employeeId,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * إعادة حساب جميع الموظفين
     */
    public function recalculateAllEmployees(): array
    {
        $totalCount = Employee::count();
        $successCount = 0;
        $errorCount = 0;
        $errors = [];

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
            'total' => $totalCount,
            'success' => $successCount,
            'errors' => $errorCount,
            'error_details' => $errors,
        ];
    }

    /**
     * إعادة حساب موظفين حسب الدائرة/المنشأة
     */
    public function recalculateEmployeesByFacility(int $facilityId): array
    {
        $employees = Employee::where('facility_id', $facilityId)->get();
        $results = [
            'total' => $employees->count(),
            'success' => 0,
            'errors' => 0,
        ];

        foreach ($employees as $employee) {
            $result = $this->recalculateSingleEmployee($employee->id);
            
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
            'total' => $employees->count(),
            'processed' => 0,
        ];

        foreach ($employees as $employee) {
            // تنفيذ العلاوة مباشرة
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
            'total' => $employees->count(),
            'processed' => 0,
        ];

        foreach ($employees as $employee) {
            // تنفيذ الترفيع مباشرة
            $this->promotionService->executePromotion($employee);
            $results['processed']++;
        }

        return $results;
    }

    /**
     * معالجة العلاوات والترفيعات الدورية (للتشغيل اليومي/الشهري)
     */
    public function processAutomaticPromotionsAndAllowances(): array
    {
        $allowanceResults = $this->recalculateEligibleForAllowance();
        $promotionResults = $this->recalculateEligibleForPromotion();

        return [
            'allowances' => $allowanceResults,
            'promotions' => $promotionResults,
            'timestamp' => now()->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * إعادة حساب بعد إضافة كتاب شكر جماعي
     */
    public function recalculateAfterCollectiveLetter(int $letterId): array
    {
        // هنا يمكن تحديد الموظفين المتأثرين بدلاً من إعادة حساب الجميع
        // لكن للبساطة، سنعيد حساب الجميع
        return $this->recalculateAllEmployees();
    }

    /**
     * الحصول على تقرير الموظفين المستحقين
     */
    public function getEligibilityReport(): array
    {
        return [
            'eligible_for_allowance' => Employee::whereNotNull('next_allowance_date')
                ->whereDate('next_allowance_date', '<=', now())
                ->where('career_stage_id', '<', 11)
                ->count(),
            
            'eligible_for_promotion' => Employee::whereNotNull('next_promotion_date')
                ->whereDate('next_promotion_date', '<=', now())
                ->where('job_grade_id', '>', 1)
                ->count(),
            
            'allowance_next_month' => Employee::whereNotNull('next_allowance_date')
                ->whereDate('next_allowance_date', '<=', now()->addMonth())
                ->whereDate('next_allowance_date', '>', now())
                ->count(),
            
            'promotion_next_month' => Employee::whereNotNull('next_promotion_date')
                ->whereDate('next_promotion_date', '<=', now()->addMonth())
                ->whereDate('next_promotion_date', '>', now())
                ->count(),
        ];
    }
}
