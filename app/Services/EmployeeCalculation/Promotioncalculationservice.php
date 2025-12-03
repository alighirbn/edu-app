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

use App\Services\EmployeeCalculation\LeaveService; // ✅ إضافة

class PromotionCalculationService
{
    /**
     * ✅ خدمة الإجازات
     */
    protected LeaveService $leaveService;

    public function __construct()
    {
        $this->leaveService = new LeaveService();
    }

    /**
     * ✅ حساب تاريخ استحقاق الترفيع القادم - الطريقة الصحيحة
     * 
     * يدعم حالتين:
     * 1. وجود سجل ترفيعات → استخدام آخر ترفيع
     * 2. عدم وجود سجل → استخدام job_grade_date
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

        // ✅ تحديد تاريخ بداية الدرجة الحالية
        $gradeStartDate = $this->determineGradeStartDate($employee);

        // المدة الأساسية المطلوبة للترفيع
        $requiredMonths = $gradeRule->required_months;

        // ✅ حساب القدم من كتب الشكر (مع التحقق من الاستخدام السابق)
        $appreciationService = new AppreciationService();
        $advancementMonths = $appreciationService->calculateAdvancementMonths(
            $employee,
            $gradeStartDate,
            'promotion',  // ✅ نوع الاستخدام
            true          // ✅ التحقق من الاستخدام السابق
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

        // ✅ حساب تاريخ الاستحقاق (قبل احتساب الإجازات)
        $nextPromotionDate = $gradeStartDate->copy()->addMonths($totalRequiredMonths);

        // ✅ تعديل تاريخ الاستحقاق بسبب الإجازات المؤثرة على الترفيع
        // مثال: سنة إجازة بدون راتب تؤثر على الترفيع → يتأخر التاريخ سنة تقريباً
        $nextPromotionDate = $this->leaveService->adjustDateForLeaves(
            $nextPromotionDate,
            $employee,
            'promotion'
        );

        return $nextPromotionDate;
    }

    /**
     * ✅ تحديد تاريخ بداية الدرجة الحالية
     * 
     * الأولوية:
     * 1. آخر ترفيع للدرجة الحالية
     * 2. تاريخ بداية الدرجة (job_grade_date)
     * 3. تاريخ التعيين (hiring_date)
     */
    protected function determineGradeStartDate(Employee $employee): Carbon
    {
        // الحالة 1: البحث عن آخر ترفيع للدرجة الحالية
        $lastPromotion = PromotionHistory::where('employee_id', $employee->id)
            ->where('to_job_grade', $employee->job_grade_id)
            ->orderBy('promotion_date', 'desc')
            ->first();

        if ($lastPromotion) {
            return Carbon::parse($lastPromotion->promotion_date);
        }

        // الحالة 2: استخدام job_grade_date
        if ($employee->job_grade_date) {
            return Carbon::parse($employee->job_grade_date);
        }

        // الحالة 3: الملاذ الأخير - تاريخ التعيين
        return Carbon::parse($employee->hiring_date);
    }

    /**
     * ✅ التحقق من أهلية الموظف للترفيع
     */
    public function isEligibleForPromotion(Employee $employee): bool
    {
        if ($employee->job_grade_id <= 1) {
            return false;
        }

        $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);

        if (!$gradeRule) {
            return false;
        }

        if (!$gradeRule->can_promote) {
            return false;
        }

        // ✅ منع الترفيع إذا عنده إجازة فعّالة تؤثر على الترفيع
        if ($this->leaveService->hasActiveAffectingLeave($employee, 'promotion')) {
            // Log::info('الموظف لديه إجازة مؤثرة فعّالة، غير مستحق للترفيع', ['id' => $employee->id]);
            return false;
        }

        $nextPromotionDate = $this->calculateNextPromotionDate($employee);

        if (!$nextPromotionDate) {
            return false;
        }

        return $nextPromotionDate->lte(now());
    }

    /**
     * ✅ تنفيذ الترفيع (للاستخدام الفردي - غير موصى به)
     * ⚠️ يُفضل استخدام AdministrativeOrderService بدلاً من هذه الدالة
     */
    public function executePromotion(
        Employee $employee,
        ?string $orderNumber = null,
        ?Carbon $orderDate = null
    ): array {
        try {
            DB::beginTransaction();

            // التحقق من الأهلية
            if (!$this->isEligibleForPromotion($employee)) {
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
                'job_grade_date' => now(),
                'career_stage_date' => now(),
                'carried_service_months' => 0, // تصفير الفترة المدورة (درجة جديدة)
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
                'order_number' => $orderNumber,
                'order_date' => $orderDate,
                'notes' => 'ترفيع دوري',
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

        $gradeStartDate = $this->determineGradeStartDate($employee);

        $requiredMonths = $gradeRule->required_months;

        $appreciationService = new AppreciationService();
        $advancementMonths = $appreciationService->calculateAdvancementMonths(
            $employee,
            $gradeStartDate,
            'promotion',  // ✅ نوع الاستخدام
            true          // ✅ التحقق من الاستخدام السابق
        );

        $academicMonths = $employee->academic_credit_months ?? 0;
        $carriedMonths = $employee->carried_service_months ?? 0;

        $penaltyService = new PenaltyService();
        $delayMonths = $penaltyService->calculateDelayMonths($employee, $gradeStartDate, 'promotion');

        $totalRequiredMonths = $requiredMonths - $advancementMonths - $academicMonths - $carriedMonths + $delayMonths;

        // التاريخ النظري قبل احتساب الإجازات
        $rawNextPromotionDate = $gradeStartDate->copy()->addMonths($totalRequiredMonths);

        // ✅ تطبيق تأثير الإجازات المؤثرة على الترفيع
        $adjustedNextPromotionDate = $this->leaveService->adjustDateForLeaves(
            $rawNextPromotionDate,
            $employee,
            'promotion'
        );

        // كم شهر تقريباً أضافته الإجازات؟
        $leaveExcludedMonths = max(
            0,
            $rawNextPromotionDate->diffInMonths($adjustedNextPromotionDate, false)
        );

        $monthsPassed = $gradeStartDate->diffInMonths(now());
        $monthsRemaining = max(0, $adjustedNextPromotionDate->diffInMonths(now(), false));

        $allowancesInGrade = AllowanceHistory::where('employee_id', $employee->id)
            ->where('job_grade_id', $employee->job_grade_id)
            ->count();

        return [
            'grade_start_date' => $gradeStartDate->format('Y-m-d'),
            'grade_start_date_source' => $this->getGradeStartDateSource($employee),
            'required_base_months' => $requiredMonths,
            'appreciation_credit_months' => $advancementMonths,
            'academic_credit_months' => $academicMonths,
            'carried_service_months' => $carriedMonths,
            'penalty_delay_months' => $delayMonths,
            'total_required_months' => $totalRequiredMonths,
            'raw_next_promotion_date' => $rawNextPromotionDate->format('Y-m-d'),   // قبل الإجازات
            'leave_excluded_months' => $leaveExcludedMonths,                       // من الإجازات
            'months_passed' => $monthsPassed,
            'months_remaining' => $monthsRemaining,
            'next_promotion_date' => $adjustedNextPromotionDate->format('Y-m-d'),  // بعد الإجازات
            'allowances_completed' => $allowancesInGrade,
            'allowances_required' => $gradeRule->max_allowances,
            'allowances_remaining' => max(0, $gradeRule->max_allowances - $allowancesInGrade),
            'is_eligible' => $this->isEligibleForPromotion($employee),
            'calculation_formula' => "{$requiredMonths} - {$advancementMonths} - {$academicMonths} - {$carriedMonths} + {$delayMonths} = {$totalRequiredMonths} شهر (قبل احتساب الإجازات)",
        ];
    }

    /**
     * معرفة مصدر تاريخ بداية الدرجة (للتوضيح في التقارير)
     */
    protected function getGradeStartDateSource(Employee $employee): string
    {
        $lastPromotion = PromotionHistory::where('employee_id', $employee->id)
            ->where('to_job_grade', $employee->job_grade_id)
            ->orderBy('promotion_date', 'desc')
            ->first();

        if ($lastPromotion) {
            return 'آخر ترفيع في السجل';
        }

        if ($employee->job_grade_date) {
            return 'تاريخ بداية الدرجة';
        }

        return 'تاريخ التعيين';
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
