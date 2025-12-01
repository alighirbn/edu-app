<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\Financial\Salary_Scale;
use App\Models\HR\AllowanceHistory;
use App\Models\HR\JobGradeRule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AllowanceCalculationService
{
    /**
     * حساب تاريخ استحقاق العلاوة القادمة
     * باستخدام النظام الصحيح
     * 
     * يدعم حالتين:
     * 1. وجود سجل تاريخي للعلاوات → الحساب من آخر علاوة
     * 2. عدم وجود سجل تاريخي → الحساب من career_stage_date
     * 
     * مثال:
     * - آخر علاوة: 1-10-2024
     * - كتب شكر: 3 (تعني -3 أشهر)
     * - النتيجة: 1-7-2025 (وليس 1-10-2025)
     */
    public function calculateNextAllowanceDate(Employee $employee): ?Carbon
    {
        // الحصول على قاعدة الدرجة الحالية
        $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);

        if (!$gradeRule) {
            return null;
        }

        // حساب عدد العلاوات في الدرجة الحالية
        $allowancesInGrade = $this->countAllowancesInCurrentGrade($employee);

        // التحقق من عدد العلاوات المتبقية
        // إذا كان هناك سجل تاريخي، نستخدمه
        // إذا لم يكن هناك سجل، نحسب بناءً على المرحلة الحالية
        if ($allowancesInGrade > 0) {
            // يوجد سجل تاريخي - التحقق من الحد الأقصى
            if ($allowancesInGrade >= $gradeRule->max_allowances) {
                return null; // لا علاوة، يحتاج ترفيع
            }
        } else {
            // لا يوجد سجل تاريخي - التحقق بناءً على المرحلة الحالية
            // إذا كان في المرحلة الأخيرة (11)، لا يستحق علاوة
            if ($employee->career_stage_id >= 11) {
                return null;
            }

            // إذا كانت المرحلة الحالية تساوي أو تزيد عن الحد الأقصى للعلاوات
            // (مثلاً: الدرجة لها 10 علاوات، والموظف في المرحلة 11)
            if ($employee->career_stage_id > $gradeRule->max_allowances) {
                return null;
            }
        }

        // ✅ تحديد نقطة البداية للحساب
        $startDate = $this->determineStartDateForAllowance($employee, $allowancesInGrade);

        // الأشهر الأساسية للعلاوة (12 شهر)
        $baseMonths = 12;

        // ✅ حساب القدم من كتب الشكر (مع التحقق من الاستخدام السابق)
        $appreciationService = new AppreciationService();
        $advancementMonths = $appreciationService->calculateAdvancementMonths(
            $employee,
            $startDate,
            'allowance',  // ✅ نوع الاستخدام
            true          // ✅ التحقق من الاستخدام السابق
        );

        // حساب التأخير من العقوبات
        $penaltyService = new PenaltyService();
        $delayMonths = $penaltyService->calculateDelayMonths(
            $employee,
            $startDate,
            'allowance'
        );

        // ✅ المعادلة الصحيحة
        $totalMonths = $baseMonths - $advancementMonths + $delayMonths;

        // ✅ حساب تاريخ الاستحقاق
        return $startDate->copy()->addMonths($totalMonths);
    }

    /**
     * ✅ تحديد نقطة البداية لحساب العلاوة
     * 
     * الأولوية:
     * 1. آخر علاوة في السجل التاريخي
     * 2. تاريخ المرحلة الحالية (career_stage_date)
     * 3. تاريخ بداية الدرجة (job_grade_date)
     * 4. تاريخ التعيين (hiring_date)
     */
    protected function determineStartDateForAllowance(Employee $employee, int $allowancesInGrade): Carbon
    {
        // الحالة 1: يوجد سجل تاريخي للعلاوات
        if ($allowancesInGrade > 0) {
            $lastAllowance = AllowanceHistory::where('employee_id', $employee->id)
                ->where('job_grade_id', $employee->job_grade_id)
                ->orderBy('effective_date', 'desc')
                ->first();

            if ($lastAllowance) {
                return Carbon::parse($lastAllowance->effective_date);
            }
        }

        // الحالة 2: لا يوجد سجل تاريخي - استخدام تاريخ المرحلة
        // هذا يعني أن الموظف دخل هذه المرحلة في هذا التاريخ
        if ($employee->career_stage_date) {
            return Carbon::parse($employee->career_stage_date);
        }

        // الحالة 3: استخدام تاريخ بداية الدرجة
        if ($employee->job_grade_date) {
            return Carbon::parse($employee->job_grade_date);
        }

        // الحالة 4: الملاذ الأخير - تاريخ التعيين
        return Carbon::parse($employee->hiring_date);
    }

    /**
     * عد العلاوات في الدرجة الحالية
     */
    protected function countAllowancesInCurrentGrade(Employee $employee): int
    {
        return AllowanceHistory::where('employee_id', $employee->id)
            ->where('job_grade_id', $employee->job_grade_id)
            ->count();
    }

    /**
     * ✅ التحقق من أهلية الموظف للعلاوة - الطريقة الصحيحة
     * 
     * المنطق الصحيح:
     * 1. احسب تاريخ الاستحقاق (مع احتساب القدم والتأخير)
     * 2. إذا تاريخ الاستحقاق <= اليوم → مستحق
     */
    public function isEligibleForAllowance(Employee $employee): bool
    {
        // الحصول على قاعدة الدرجة
        $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);

        if (!$gradeRule) {
            return false;
        }

        // التحقق من عدد العلاوات
        $allowancesInGrade = $this->countAllowancesInCurrentGrade($employee);
        if ($allowancesInGrade >= $gradeRule->max_allowances) {
            return false;
        }

        // ✅ حساب تاريخ الاستحقاق
        $nextAllowanceDate = $this->calculateNextAllowanceDate($employee);

        if (!$nextAllowanceDate) {
            return false;
        }

        // ✅ التحقق: هل تاريخ الاستحقاق وصل أو مضى؟
        return $nextAllowanceDate->lte(now());
    }

    /**
     * ✅ تنفيذ العلاوة (للاستخدام الفردي - غير موصى به)
     * ⚠️ يُفضل استخدام AdministrativeOrderService بدلاً من هذه الدالة
     */
    public function executeAllowance(Employee $employee): array
    {
        try {
            DB::beginTransaction();

            // التحقق من الأهلية
            if (!$this->isEligibleForAllowance($employee)) {
                throw new \Exception('الموظف غير مستحق للعلاوة حالياً');
            }

            // الحصول على البيانات القديمة
            $oldCareerStage = $employee->career_stage_id;
            $oldSalary = $employee->nominal_salary;

            // المرحلة الجديدة
            $newCareerStage = $oldCareerStage + 1;

            // التحقق من عدم تجاوز الحد الأقصى للمراحل
            if ($newCareerStage > 11) {
                throw new \Exception('الموظف وصل للمرحلة الأخيرة في الدرجة');
            }

            // الراتب الجديد من سلم الرواتب
            $newSalary = $this->getSalaryFromScale($employee->job_grade_id, $newCareerStage);

            if (!$newSalary) {
                throw new \Exception('لم يتم العثور على راتب في سلم الرواتب');
            }

            // تحديث بيانات الموظف
            $employee->update([
                'career_stage_id' => $newCareerStage,
                'nominal_salary' => $newSalary,
                'career_stage_date' => now(),
            ]);

            // تسجيل في سجل العلاوات
            AllowanceHistory::create([
                'employee_id' => $employee->id,
                'from_career_stage' => $oldCareerStage,
                'to_career_stage' => $newCareerStage,
                'job_grade_id' => $employee->job_grade_id,
                'old_salary' => $oldSalary,
                'new_salary' => $newSalary,
                'allowance_date' => now(),
                'effective_date' => now(),
                'notes' => 'علاوة سنوية',
            ]);

            // إعادة حساب تاريخ العلاوة القادمة
            $recalculationService = new EmployeeRecalculationService();
            $recalculationService->recalculateSingleEmployee($employee->id);

            DB::commit();

            return [
                'success' => true,
                'message' => 'تم منح العلاوة بنجاح',
                'old_stage' => $oldCareerStage,
                'new_stage' => $newCareerStage,
                'old_salary' => $oldSalary,
                'new_salary' => $newSalary,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في تنفيذ العلاوة: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * ✅ الحصول على الراتب من سلم الرواتب
     * تم تغييرها من private إلى public للاستخدام من AdministrativeOrderService
     */
    public function getSalaryFromScale(int $jobGradeId, int $careerStageId): ?float
    {
        $salaryScale = Salary_Scale::where('job_grade_id', $jobGradeId)
            ->where('career_stage_id', $careerStageId)
            ->first();

        return $salaryScale ? $salaryScale->salary : null;
    }

    /**
     * حساب عدد العلاوات المتبقية في الدرجة
     */
    public function getRemainingAllowances(Employee $employee): int
    {
        $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);

        if (!$gradeRule) {
            return 0;
        }

        $currentAllowances = $this->countAllowancesInCurrentGrade($employee);

        return max(0, $gradeRule->max_allowances - $currentAllowances);
    }

    /**
     * ✅ الحصول على تفاصيل حساب العلاوة (للعرض والتقارير)
     */
    public function getAllowanceCalculationDetails(Employee $employee): array
    {
        $allowancesInGrade = $this->countAllowancesInCurrentGrade($employee);
        $startDate = $this->determineStartDateForAllowance($employee, $allowancesInGrade);

        $appreciationService = new AppreciationService();
        $advancementMonths = $appreciationService->calculateAdvancementMonths(
            $employee,
            $startDate,
            'allowance',  // ✅ نوع الاستخدام
            true          // ✅ التحقق من الاستخدام السابق
        );

        $penaltyService = new PenaltyService();
        $delayMonths = $penaltyService->calculateDelayMonths($employee, $startDate, 'allowance');

        $baseMonths = 12;
        $totalMonths = $baseMonths - $advancementMonths + $delayMonths;

        $nextAllowanceDate = $startDate->copy()->addMonths($totalMonths);
        $monthsPassed = $startDate->diffInMonths(now());
        $monthsRemaining = max(0, $nextAllowanceDate->diffInMonths(now(), false));

        return [
            'start_date' => $startDate->format('Y-m-d'),
            'start_date_source' => $this->getStartDateSource($employee, $allowancesInGrade),
            'base_months' => $baseMonths,
            'advancement_months' => $advancementMonths,
            'delay_months' => $delayMonths,
            'total_required_months' => $totalMonths,
            'months_passed' => $monthsPassed,
            'months_remaining' => $monthsRemaining,
            'next_allowance_date' => $nextAllowanceDate->format('Y-m-d'),
            'is_eligible' => $nextAllowanceDate->lte(now()),
            'calculation_formula' => "12 - {$advancementMonths} + {$delayMonths} = {$totalMonths} شهر",
            'has_historical_data' => $allowancesInGrade > 0,
        ];
    }

    /**
     * معرفة مصدر تاريخ البداية (للتوضيح في التقارير)
     */
    protected function getStartDateSource(Employee $employee, int $allowancesInGrade): string
    {
        if ($allowancesInGrade > 0) {
            return 'آخر علاوة في السجل';
        }

        if ($employee->career_stage_date) {
            return 'تاريخ المرحلة الحالية';
        }

        if ($employee->job_grade_date) {
            return 'تاريخ بداية الدرجة';
        }

        return 'تاريخ التعيين';
    }
}
