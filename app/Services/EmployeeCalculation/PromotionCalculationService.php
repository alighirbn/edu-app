<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\Financial\Salary_Scale;
use App\Models\HR\PromotionHistory;
use App\Models\HR\PromotionRule;
use App\Models\HR\JobGradeRule;
use App\Models\HR\AllowanceHistory;
use App\Models\HR\JobTitleRule;  // ✅ إضافة
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use App\Services\EmployeeCalculation\LeaveService;
use App\Services\EmployeeCalculation\AbsenceService;
use App\Services\EmployeeCalculation\AccelerationService;
use App\Services\EmployeeCalculation\PromotionLimitService;

class PromotionCalculationService
{
    protected LeaveService $leaveService;
    protected AbsenceService $absenceService;
    protected AllowanceCalculationService $allowanceService;
    protected AccelerationService $accelerationService;
    protected PromotionLimitService $promotionLimitService;

    public function __construct()
    {
        $this->leaveService = new LeaveService();
        $this->absenceService = new AbsenceService();
        $this->allowanceService = new AllowanceCalculationService();
        $this->accelerationService = new AccelerationService();
        $this->promotionLimitService = new PromotionLimitService();
    }

    /**
     * ✅ حساب تاريخ استحقاق الترفيع القادم - الطريقة الصحيحة
     */
    public function calculateNextPromotionDate(Employee $employee): ?Carbon
    {
        // ✅ التحقق من وجود تسريع نشط - لا ترفيع خلال فترة التسريع
        if ($this->accelerationService->hasActiveAcceleration($employee)) {
            return null; // الموظف في فترة تسريع، لا يستحق ترفيع حتى ينتهي التسريع
        }

        // ✅ نفس قرار حساب العلاوة وقائمة المستحقين (يشمل حد الشهادة، قبل كان ناقص هنا)
        if (!$this->promotionLimitService->canBePromotedStructurally($employee)) {
            return null;
        }

        $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);

        $gradeStartDate = $this->determineGradeStartDate($employee);
        $requiredMonths = $gradeRule->required_months;

        // ✅ استخدام الدالة الجديدة: كتب الشكر المستخدمة في الدرجة + غير المستخدمة
        $appreciationService = new AppreciationService();
        $advancementMonths = $appreciationService->calculateAdvancementMonthsForPromotion(
            $employee,
            $gradeStartDate
        );

        $penaltyService = new PenaltyService();
        $delayMonths = $penaltyService->calculateDelayMonths(
            $employee,
            $gradeStartDate,
            'promotion',
            true,                           // applySeverestRule
            $employee->job_grade_id,        // فلترة بالدرجة الحالية
            null                            // بدون فلترة بالمرحلة (للترفيع)
        );

        $totalRequiredMonths = $requiredMonths
            - $advancementMonths
            + $delayMonths;

        $nextPromotionDate = $gradeStartDate->copy()->addMonths($totalRequiredMonths);

        // ✅ تمرير gradeStartDate للبحث من النقطة الصحيحة (مع فلترة بالدرجة فقط)
        $nextPromotionDate = $this->leaveService->adjustDateForLeaves(
            $nextPromotionDate,
            $employee,
            'promotion',
            $gradeStartDate,                // تمرير تاريخ البداية
            $employee->job_grade_id,        // فلترة بالدرجة الحالية
            null                            // بدون فلترة بالمرحلة (للترفيع)
        );

        // ✅ تعديل إضافي بسبب الغيابات (مع فلترة بالدرجة فقط)
        $nextPromotionDate = $this->absenceService->adjustDateForAbsences(
            $nextPromotionDate,
            $employee,
            $employee->job_grade_id,        // فلترة بالدرجة الحالية
            null                            // بدون فلترة بالمرحلة (للترفيع)
        );

        // ✅ شرط سنوات الخدمة (دبلوم مطابق بعنوان إداري): ما يترفّع قبل التعيين + 20/25 سنة
        $serviceDate = $this->promotionLimitService->serviceEligibilityDate($employee, $employee->job_grade_id - 1);
        if ($serviceDate && $nextPromotionDate->lt($serviceDate)) {
            $nextPromotionDate = $serviceDate;
        }

        return $nextPromotionDate;
    }

    public function determineGradeStartDate(Employee $employee): Carbon
    {
        // ✅ آخر ترفيع للدرجة بفترته الحالية، وإلا job_grade_date (ترفيع من فترة سابقة بنفس الدرجة ما ينحسب)
        return PromotionHistory::currentGradeEntryDate($employee)
            ?? Carbon::parse($employee->appointment_date);
    }

    /**
     * سبب الإعفاء من شرط الدورة للترفيع، أو null إذا مو معفى.
     * المصدر الوحيد للإعفاء: حملة الماجستير (9) والدكتوراه (10)، والعناوين التدريسية (فئة is_teaching).
     */
    public function trainingExemptionReason(Employee $employee): ?string
    {
        if (in_array($employee->academic_achievement_id, [9, 10])) {
            return 'معفى (حامل شهادة عليا)';
        }

        if ($this->promotionLimitService->isTeachingTitle($employee)) {
            return 'معفى (عنوان تدريسي)';
        }

        return null;
    }

    /**
     * التحقق من إكمال دورة تدريبية خلال الدرجة الحالية
     *
     * @param Employee $employee
     * @return bool
     */
    public function hasCompletedTrainingInCurrentGrade(Employee $employee): bool
    {
        if ($this->trainingExemptionReason($employee) !== null) {
            return true; // معفى من شرط الدورة
        }

        // تحديد تاريخ بداية الدرجة الحالية
        $gradeStartDate = $this->determineGradeStartDate($employee);

        // البحث عن دورة تدريبية مكتملة خلال الدرجة الحالية
        $hasTraining = $employee->completedTrainingCourses()
            ->where('employee_training_course.completion_date', '>=', $gradeStartDate)
            ->exists();

        return $hasTraining;
    }

    /**
     * ✅ التحقق من أهلية الموظف للترفيع
     *
     * محدّث ليتحقق من حدود الترفيع حسب الشهادة
     */
    public function isEligibleForPromotion(Employee $employee): bool
    {
        // ✅ الدرجة 1، حد الشهادة، قاعدة الدرجة: نفس القرار بكل مكان
        if (!$this->promotionLimitService->canBePromotedStructurally($employee)) {
            return false;
        }

        if ($this->leaveService->hasActiveAffectingLeave($employee, 'promotion')) {
            return false;
        }

        // ✅ منع الترفيع أثناء وجود غياب نشط
        if ($this->absenceService->hasActiveAbsence($employee)) {
            return false;
        }

        // ✅ التحقق من إكمال دورة تدريبية
        if (!$this->hasCompletedTrainingInCurrentGrade($employee)) {
            return false;
        }

        $nextPromotionDate = $this->calculateNextPromotionDate($employee);

        if (!$nextPromotionDate) {
            return false;
        }

        return $nextPromotionDate->lte(now());
    }

    /**
     * ✅ تحديث العنوان الوظيفي عند الترفيع (جديد)
     * 
     * @param Employee $employee
     * @param int $newJobGradeId الدرجة الجديدة
     * @return int|null معرف العنوان الوظيفي الجديد
     */
    public function updateJobTitleOnPromotion(Employee $employee, int $newJobGradeId): ?int
    {
        // 1. البحث عن قاعدة مباشرة للعنوان الوظيفي الحالي
        $nextJobTitleId = JobTitleRule::getNextJobTitle(
            $employee->job_title_id,
            $employee->job_grade_id
        );

        if ($nextJobTitleId) {
            Log::info("تحديث العنوان الوظيفي حسب القاعدة المباشرة", [
                'employee_id' => $employee->id,
                'old_job_title_id' => $employee->job_title_id,
                'new_job_title_id' => $nextJobTitleId,
            ]);
            return $nextJobTitleId;
        }

        // 2. إذا لم توجد قاعدة مباشرة، البحث حسب التصنيف
        $currentJobTitle = $employee->get_job_title;

        if ($currentJobTitle) {
            // البحث عن تصنيف العنوان الحالي
            $currentRule = JobTitleRule::where('job_title_id', $employee->job_title_id)
                ->first();

            if ($currentRule && $currentRule->job_category) {
                // البحث عن عنوان في نفس التصنيف للدرجة الجديدة
                $nextJobTitleId = JobTitleRule::getJobTitleForGrade(
                    $currentRule->job_category,
                    $newJobGradeId
                );

                if ($nextJobTitleId) {
                    Log::info("تحديث العنوان الوظيفي حسب التصنيف", [
                        'employee_id' => $employee->id,
                        'job_category' => $currentRule->job_category,
                        'new_job_title_id' => $nextJobTitleId,
                    ]);
                    return $nextJobTitleId;
                }
            }
        }

        // 3. إذا لم يتم إيجاد عنوان، نبقي العنوان كما هو
        Log::warning("لم يتم العثور على عنوان وظيفي جديد للموظف", [
            'employee_id' => $employee->id,
            'current_job_title_id' => $employee->job_title_id,
            'new_job_grade_id' => $newJobGradeId,
        ]);

        return null;
    }

    /**
     * ✅ تنفيذ الترفيع (محدّث مع تحديث العنوان الوظيفي)
     */
    public function executePromotion(
        Employee $employee,
        ?string $orderNumber = null,
        ?Carbon $orderDate = null
    ): array {
        try {
            DB::beginTransaction();

            if (!$this->isEligibleForPromotion($employee)) {
                throw new \Exception('الموظف غير مستحق للترفيع حالياً');
            }

            $oldJobGrade = $employee->job_grade_id;
            $oldCareerStage = $employee->career_stage_id;
            $oldJobTitleId = $employee->job_title_id;  // ✅ حفظ العنوان القديم
            $oldSalary = $employee->nominal_salary;

            $newJobGrade = $oldJobGrade - 1;
            $newCareerStage = 1;

            if ($newJobGrade < 1) {
                throw new \Exception('الموظف في الدرجة الأولى بالفعل');
            }

            $newSalary = $this->getSalaryFromScale($newJobGrade, $newCareerStage);

            if (!$newSalary) {
                throw new \Exception('لم يتم العثور على راتب في سلم الرواتب');
            }

            // ✅ تحديث العنوان الوظيفي
            $newJobTitleId = $this->updateJobTitleOnPromotion($employee, $newJobGrade);

            // تحديث بيانات الموظف
            $updateData = [
                'job_grade_id' => $newJobGrade,
                'career_stage_id' => $newCareerStage,
                'nominal_salary' => $newSalary,
                'job_grade_date' => now(),
                'career_stage_date' => now(),
                'carried_service_months' => 0,
            ];

            // ✅ إضافة العنوان الوظيفي الجديد إذا وُجد
            if ($newJobTitleId) {
                $updateData['job_title_id'] = $newJobTitleId;
            }

            $employee->update($updateData);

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
                'old_job_title_id' => $oldJobTitleId,      // ✅ جديد
                'new_job_title_id' => $newJobTitleId,      // ✅ جديد
                'job_title_updated' => $newJobTitleId !== null,  // ✅ جديد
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

    public function getSalaryFromScale(int $jobGradeId, int $careerStageId): ?float
    {
        $salaryScale = Salary_Scale::where('job_grade_id', $jobGradeId)
            ->where('career_stage_id', $careerStageId)
            ->first();

        return $salaryScale ? $salaryScale->salary : null;
    }

    /**
     * ✅ التحقق من اكتمال البيانات المطلوبة لحساب الترفيع
     */
    public function validateRequiredDataForPromotion(Employee $employee): array
    {
        $missingData = [];

        // التحقق من البيانات الأساسية
        if (!$employee->job_grade_id) {
            $missingData[] = 'الدرجة الوظيفية (job_grade_id)';
        }

        // التحقق من تاريخ البداية (واحد منهم على الأقل)
        if (!$employee->job_grade_date && !$employee->appointment_date) {
            $missingData[] = 'تاريخ بداية الدرجة (job_grade_date أو appointment_date)';
        }

        // التحقق من قاعدة الدرجة
        if ($employee->job_grade_id) {
            $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);
            if (!$gradeRule) {
                $missingData[] = 'قاعدة الدرجة الوظيفية في الجدول (job_grade_rules)';
            }
        }

        return [
            'is_valid' => empty($missingData),
            'missing_data' => $missingData,
        ];
    }

    /**
     * ✅ الحصول على تفاصيل حساب الترفيع (للعرض والتقارير)
     */
    public function getPromotionCalculationDetails(Employee $employee): array
    {
        // ✅ التحقق من البيانات المطلوبة أولاً
        $validation = $this->validateRequiredDataForPromotion($employee);
        if (!$validation['is_valid']) {
            return [
                'has_missing_data' => true,
                'missing_data' => $validation['missing_data'],
                'error_message' => 'لا يمكن حساب الترفيع بسبب نقص في البيانات المطلوبة',
            ];
        }

        $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);

        if (!$gradeRule) {
            return [
                'has_missing_data' => true,
                'missing_data' => ['قاعدة الدرجة الوظيفية في الجدول (job_grade_rules)'],
                'error_message' => 'لا يمكن حساب الترفيع بسبب نقص في البيانات المطلوبة',
            ];
        }

        $gradeStartDate = $this->determineGradeStartDate($employee);
        $requiredMonths = $gradeRule->required_months;

        // ✅ استخدام الدالة الجديدة: كتب الشكر المستخدمة في الدرجة + غير المستخدمة
        $appreciationService = new AppreciationService();
        $advancementMonths = $appreciationService->calculateAdvancementMonthsForPromotion(
            $employee,
            $gradeStartDate
        );

        $penaltyService = new PenaltyService();
        $delayMonths = $penaltyService->calculateDelayMonths(
            $employee,
            $gradeStartDate,
            'promotion',
            true,                           // applySeverestRule
            $employee->job_grade_id,        // فلترة بالدرجة الحالية
            null                            // بدون فلترة بالمرحلة (للترفيع)
        );

        $totalRequiredMonths = $requiredMonths - $advancementMonths + $delayMonths;

        $rawNextPromotionDate = $gradeStartDate->copy()->addMonths($totalRequiredMonths);
        // ✅ تمرير gradeStartDate للبحث من النقطة الصحيحة (مع فلترة بالدرجة فقط)
        $adjustedNextPromotionDate = $this->leaveService->adjustDateForLeaves(
            $rawNextPromotionDate,
            $employee,
            'promotion',
            $gradeStartDate,                // تمرير تاريخ البداية
            $employee->job_grade_id,        // فلترة بالدرجة الحالية
            null                            // بدون فلترة بالمرحلة (للترفيع)
        );

        $leaveExcludedMonths = max(
            0,
            $rawNextPromotionDate->diffInMonths($adjustedNextPromotionDate, false)
        );

        $monthsPassed = $gradeStartDate->diffInMonths(now());
        // ✅ إصلاح: حساب الأشهر المتبقية بشكل صحيح
        $monthsRemaining = $adjustedNextPromotionDate->isFuture()
            ? now()->diffInMonths($adjustedNextPromotionDate)
            : 0;

        // ✅ استخدام الدالة المحدثة التي تحسب العلاوات الافتراضية من التسريع
        $allowancesInGrade = $this->allowanceService->countAllowancesInCurrentGrade($employee);

        // ✅ الحصول على تفاصيل حدود الترفيع حسب الشهادة (جديد)
        $promotionLimitDetails = $this->promotionLimitService->getPromotionLimitDetails($employee);

        return [
            'has_missing_data' => false,
            'grade_start_date' => $gradeStartDate->format('Y-m-d'),
            'grade_start_date_source' => $this->getGradeStartDateSource($employee),
            'required_base_months' => $requiredMonths,
            'appreciation_credit_months' => $advancementMonths,
            'penalty_delay_months' => $delayMonths,
            'total_required_months' => $totalRequiredMonths,
            'raw_next_promotion_date' => $rawNextPromotionDate->format('Y-m-d'),
            'leave_excluded_months' => $leaveExcludedMonths,
            'months_passed' => $monthsPassed,
            'months_remaining' => $monthsRemaining,
            'next_promotion_date' => $adjustedNextPromotionDate->format('Y-m-d'),
            'allowances_completed' => $allowancesInGrade,
            'allowances_required' => $gradeRule->max_allowances,
            'allowances_remaining' => max(0, $gradeRule->max_allowances - $allowancesInGrade),
            'is_eligible' => $this->isEligibleForPromotion($employee),
            'calculation_formula' => "{$requiredMonths} - {$advancementMonths} + {$delayMonths} = {$totalRequiredMonths} شهر (قبل احتساب الإجازات)",
            // ✅ تفاصيل حدود الترفيع حسب الشهادة (جديد)
            'promotion_limit' => $promotionLimitDetails,
        ];
    }

    protected function getGradeStartDateSource(Employee $employee): string
    {
        if (PromotionHistory::lastIntoCurrentGrade($employee)) {
            return 'آخر ترفيع في السجل';
        }

        if ($employee->job_grade_date) {
            return 'تاريخ بداية الدرجة';
        }

        return 'تاريخ التعيين';
    }

    public function getRemainingYearsToPromotion(Employee $employee): float
    {
        $nextPromotionDate = $this->calculateNextPromotionDate($employee);

        if (!$nextPromotionDate) {
            return 0;
        }

        if ($nextPromotionDate->lte(now())) {
            return 0;
        }

        $remainingMonths = now()->diffInMonths($nextPromotionDate, false);

        return round($remainingMonths / 12, 1);
    }
}
