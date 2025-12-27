<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\Financial\Salary_Scale;
use App\Models\HR\AllowanceHistory;
use App\Models\HR\JobGradeRule;
use App\Models\HR\JobTitleRule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use App\Services\EmployeeCalculation\LeaveService;
use App\Services\EmployeeCalculation\AbsenceService;
use App\Services\EmployeeCalculation\AccelerationService;
use App\Services\EmployeeCalculation\PromotionLimitService;

class AllowanceCalculationService
{
    /**
     * ✅ خدمة الإجازات
     */
    protected LeaveService $leaveService;

    /**
     * ✅ خدمة الغيابات
     */
    protected AbsenceService $absenceService;

    /**
     * ✅ خدمة التسريع
     */
    protected AccelerationService $accelerationService;

    /**
     * ✅ خدمة حدود الترفيع
     */
    protected PromotionLimitService $promotionLimitService;

    public function __construct()
    {
        $this->leaveService = new LeaveService();
        $this->absenceService = new AbsenceService();
        $this->accelerationService = new AccelerationService();
        $this->promotionLimitService = new PromotionLimitService();
    }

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
        // ✅ التحقق من وجود تسريع نشط - لا علاوة خلال فترة التسريع
        if ($this->accelerationService->hasActiveAcceleration($employee)) {
            return null; // الموظف في فترة تسريع، لا يستحق علاوة حتى ينتهي التسريع
        }

        // ✅ التحقق من الوصول للحد الأقصى (عند استخدام higher_grade)
        if ($this->hasReachedMaxSalaryForGrade($employee)) {
            return null; // وصل للحد الأقصى، لا علاوات جديدة
        }

        // الحصول على قاعدة الدرجة الحالية
        $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);

        if (!$gradeRule) {
            return null;
        }

        // حساب عدد العلاوات في الدرجة الحالية
        $allowancesInGrade = $this->countAllowancesInCurrentGrade($employee);

        // ✅ الحصول على الإعدادات من config
        $maxCareerStage = config('hr.allowances.max_career_stage', 11);
        $allowAfterMaxGrade = config('hr.allowances.allow_after_max_grade', true);
        $absoluteMaxStage = config('hr.allowances.absolute_max_career_stage', null);

        // ✅ التحقق من عدد العلاوات (سواء من السجل أو ضمنية)
        if ($allowancesInGrade >= $gradeRule->max_allowances) {
            // ✅ التحقق: هل يمكن الترفيع؟
            $canPromote = $this->canEmployeeBePromoted($employee);

            if ($canPromote) {
                // ✅ حساب تاريخ الترفيع القادم
                $promotionService = new PromotionCalculationService();
                $nextPromotionDate = $promotionService->calculateNextPromotionDate($employee);

                if ($nextPromotionDate) {
                    // ✅ حساب المدة المتبقية للترفيع بالأشهر
                    $monthsUntilPromotion = now()->diffInMonths($nextPromotionDate, false);

                    // ✅ الحد الأدنى للأشهر المتبقية قبل منع العلاوات (افتراضياً 12 شهر)
                    $minMonthsBeforePromotion = config('hr.allowances.min_months_before_promotion_to_stop_allowances', 12);

                    // ✅ إذا كان الترفيع بعيداً ويسمح بعلاوات بعد الحد الأقصى
                    if ($monthsUntilPromotion >= $minMonthsBeforePromotion && $allowAfterMaxGrade) {
                        // ✅ السماح بعلاوات إضافية حتى موعد الترفيع
                        // نستمر في حساب العلاوة
                    } else {
                        // الترفيع قريب (خلال أقل من الحد الأدنى) → لا علاوة، يحتاج ترفيع
                        return null;
                    }
                } else {
                    // لا يوجد تاريخ ترفيع محدد → لا علاوة
                    return null;
                }
            } elseif ($allowAfterMaxGrade) {
                // ✅ لا يمكن ترفيعه (آخر درجة) لكن يسمح بالعلاوة
                // نستمر في حساب العلاوة
            } else {
                // لا يمكن ترفيعه ولا يسمح بالعلاوة
                return null;
            }
        }

        if ($allowancesInGrade == 0) {
            // لا يوجد سجل تاريخي - التحقق بناءً على المرحلة الحالية

            // ✅ التحقق من الحد الأقصى المطلق
            if ($absoluteMaxStage !== null && $employee->career_stage_id >= $absoluteMaxStage) {
                return null;
            }

            // ✅ التحقق من وصوله للحد الأقصى للعلاوات في الدرجة
            // المرحلة الحالية = 1 + عدد العلاوات (مثال: مرحلة 5 = 1 + 4 علاوات)
            $implicitAllowances = max(0, $employee->career_stage_id - 1);

            if ($implicitAllowances >= $gradeRule->max_allowances) {
                $canPromote = $this->canEmployeeBePromoted($employee);

                if ($canPromote) {
                    // ✅ حساب تاريخ الترفيع القادم
                    $promotionService = new PromotionCalculationService();
                    $nextPromotionDate = $promotionService->calculateNextPromotionDate($employee);

                    if ($nextPromotionDate) {
                        $monthsUntilPromotion = now()->diffInMonths($nextPromotionDate, false);
                        $minMonthsBeforePromotion = config('hr.allowances.min_months_before_promotion_to_stop_allowances', 12);

                        // ✅ إذا كان الترفيع بعيداً ويسمح بعلاوات بعد الحد الأقصى
                        if ($monthsUntilPromotion >= $minMonthsBeforePromotion && $allowAfterMaxGrade) {
                            // ✅ السماح بعلاوات إضافية حتى موعد الترفيع
                            // نستمر في حساب العلاوة
                        } else {
                            // الترفيع قريب → لا علاوة، يحتاج ترفيع
                            return null;
                        }
                    } else {
                        // لا يوجد تاريخ ترفيع محدد → لا علاوة
                        return null;
                    }
                } elseif (!$allowAfterMaxGrade) {
                    // لا يمكن ترفيعه ولا يسمح بالعلاوة بعد آخر درجة
                    return null;
                }
                // ✅ else: يستمر في الحصول على علاوة (آخر درجة)
            }

            // ✅ التحقق الإضافي: إذا كان في المرحلة القصوى العامة
            if ($employee->career_stage_id >= $maxCareerStage) {
                $canPromote = $this->canEmployeeBePromoted($employee);

                if ($canPromote) {
                    // ✅ حساب تاريخ الترفيع القادم
                    $promotionService = new PromotionCalculationService();
                    $nextPromotionDate = $promotionService->calculateNextPromotionDate($employee);

                    if ($nextPromotionDate) {
                        $monthsUntilPromotion = now()->diffInMonths($nextPromotionDate, false);
                        $minMonthsBeforePromotion = config('hr.allowances.min_months_before_promotion_to_stop_allowances', 12);

                        // ✅ إذا كان الترفيع بعيداً ويسمح بعلاوات بعد الحد الأقصى
                        if ($monthsUntilPromotion >= $minMonthsBeforePromotion && $allowAfterMaxGrade) {
                            // ✅ السماح بعلاوات إضافية حتى موعد الترفيع
                            // نستمر في حساب العلاوة
                        } else {
                            // الترفيع قريب → لا علاوة
                            return null;
                        }
                    } else {
                        // لا يوجد تاريخ ترفيع محدد → لا علاوة
                        return null;
                    }
                } elseif (!$allowAfterMaxGrade) {
                    return null;
                }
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

        // حساب التأخير من العقوبات (مع فلترة بالدرجة والمرحلة الحالية)
        $penaltyService = new PenaltyService();
        $delayMonths = $penaltyService->calculateDelayMonths(
            $employee,
            $startDate,
            'allowance',
            true,                           // applySeverestRule
            $employee->job_grade_id,        // فلترة بالدرجة الحالية
            $employee->career_stage_id      // فلترة بالمرحلة الحالية
        );

        // ✅ المعادلة الصحيحة
        $totalMonths = $baseMonths - $advancementMonths + $delayMonths;

        // ✅ حساب تاريخ الاستحقاق (قبل احتساب الإجازات)
        $nextAllowanceDate = $startDate->copy()->addMonths($totalMonths);

        // ✅ تعديل تاريخ الاستحقاق بسبب الإجازات المؤثرة على العلاوة
        // مثال: سنة إجازة بدون راتب → يتأخر التاريخ سنة تقريباً
        // ✅ تمرير startDate للبحث من النقطة الصحيحة + فلترة بالدرجة والمرحلة
        $nextAllowanceDate = $this->leaveService->adjustDateForLeaves(
            $nextAllowanceDate,
            $employee,
            'allowance',
            $startDate,                     // ✅ تمرير تاريخ البداية
            $employee->job_grade_id,        // فلترة بالدرجة الحالية
            $employee->career_stage_id      // فلترة بالمرحلة الحالية
        );

        // ✅ تعديل إضافي بسبب الغيابات (مع فلترة بالدرجة والمرحلة الحالية)
        // مثال: 30 يوم غياب → يتأخر التاريخ شهراً
        $nextAllowanceDate = $this->absenceService->adjustDateForAbsences(
            $nextAllowanceDate,
            $employee,
            $employee->job_grade_id,        // فلترة بالدرجة الحالية
            $employee->career_stage_id      // فلترة بالمرحلة الحالية
        );

        return $nextAllowanceDate;
    }

    /**
     * ✅ تحديد نقطة البداية لحساب العلاوة (محدّث)
     *
     * الأولوية:
     * 1. آخر علاوة في السجل التاريخي (من allowance_date وليس effective_date)
     * 2. تاريخ المرحلة الحالية (career_stage_date)
     * 3. تاريخ بداية الدرجة (job_grade_date)
     * 4. تاريخ التعيين (appointment_date)
     */
    protected function determineStartDateForAllowance(Employee $employee, int $allowancesInGrade): Carbon
    {
        // الحالة 1: يوجد سجل تاريخي للعلاوات
        if ($allowancesInGrade > 0) {
            $lastAllowance = AllowanceHistory::where('employee_id', $employee->id)
                ->where('job_grade_id', $employee->job_grade_id)
                ->orderBy('allowance_date', 'desc') // ✅ تاريخ الاستحقاق وليس التنفيذ
                ->first();

            if ($lastAllowance) {
                return Carbon::parse($lastAllowance->allowance_date); // ✅ تاريخ الاستحقاق
            }
        }

        // الحالة 2: لا يوجد سجل تاريخي - استخدام تاريخ المرحلة
        if ($employee->career_stage_date) {
            return Carbon::parse($employee->career_stage_date);
        }

        // الحالة 3: استخدام تاريخ بداية الدرجة
        if ($employee->job_grade_date) {
            return Carbon::parse($employee->job_grade_date);
        }

        // الحالة 4: الملاذ الأخير - تاريخ التعيين
        return Carbon::parse($employee->appointment_date);
    }

    /**
     * ✅ عد العلاوات في الدرجة الحالية (محدّث - يحسب العلاوات الافتراضية من التسريع)
     *
     * العلاوات الفعلية = العلاوات من السجل + العلاوات الافتراضية
     * العلاوات الافتراضية = المرحلة التي بدأ بها - 1
     *
     * مثال:
     * - موظف انتهى التسريع في المرحلة 3
     * - عدد العلاوات من السجل = 5
     * - بدأ من المرحلة 3 (بسبب التسريع)
     * - العلاوات الافتراضية = 3 - 1 = 2
     * - المجموع = 5 + 2 = 7
     */
    public function countAllowancesInCurrentGrade(Employee $employee): int
    {
        // عد العلاوات من السجل
        $allowancesFromHistory = AllowanceHistory::where('employee_id', $employee->id)
            ->where('job_grade_id', $employee->job_grade_id)
            ->count();

        // معرفة المرحلة التي بدأ بها في الدرجة الحالية
        $startingStage = $this->getStartingStageInCurrentGrade($employee);

        // العلاوات "الافتراضية" من القفز المباشر (تسريع أو تعيين)
        $implicitAllowances = max(0, $startingStage - 1);

        // المجموع الفعلي
        return $allowancesFromHistory + $implicitAllowances;
    }

    /**
     * ✅ الحصول على المرحلة التي بدأ بها الموظف في الدرجة الحالية (محدّث)
     *
     * يأخذ بعين الاعتبار:
     * 1. آخر ترفيع إلى الدرجة الحالية
     * 2. الفرق الزمني بين job_grade_date و career_stage_date (للبيانات المستوردة)
     * 3. التسريع (بداية من مرحلة متقدمة)
     *
     * @param Employee $employee
     * @return int المرحلة التي بدأ بها (1-11)
     */
    public function getStartingStageInCurrentGrade(Employee $employee): int
    {
        // 1. البحث عن آخر ترفيع للدرجة الحالية
        $lastPromotion = \App\Models\HR\PromotionHistory::where('employee_id', $employee->id)
            ->where('to_job_grade', $employee->job_grade_id)
            ->orderBy('promotion_date', 'desc')
            ->first();

        if ($lastPromotion) {
            // وجد ترفيع - استخدام المرحلة التي ترفع إليها
            return $lastPromotion->to_career_stage;
        }

        // 2. لا يوجد ترفيع - حساب المرحلة البدائية من العلاوات
        $allowanceCount = AllowanceHistory::where('employee_id', $employee->id)
            ->where('job_grade_id', $employee->job_grade_id)
            ->count();

        if ($allowanceCount > 0) {
            // حصل على علاوات - يعني بدأ من مرحلة أدنى
            return max(1, $employee->career_stage_id - $allowanceCount);
        }

        // 3. ✅ لا يوجد سجل تاريخي - استخدام الفرق الزمني (للبيانات المستوردة)
        if ($employee->job_grade_date && $employee->career_stage_date) {
            $jobGradeDate = Carbon::parse($employee->job_grade_date);
            $careerStageDate = Carbon::parse($employee->career_stage_date);

            // الفرق بالأشهر
            $monthsDiff = $jobGradeDate->diffInMonths($careerStageDate);

            // ✅ إذا الفرق أقل من 6 أشهر → دخل الدرجة والمرحلة معاً (تسكين)
            if ($monthsDiff <= 6) {
                return $employee->career_stage_id;
            }

            // ✅ إذا الفرق أكبر → نحسب عدد العلاوات من الفرق الزمني
            $estimatedYears = floor($monthsDiff / 12);
            $estimatedAllowances = min(
                $estimatedYears,
                $employee->career_stage_id - 1 // لا يمكن أكثر من المرحلة - 1
            );

            // المرحلة البدائية = المرحلة الحالية - عدد العلاوات
            return max(1, $employee->career_stage_id - $estimatedAllowances);
        }

        // 4. الملاذ الأخير: افتراض بداية من المرحلة الحالية (للموظفين الجدد)
        return $employee->career_stage_id;
    }

    /**
     * ✅ التحقق من أهلية الموظف للعلاوة - الطريقة الصحيحة
     *
     * المنطق الصحيح:
     * 1. احسب تاريخ الاستحقاق (مع احتساب القدم والتأخير + الإجازات)
     * 2. إذا تاريخ الاستحقاق <= اليوم → مستحق
     * 3. أثناء وجود إجازة مؤثرة فعّالة → غير مستحق حتى لو التاريخ وصل
     * 4. ✅ إذا وصل للحد الأقصى ولا يمكن ترفيعه → يستمر بالعلاوات (حسب الإعدادات)
     */
    public function isEligibleForAllowance(Employee $employee): bool
    {
        // الحصول على قاعدة الدرجة
        $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);

        if (!$gradeRule) {
            return false;
        }

        // ✅ الحصول على الإعدادات من config
        $allowAfterMaxGrade = config('hr.allowances.allow_after_max_grade', true);
        $absoluteMaxStage = config('hr.allowances.absolute_max_career_stage', null);

        // ✅ التحقق من الحد الأقصى المطلق (إذا كان محدداً)
        if ($absoluteMaxStage !== null && $employee->career_stage_id >= $absoluteMaxStage) {
            return false;
        }

        // التحقق من عدد العلاوات
        $allowancesInGrade = $this->countAllowancesInCurrentGrade($employee);
        if ($allowancesInGrade >= $gradeRule->max_allowances) {
            // ✅ وصل للحد الأقصى - نتحقق من إمكانية الترفيع
            $canPromote = $this->canEmployeeBePromoted($employee);

            if ($canPromote) {
                // يمكن ترفيعه → لا علاوة، يحتاج ترفيع أولاً
                return false;
            } elseif (!$allowAfterMaxGrade) {
                // لا يمكن ترفيعه ولا يسمح بالعلاوة بعد آخر درجة
                return false;
            }
            // ✅ else: لا يمكن ترفيعه ويسمح بالعلاوة → نستمر
        }

        // ✅ منع العلاوة أثناء وجود إجازة فعّالة تؤثر على العلاوة
        if ($this->leaveService->hasActiveAffectingLeave($employee, 'allowance')) {
            // Log::info('الموظف لديه إجازة مؤثرة فعّالة، غير مستحق للعلاوة', ['id' => $employee->id]);
            return false;
        }

        // ✅ منع العلاوة أثناء وجود غياب نشط
        if ($this->absenceService->hasActiveAbsence($employee)) {
            return false;
        }

        // ✅ حساب تاريخ الاستحقاق (مع احتساب الإجازات والغيابات)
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

            // ✅ الحصول على الإعدادات
            $maxCareerStage = config('hr.allowances.max_career_stage', 11);
            $allowAfterMaxGrade = config('hr.allowances.allow_after_max_grade', true);
            $behaviorAfterMax = config('hr.allowances.behavior_after_max_stage', 'continue');
            $absoluteMaxStage = config('hr.allowances.absolute_max_career_stage', null);

            // المرحلة القديمة
            $oldCareerStage = $employee->career_stage_id;

            // الراتب القديم من سلم الرواتب
            $oldSalary = Salary_Scale::where('job_grade_id', $employee->job_grade_id)
                ->where('career_stage_id', $oldCareerStage)
                ->value('salary') ?? 0;

            // ✅ إذا لم نجد الراتب القديم، نحاول من آخر مرحلة متاحة
            if ($oldSalary == 0 && $oldCareerStage > $maxCareerStage) {
                $oldSalary = Salary_Scale::where('job_grade_id', $employee->job_grade_id)
                    ->where('career_stage_id', $maxCareerStage)
                    ->value('salary') ?? 0;
            }

            // المرحلة الجديدة
            $newCareerStage = $oldCareerStage + 1;

            // ✅ التحقق من الحد الأقصى المطلق
            if ($absoluteMaxStage !== null && $newCareerStage > $absoluteMaxStage) {
                throw new \Exception('الموظف وصل للحد الأقصى المطلق للمراحل (' . $absoluteMaxStage . ')');
            }

            // ✅ التحقق من تجاوز المرحلة 11
            if ($newCareerStage > $maxCareerStage) {
                $canPromote = $this->canEmployeeBePromoted($employee);

                if ($canPromote) {
                    throw new \Exception('الموظف وصل للمرحلة الأخيرة ويجب ترفيعه');
                }

                if (!$allowAfterMaxGrade) {
                    throw new \Exception('الموظف وصل للمرحلة الأخيرة في الدرجة');
                }

                // ✅ السماح بالمرحلة الجديدة حسب الإعدادات
                if ($behaviorAfterMax === 'stop') {
                    throw new \Exception('الموظف وصل للمرحلة الأخيرة ولا يسمح بعلاوات إضافية');
                }
            }

            // ✅ حساب الراتب الجديد (مع تمرير الموظف لاستخدام مسار العلاوات الجديد)
            $newSalary = $this->calculateNewSalary($employee->job_grade_id, $newCareerStage, $oldSalary, $employee);

            if ($newSalary == 0) {
                throw new \Exception('لم يتم العثور على راتب في سلم الرواتب.');
            }

            // تحديث بيانات الموظف
            $employee->update([
                'career_stage_id' => $newCareerStage,
                'nominal_salary'  => $newSalary,
                'career_stage_date' => now(),
            ]);

            // تسجيل التاريخ في السجل
            AllowanceHistory::create([
                'employee_id'        => $employee->id,
                'from_career_stage'  => $oldCareerStage,
                'to_career_stage'    => $newCareerStage,
                'job_grade_id'       => $employee->job_grade_id,
                'old_salary'         => $oldSalary,
                'new_salary'         => $newSalary,
                'allowance_date'     => now(),
                'effective_date'     => now(),
                'notes'              => $newCareerStage > $maxCareerStage
                    ? 'علاوة سنوية (مرحلة إضافية - آخر درجة)'
                    : 'علاوة سنوية',
            ]);

            // إعادة حساب تاريخ العلاوة القادمة
            $recalculationService = new EmployeeRecalculationService();
            $recalculationService->recalculateSingleEmployee($employee->id);

            DB::commit();

            return [
                'success'      => true,
                'message'      => 'تم منح العلاوة بنجاح',
                'old_stage'    => $oldCareerStage,
                'new_stage'    => $newCareerStage,
                'old_salary'   => $oldSalary,
                'new_salary'   => $newSalary,
                'is_extended_stage' => $newCareerStage > $maxCareerStage,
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
     * ✅ حساب الراتب الجديد للمرحلة المحددة
     *
     * محدّث ليستخدم مسار العلاوات حسب الشهادة
     *
     * المنطق:
     * 1. إذا كانت المرحلة موجودة في سلم الرواتب → نستخدمها مباشرة
     * 2. إذا كانت المرحلة أعلى من الحد (مثلاً 12، 13، ...) → نحسب من مسار العلاوات
     *
     * @param int $jobGradeId الدرجة الوظيفية
     * @param int $newCareerStage المرحلة الجديدة
     * @param float $currentSalary الراتب الحالي (للمراحل الإضافية)
     * @param Employee|null $employee الموظف (اختياري - لاستخدام مسار العلاوات الجديد)
     * @return float
     */
    protected function calculateNewSalary(int $jobGradeId, int $newCareerStage, float $currentSalary, ?Employee $employee = null): float
    {
        $maxCareerStage = config('hr.allowances.max_career_stage', 11);

        // الحالة 1: المرحلة موجودة في سلم الرواتب
        $salaryFromScale = $this->getSalaryFromScale($jobGradeId, $newCareerStage);
        if ($salaryFromScale !== null) {
            return $salaryFromScale;
        }

        // الحالة 2: المرحلة أعلى من الحد الأقصى (12، 13، ...)

        // ✅ التحقق من وجود مسار علاوات خاص حسب الشهادة (جديد)
        if ($employee !== null) {
            $allowancePath = $this->promotionLimitService->getAllowancePathAfterLimit($employee);

            if ($allowancePath !== null) {
                // استخدام المسار الخاص بالشهادة
                return $this->calculateSalaryFromAllowancePath($employee, $currentSalary);
            }
        }

        // ✅ المنطق الافتراضي (للموظفين بدون مسار خاص)
        $calculationMethod = config('hr.allowances.allowance_calculation_method', 'higher_grade');

        // تحديد الدرجة المستخدمة للحساب
        $gradeIdForCalculation = $jobGradeId;
        $higherGradeId = null;

        if ($calculationMethod === 'higher_grade') {
            // استخدام الدرجة الأعلى (job_grade_id - 1)
            $higherGradeId = $jobGradeId - 1;

            if ($higherGradeId >= 1) {
                $gradeIdForCalculation = $higherGradeId;
            } else {
                // إذا كان في الدرجة 1، يستخدم نفس الدرجة (fallback تلقائي)
                $higherGradeId = null;
            }
        }
        // إذا كان 'same_grade'، يبقى $gradeIdForCalculation = $jobGradeId

        // حساب مقدار العلاوة من الدرجة المحددة
        $lastStageSalary = $this->getSalaryFromScale($gradeIdForCalculation, $maxCareerStage);
        $prevStageSalary = $this->getSalaryFromScale($gradeIdForCalculation, $maxCareerStage - 1);

        if ($lastStageSalary && $prevStageSalary) {
            // قيمة العلاوة = الفرق بين المرحلة 11 والمرحلة 10
            $allowanceAmount = $lastStageSalary - $prevStageSalary;

            // الراتب الجديد = الراتب الحالي + قيمة العلاوة
            $newSalary = $currentSalary + $allowanceAmount;

            // ✅ قاعدة مهمة: عند استخدام higher_grade
            // الراتب لا يتجاوز المرحلة 11 في الدرجة الأعلى
            if ($calculationMethod === 'higher_grade' && $higherGradeId !== null) {
                $maxAllowedSalary = $this->getSalaryFromScale($higherGradeId, $maxCareerStage);

                if ($maxAllowedSalary && $newSalary > $maxAllowedSalary) {
                    // لا يتجاوز الحد الأقصى (المرحلة 11 في الدرجة الأعلى)
                    return $maxAllowedSalary;
                }
            }

            return $newSalary;
        }

        // إذا لم نتمكن من حساب الفرق، نستخدم الراتب الحالي + قيمة افتراضية من JobGradeRule
        $gradeRule = JobGradeRule::forGrade($jobGradeId);
        if ($gradeRule && $gradeRule->allowance_amount > 0) {
            return $currentSalary + $gradeRule->allowance_amount;
        }

        // الملاذ الأخير: نرجع الراتب الحالي بدون تغيير (لن يحدث عملياً)
        return $currentSalary;
    }

    /**
     * ✅ حساب الراتب الجديد من مسار العلاوات (جديد)
     *
     * يستخدم مسار العلاوات المحدد حسب الشهادة لحساب الراتب الجديد
     *
     * @param Employee $employee
     * @param float $currentSalary
     * @return float
     */
    protected function calculateSalaryFromAllowancePath(Employee $employee, float $currentSalary): float
    {
        // الحصول على الدرجة المناسبة لحساب العلاوة
        $sourceGrade = $this->promotionLimitService->getAllowanceSourceGrade($employee, $currentSalary);

        // حساب قيمة العلاوة من الدرجة المحددة
        $allowanceAmount = $this->promotionLimitService->calculateAllowanceAmount($sourceGrade);

        if ($allowanceAmount <= 0) {
            // fallback: استخدام الدرجة الأعلى
            $allowanceAmount = $this->promotionLimitService->calculateAllowanceAmount(max(1, $sourceGrade - 1));
        }

        $newSalary = $currentSalary + $allowanceAmount;

        // ✅ التحقق من الحد الأقصى المطلق
        $absoluteMaxSalary = $this->promotionLimitService->getAbsoluteMaxSalary($employee);

        if ($absoluteMaxSalary !== null && $newSalary > $absoluteMaxSalary) {
            return $absoluteMaxSalary;
        }

        return $newSalary;
    }

    /**
     * حساب عدد العلاوات المتبقية في الدرجة
     *
     * ✅ يُرجع -1 إذا كانت العلاوات غير محدودة (آخر درجة)
     */
    public function getRemainingAllowances(Employee $employee): int
    {
        $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);

        if (!$gradeRule) {
            return 0;
        }

        $currentAllowances = $this->countAllowancesInCurrentGrade($employee);
        $remaining = max(0, $gradeRule->max_allowances - $currentAllowances);

        // ✅ إذا وصل للحد الأقصى، نتحقق من إمكانية الترفيع
        if ($remaining === 0) {
            $allowAfterMaxGrade = config('hr.allowances.allow_after_max_grade', true);
            $canPromote = $this->canEmployeeBePromoted($employee);

            if (!$canPromote && $allowAfterMaxGrade) {
                // ✅ لا يمكن ترفيعه ويسمح بالعلاوة → علاوات غير محدودة
                return -1; // -1 تعني غير محدود
            }
        }

        return $remaining;
    }

    /**
     * ✅ التحقق من اكتمال البيانات المطلوبة لحساب العلاوة
     */
    public function validateRequiredDataForAllowance(Employee $employee): array
    {
        $missingData = [];

        // التحقق من البيانات الأساسية
        if (!$employee->job_grade_id) {
            $missingData[] = 'الدرجة الوظيفية (job_grade_id)';
        }

        if (!$employee->career_stage_id) {
            $missingData[] = 'المرحلة الحالية (career_stage_id)';
        }

        // التحقق من تاريخ البداية (واحد منهم على الأقل)
        if (!$employee->career_stage_date && !$employee->job_grade_date && !$employee->appointment_date) {
            $missingData[] = 'تاريخ البداية (career_stage_date أو job_grade_date أو appointment_date)';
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
     * ✅ الحصول على تفاصيل حساب العلاوة (للعرض والتقارير)
     */
    public function getAllowanceCalculationDetails(Employee $employee): array
    {
        // ✅ التحقق من البيانات المطلوبة أولاً
        $validation = $this->validateRequiredDataForAllowance($employee);
        if (!$validation['is_valid']) {
            return [
                'has_missing_data' => true,
                'missing_data' => $validation['missing_data'],
                'error_message' => 'لا يمكن حساب العلاوة بسبب نقص في البيانات المطلوبة',
            ];
        }

        // ✅ التحقق أولاً من إمكانية حساب العلاوة
        $nextAllowanceDate = $this->calculateNextAllowanceDate($employee);

        // ✅ إذا كانت null، معناه لا يستحق علاوة (ربما يحتاج ترفيع أو وصل للحد الأقصى)
        if ($nextAllowanceDate === null) {
            // ✅ التحقق من السبب
            $canPromote = $this->canEmployeeBePromoted($employee);
            $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);
            $allowancesInGrade = $this->countAllowancesInCurrentGrade($employee);

            if ($allowancesInGrade >= ($gradeRule->max_allowances ?? 0)) {
                if ($canPromote) {
                    return [
                        'has_missing_data' => false,
                        'requires_promotion' => true,
                        'message' => 'الموظف وصل للحد الأقصى من العلاوات ويحتاج للترفيع',
                        'next_allowance_date' => null,
                        'months_remaining' => null,
                    ];
                } else {
                    // في آخر درجة - قد يكون له علاوات إضافية حسب الإعدادات
                    $allowAfterMaxGrade = config('hr.allowances.allow_after_max_grade', true);
                    if (!$allowAfterMaxGrade || $this->hasReachedMaxSalaryForGrade($employee)) {
                        return [
                            'has_missing_data' => false,
                            'reached_maximum' => true,
                            'message' => 'الموظف وصل للحد الأقصى (آخر درجة)',
                            'next_allowance_date' => null,
                            'months_remaining' => null,
                        ];
                    }
                }
            }

            // حالات أخرى (تسريع، وصول للحد الأقصى من الراتب، إلخ)
            return [
                'has_missing_data' => false,
                'no_allowance_available' => true,
                'message' => 'لا توجد علاوة متاحة حالياً',
                'next_allowance_date' => null,
                'months_remaining' => null,
            ];
        }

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
        $delayMonths = $penaltyService->calculateDelayMonths(
            $employee,
            $startDate,
            'allowance',
            true,                           // applySeverestRule
            $employee->job_grade_id,        // فلترة بالدرجة الحالية
            $employee->career_stage_id      // فلترة بالمرحلة الحالية
        );

        $baseMonths = 12;
        $totalMonths = $baseMonths - $advancementMonths + $delayMonths;

        // التاريخ النظري بدون احتساب الإجازات
        $rawNextAllowanceDate = $startDate->copy()->addMonths($totalMonths);

        // ✅ تطبيق تأثير الإجازات المؤثرة على العلاوة (مع فلترة بالدرجة والمرحلة الحالية)
        $adjustedNextAllowanceDate = $this->leaveService->adjustDateForLeaves(
            $rawNextAllowanceDate,
            $employee,
            'allowance',
            null,                           // startDate
            $employee->job_grade_id,        // فلترة بالدرجة الحالية
            $employee->career_stage_id      // فلترة بالمرحلة الحالية
        );

        // كم شهر تقريباً أضافته الإجازات؟
        $leaveExcludedMonths = max(
            0,
            $rawNextAllowanceDate->diffInMonths($adjustedNextAllowanceDate, false)
        );

        $monthsPassed = $startDate->diffInMonths(now());
        // ✅ إصلاح: حساب الأشهر المتبقية بشكل صحيح
        $monthsRemaining = $adjustedNextAllowanceDate->isFuture()
            ? now()->diffInMonths($adjustedNextAllowanceDate)
            : 0;

        return [
            'has_missing_data' => false,
            'start_date' => $startDate->format('Y-m-d'),
            'start_date_source' => $this->getStartDateSource($employee, $allowancesInGrade),
            'base_months' => $baseMonths,
            'advancement_months' => $advancementMonths,
            'delay_months' => $delayMonths,
            'total_required_months' => $totalMonths,
            'raw_next_allowance_date' => $rawNextAllowanceDate->format('Y-m-d'), // قبل الإجازات
            'leave_excluded_months' => $leaveExcludedMonths,                     // من الإجازات
            'months_passed' => $monthsPassed,
            'months_remaining' => $monthsRemaining,
            'next_allowance_date' => $adjustedNextAllowanceDate->format('Y-m-d'), // بعد الإجازات
            'is_eligible' => $adjustedNextAllowanceDate->lte(now()),
            'calculation_formula' => "12 - {$advancementMonths} + {$delayMonths} = {$totalMonths} شهر (قبل احتساب الإجازات)",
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

    /**
     * ✅ التحقق من وصول الموظف للحد الأقصى للراتب في درجته
     *
     * محدّث ليتحقق من:
     * 1. الحد الأقصى المطلق حسب الشهادة (جديد)
     * 2. الحد الأقصى حسب طريقة 'higher_grade'
     *
     * @param Employee $employee
     * @return bool
     */
    protected function hasReachedMaxSalaryForGrade(Employee $employee): bool
    {
        // ✅ التحقق أولاً من الحد الأقصى المطلق حسب الشهادة (جديد)
        if ($this->promotionLimitService->hasReachedAbsoluteMaxSalary($employee)) {
            return true;
        }

        $calculationMethod = config('hr.allowances.allowance_calculation_method', 'higher_grade');

        if ($calculationMethod !== 'higher_grade') {
            return false; // لا يوجد حد أقصى في same_grade
        }

        $higherGradeId = $employee->job_grade_id - 1;

        if ($higherGradeId < 1) {
            return false; // في الدرجة 1، لا يوجد حد أقصى
        }

        $maxCareerStage = config('hr.allowances.max_career_stage', 11);
        $maxAllowedSalary = $this->getSalaryFromScale($higherGradeId, $maxCareerStage);

        if (!$maxAllowedSalary) {
            return false; // لا يمكن تحديد الحد الأقصى
        }

        // التحقق: هل راتبه الحالي >= الحد الأقصى؟
        return $employee->nominal_salary >= $maxAllowedSalary;
    }

    /**
     * ✅ التحقق من إمكانية ترفيع الموظف
     *
     * محدّث ليتحقق من حدود الترفيع حسب الشهادة
     *
     * @param Employee $employee
     * @return bool
     */
    protected function canEmployeeBePromoted(Employee $employee): bool
    {
        // الدرجة الأولى (أعلى درجة) - لا يمكن ترفيعه
        if ($employee->job_grade_id <= 1) {
            return false;
        }

        // ✅ التحقق من حدود الترفيع حسب الشهادة (جديد)
        if ($this->promotionLimitService->hasReachedMaxGrade($employee)) {
            return false;
        }

        // التحقق من قاعدة الدرجة
        $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);
        if (!$gradeRule || !$gradeRule->can_promote) {
            return false;
        }

        // ✅ التحقق من وجود عنوان وظيفي تالي
        $nextJobTitleId = JobTitleRule::getNextJobTitle(
            $employee->job_title_id,
            $employee->job_grade_id
        );

        if (!$nextJobTitleId) {
            // وصل لسقف مساره الوظيفي
            return false;
        }

        // ✅ يمكن ترفيعه
        return true;
    }
}
