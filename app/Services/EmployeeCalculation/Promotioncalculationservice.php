<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\Financial\Salary_Scale;
use App\Models\HR\PromotionHistory;
use App\Models\HR\PromotionRule;
use App\Models\HR\JobGradeRule;
use App\Models\HR\AllowanceHistory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PromotionCalculationService
{
    /**
     * ✅ حساب تاريخ استحقاق الترفيع القادم - الطريقة الصحيحة
     * 
     * مثال:
     * - بداية الدرجة: 1-1-2020
     * - المدة المطلوبة: 48 شهر (4 سنوات)
     * - كتب شكر: 6 أشهر
     * - قدم أكاديمي: 6 أشهر
     * - عقوبات: 3 أشهر
     * 
     * الحساب: 48 - 6 - 6 + 3 = 39 شهر
     * تاريخ الاستحقاق: 1-1-2020 + 39 شهر = 1-4-2023
     */
    public function calculateNextPromotionDate(Employee $employee): ?Carbon
    {
        // إذا كان في الدرجة الأولى، لا يوجد ترفيع
        if ($employee->job_grade_id <= 1) {
            return null;
        }

        // الحصول على قاعدة الدرجة الحالية
        $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);

        if (!$gradeRule || !$gradeRule->can_promote) {
            return null;
        }

        // التحقق من استهلاك جميع العلاوات
        $allowancesInGrade = AllowanceHistory::where('employee_id', $employee->id)
            ->where('job_grade_id', $employee->job_grade_id)
            ->count();

        if ($allowancesInGrade < $gradeRule->max_allowances) {
            return null; // لم يستهلك كل العلاوات بعد
        }

        // تاريخ بداية الدرجة الحالية
        $gradeStartDate = Carbon::parse($employee->job_grade_date ?? $employee->hiring_date);

        // المدة الأساسية المطلوبة للترفيع
        $requiredMonths = $gradeRule->required_months;

        // حساب القدم من كتب الشكر
        $appreciationService = new AppreciationService();
        $advancementMonths = $appreciationService->calculateAdvancementMonths(
            $employee,
            $gradeStartDate
        );

        // حساب القدم الأكاديمي (ماجستير: 6، دكتوراه: 12)
        $academicMonths = $employee->academic_credit_months ?? 0;

        // حساب الفترة المدورة (من تسكين أكاديمي في نفس الدرجة)
        $carriedMonths = $employee->carried_service_months ?? 0;

        // حساب التأخير من العقوبات
        $penaltyService = new PenaltyService();
        $delayMonths = $penaltyService->calculateDelayMonths(
            $employee,
            $gradeStartDate,
            'promotion'
        );

        // ✅ المعادلة الصحيحة
        $totalRequiredMonths = $requiredMonths
            - $advancementMonths
            - $academicMonths
            - $carriedMonths
            + $delayMonths;

        // ✅ حساب تاريخ الاستحقاق
        return $gradeStartDate->copy()->addMonths($totalRequiredMonths);
    }

    /**
     * ✅ التحقق من أهلية الموظف للترفيع - الطريقة الصحيحة
     */
    public function isEligibleForPromotion(Employee $employee): bool
    {
        // التحقق من الدرجة
        if ($employee->job_grade_id <= 1) {
            return false;
        }

        // الحصول على قاعدة الدرجة
        $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);

        if (!$gradeRule || !$gradeRule->can_promote) {
            return false;
        }

        // شرط 1: يجب أن يكون استهلك كل العلاوات في الدرجة
        $allowancesInGrade = AllowanceHistory::where('employee_id', $employee->id)
            ->where('job_grade_id', $employee->job_grade_id)
            ->count();

        if ($allowancesInGrade < $gradeRule->max_allowances) {
            return false; // لم يستهلك كل العلاوات
        }

        // ✅ شرط 2: حساب تاريخ الاستحقاق والتحقق منه
        $nextPromotionDate = $this->calculateNextPromotionDate($employee);

        if (!$nextPromotionDate) {
            return false;
        }

        // ✅ التحقق: هل تاريخ الاستحقاق وصل أو مضى؟
        return $nextPromotionDate->lte(now());
    }

    /**
     * تنفيذ الترفيع
     */
    public function executePromotion(
        Employee $employee,
        string $type = 'regular',
        ?string $orderNumber = null,
        ?Carbon $orderDate = null
    ): array {
        try {
            DB::beginTransaction();

            // التحقق من الأهلية للترفيع العادي
            if ($type === 'regular' && !$this->isEligibleForPromotion($employee)) {
                throw new \Exception('الموظف غير مستحق للترفيع حالياً');
            }

            // الحصول على البيانات القديمة
            $oldJobGrade = $employee->job_grade_id;
            $oldCareerStage = $employee->career_stage_id;
            $oldSalary = $employee->nominal_salary;

            // الدرجة والمرحلة الجديدة
            $newJobGrade = $oldJobGrade - 1; // الدرجة الأعلى (رقم أقل)
            $newCareerStage = 1; // البداية من المرحلة الأولى

            // التحقق من عدم تجاوز الدرجة الأولى
            if ($newJobGrade < 1) {
                throw new \Exception('الموظف في الدرجة الأولى بالفعل');
            }

            // الراتب الجديد من سلم الرواتب
            $newSalary = $this->getSalaryFromScale($newJobGrade, $newCareerStage);

            if (!$newSalary) {
                throw new \Exception('لم يتم العثور على راتب في سلم الرواتب');
            }

            // تحديث بيانات الموظف
            $employee->update([
                'job_grade_id' => $newJobGrade,
                'career_stage_id' => $newCareerStage,
                'nominal_salary' => $newSalary,
                'job_grade_date' => now(), // ✨ تاريخ بداية الدرجة الجديدة
                'carried_service_months' => 0, // ✨ تصفير الفترة المدورة (درجة جديدة)
                // ملاحظة: القدم الأكاديمي يبقى كما هو (لا يتصفر)
            ]);

            // تسجيل في سجل الترفيعات
            PromotionHistory::create([
                'employee_id' => $employee->id,
                'from_job_grade' => $oldJobGrade,
                'to_job_grade' => $newJobGrade,
                'from_career_stage' => $oldCareerStage,
                'to_career_stage' => $newCareerStage,
                'old_salary' => $oldSalary,
                'new_salary' => $newSalary,
                'promotion_date' => now(),
                'promotion_type' => $type,
                'order_number' => $orderNumber,
                'order_date' => $orderDate,
                'notes' => $this->getPromotionNote($type),
            ]);

            // إعادة حساب التواريخ
            $recalculationService = new EmployeeRecalculationService();
            $recalculationService->recalculateSingleEmployee($employee->id);

            DB::commit();

            return [
                'success' => true,
                'message' => 'تم الترفيع بنجاح',
                'old_grade' => $oldJobGrade,
                'new_grade' => $newJobGrade,
                'old_salary' => $oldSalary,
                'new_salary' => $newSalary,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في تنفيذ الترفيع: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * الحصول على الراتب من سلم الرواتب
     */
    private function getSalaryFromScale(int $jobGradeId, int $careerStageId): ?float
    {
        $salaryScale = Salary_Scale::where('job_grade_id', $jobGradeId)
            ->where('career_stage_id', $careerStageId)
            ->first();

        return $salaryScale ? $salaryScale->salary : null;
    }

    /**
     * الحصول على ملاحظة الترفيع حسب النوع
     */
    private function getPromotionNote(string $type): string
    {
        return match ($type) {
            'regular' => 'ترفيع دوري',
            'academic' => 'ترفيع بسبب الشهادة الدراسية',
            'exceptional' => 'ترفيع استثنائي',
            default => 'ترفيع',
        };
    }

    /**
     * ✅ الحصول على تفاصيل حساب الترفيع (للعرض والتقارير)
     */
    public function getPromotionCalculationDetails(Employee $employee): array
    {
        $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);

        if (!$gradeRule) {
            return [
                'error' => 'قاعدة الدرجة غير موجودة'
            ];
        }

        $gradeStartDate = Carbon::parse($employee->job_grade_date ?? $employee->hiring_date);

        $requiredMonths = $gradeRule->required_months;

        $appreciationService = new AppreciationService();
        $advancementMonths = $appreciationService->calculateAdvancementMonths($employee, $gradeStartDate);

        $academicMonths = $employee->academic_credit_months ?? 0;
        $carriedMonths = $employee->carried_service_months ?? 0;

        $penaltyService = new PenaltyService();
        $delayMonths = $penaltyService->calculateDelayMonths($employee, $gradeStartDate, 'promotion');

        $totalRequiredMonths = $requiredMonths - $advancementMonths - $academicMonths - $carriedMonths + $delayMonths;

        $nextPromotionDate = $gradeStartDate->copy()->addMonths($totalRequiredMonths);
        $monthsPassed = $gradeStartDate->diffInMonths(now());
        $monthsRemaining = max(0, $nextPromotionDate->diffInMonths(now(), false));

        $allowancesInGrade = AllowanceHistory::where('employee_id', $employee->id)
            ->where('job_grade_id', $employee->job_grade_id)
            ->count();

        return [
            'grade_start_date' => $gradeStartDate->format('Y-m-d'),
            'required_base_months' => $requiredMonths,
            'appreciation_credit_months' => $advancementMonths,
            'academic_credit_months' => $academicMonths,
            'carried_service_months' => $carriedMonths,
            'penalty_delay_months' => $delayMonths,
            'total_required_months' => $totalRequiredMonths,
            'months_passed' => $monthsPassed,
            'months_remaining' => $monthsRemaining,
            'next_promotion_date' => $nextPromotionDate->format('Y-m-d'),
            'allowances_completed' => $allowancesInGrade,
            'allowances_required' => $gradeRule->max_allowances,
            'allowances_remaining' => max(0, $gradeRule->max_allowances - $allowancesInGrade),
            'is_eligible' => $this->isEligibleForPromotion($employee),
            'calculation_formula' => "{$requiredMonths} - {$advancementMonths} - {$academicMonths} - {$carriedMonths} + {$delayMonths} = {$totalRequiredMonths} شهر",
        ];
    }

    /**
     * حساب عدد السنوات المتبقية للترفيع
     */
    public function getRemainingYearsToPromotion(Employee $employee): float
    {
        $nextPromotionDate = $this->calculateNextPromotionDate($employee);

        if (!$nextPromotionDate) {
            return 0;
        }

        if ($nextPromotionDate->lte(now())) {
            return 0; // مستحق الآن
        }

        $remainingMonths = now()->diffInMonths($nextPromotionDate, false);

        return round($remainingMonths / 12, 1);
    }
}
