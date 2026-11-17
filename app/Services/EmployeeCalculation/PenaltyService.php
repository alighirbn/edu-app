<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\HR\EmployeePenalty;
use App\Models\HR\PenaltyType;
use App\Models\HR\AppreciationLetter;
use App\Models\HR\AppreciationLetterUsage;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PenaltyService
{
    /**
     * ✅ حساب التأخير بالأشهر من العقوبات منذ تاريخ معين
     *
     * تطبيق المادة 9 ثانياً:
     * "إذا عوقب الموظف بأكثر من عقوبة واحدة خلال الدرجة الوظيفية الواحدة
     * تطبق بحقه العقوبة الأشد فيما يتعلق بتأخير الترفيع"
     *
     * @param Employee $employee
     * @param Carbon $fromDate تاريخ بداية البحث
     * @param string $affectsType 'allowance' أو 'promotion'
     * @param bool $applySeverestRule تطبيق قاعدة العقوبة الأشد (المادة 9 ثانياً)
     * @param int|null $filterByJobGradeId فلترة بالدرجة (null = بدون فلترة)
     * @param int|null $filterByCareerStageId فلترة بالمرحلة (null = بدون فلترة)
     * @return int عدد أشهر التأخير
     */
    public function calculateDelayMonths(
        Employee $employee,
        Carbon $fromDate,
        string $affectsType = 'allowance',
        bool $applySeverestRule = true,
        ?int $filterByJobGradeId = null,
        ?int $filterByCareerStageId = null
    ): int {
        $penalties = $this->getActivePenalties(
            $employee,
            $fromDate,
            $affectsType,
            $filterByJobGradeId,
            $filterByCareerStageId
        );

        if ($penalties->isEmpty()) {
            return 0;
        }

        // ✅ تطبيق المادة 9 ثانياً - العقوبة الأشد
        if ($applySeverestRule) {
            return $this->applySeverestPenaltyRule($penalties);
        }

        // جمع كل العقوبات (الطريقة القديمة - نادراً ما تُستخدم)
        return $penalties->sum('calculated_delay_months');
    }

    /**
     * ✅ تطبيق قاعدة العقوبة الأشد (المادة 9 ثانياً)
     * 
     * @param Collection $penalties
     * @return int
     */
    protected function applySeverestPenaltyRule(Collection $penalties): int
    {
        if ($penalties->isEmpty()) {
            return 0;
        }

        // ✅ إرجاع العقوبة ذات التأخير الأكبر
        $severestPenalty = $penalties->sortByDesc('calculated_delay_months')->first();

        return $severestPenalty->calculated_delay_months;
    }

    /**
     * ✅ الحصول على العقوبات النافذة
     *
     * @param Employee $employee
     * @param Carbon $fromDate
     * @param string $affectsType 'allowance' أو 'promotion'
     * @param int|null $filterByJobGradeId فلترة بالدرجة (null = بدون فلترة)
     * @param int|null $filterByCareerStageId فلترة بالمرحلة (null = بدون فلترة)
     * @return Collection
     */
    public function getActivePenalties(
        Employee $employee,
        Carbon $fromDate,
        string $affectsType = 'allowance',
        ?int $filterByJobGradeId = null,
        ?int $filterByCareerStageId = null
    ): Collection {
        $query = EmployeePenalty::with('penaltyType')
            ->where('employee_id', $employee->id)
            ->where('penalty_date', '>=', $fromDate)
            ->active()
            ->where(function ($q) use ($fromDate) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', $fromDate);
            });

        // فلترة بالدرجة (مع شمل البيانات القديمة null للتوافق)
        if ($filterByJobGradeId !== null) {
            $query->where(function ($q) use ($filterByJobGradeId) {
                $q->where('job_grade_id_at_penalty', $filterByJobGradeId)
                  ->orWhereNull('job_grade_id_at_penalty');
            });
        }

        // فلترة بالمرحلة (مع شمل البيانات القديمة null للتوافق)
        if ($filterByCareerStageId !== null) {
            $query->where(function ($q) use ($filterByCareerStageId) {
                $q->where('career_stage_id_at_penalty', $filterByCareerStageId)
                  ->orWhereNull('career_stage_id_at_penalty');
            });
        }

        // تصفية حسب نوع التأثير
        if ($affectsType === 'allowance') {
            $query->affectsAllowance();
        } elseif ($affectsType === 'promotion') {
            $query->affectsPromotion();
        }

        return $query->orderBy('penalty_date', 'desc')->get();
    }

    /**
     * ✅ إضافة عقوبة لموظف
     * 
     * @param Employee $employee
     * @param int $penaltyTypeId
     * @param Carbon $penaltyDate
     * @param string $orderNumber رقم الأمر (إلزامي)
     * @param array $params معاملات إضافية للعقوبات الخاصة
     * @return EmployeePenalty
     * @throws \Exception
     */
    public function addPenalty(
        Employee $employee,
        int $penaltyTypeId,
        Carbon $penaltyDate,
        string $orderNumber,
        array $params = []
    ): EmployeePenalty {
        $penaltyType = PenaltyType::findOrFail($penaltyTypeId);

        // ✅ التحقق من صحة المعاملات
        [$isValid, $error] = $penaltyType->validatePenaltyParams($params);
        if (!$isValid) {
            throw new \Exception($error);
        }

        // ✅ حساب مدة التأخير
        $delayMonths = $penaltyType->calculateDelayMonths($params);

        // ✅ تحديد تاريخ البداية (المادة 9 أولاً)
        // "تسري مدد التأخير اعتباراً من تاريخ استحقاق الموظف الترفيع أو الزيادة"
        // لكن في التطبيق العملي، نستخدم تاريخ العقوبة كنقطة بداية مؤقتة
        // ويتم تحديث التاريخ الفعلي عند حساب الاستحقاق
        $startDate = $params['start_date'] ?? $penaltyDate;

        // ✅ إنشاء العقوبة
        $penalty = EmployeePenalty::create([
            'employee_id' => $employee->id,
            'penalty_type_id' => $penaltyTypeId,

            // ✅ حفظ الدرجة والمرحلة وقت العقوبة
            'job_grade_id_at_penalty' => $employee->job_grade_id,
            'career_stage_id_at_penalty' => $employee->career_stage_id,

            'penalty_date' => $penaltyDate,
            'penalty_order_number' => $orderNumber,
            'penalty_order_date' => $params['penalty_order_date'] ?? $penaltyDate,

            // معاملات خاصة
            'salary_cut_days' => $params['salary_cut_days'] ?? null,
            'salary_reduction_percentage' => $params['salary_reduction_percentage'] ?? null,
            'salary_reduction_months' => $params['salary_reduction_months'] ?? null,

            // المدة المحسوبة
            'calculated_delay_months' => $delayMonths,

            // التواريخ
            'start_date' => $startDate,
            'end_date' => $params['end_date'] ?? null,

            // الحالة
            'status' => 'active',

            // ملاحظات
            'penalty_reason' => $params['penalty_reason'] ?? null,
            'notes' => $params['notes'] ?? null,
        ]);

        // ✅ إعادة حساب تواريخ الموظف
        $recalculationService = new EmployeeRecalculationService();
        $recalculationService->recalculateSingleEmployee($employee->id);

        return $penalty;
    }

    /**
     * ✅ إلغاء عقوبة
     * 
     * @param int $penaltyId
     * @param string $cancellationOrderNumber
     * @param Carbon|null $cancellationDate
     * @param string $reason
     * @return bool
     */
    public function cancelPenalty(
        int $penaltyId,
        string $cancellationOrderNumber,
        ?Carbon $cancellationDate = null,
        string $reason = 'administrative'
    ): bool {
        $penalty = EmployeePenalty::findOrFail($penaltyId);

        $penalty->cancel(
            $cancellationOrderNumber,
            $cancellationDate ?? now(),
            $reason
        );

        // ✅ إعادة حساب تواريخ الموظف
        $recalculationService = new EmployeeRecalculationService();
        $recalculationService->recalculateSingleEmployee($penalty->employee_id);

        return true;
    }

    /**
     * ✅ الحصول على كتب الشكر المتاحة لإلغاء عقوبة
     * 
     * @param int $penaltyId
     * @return array ['available' => Collection, 'required_count' => int]
     */
    public function getAvailableAppreciationsForCancellation(int $penaltyId): array
    {
        $penalty = EmployeePenalty::with(['employee', 'penaltyType'])->findOrFail($penaltyId);

        // التحقق من إمكانية الإلغاء بالشكر
        if (!$penalty->canBeCancelledByAppreciation()) {
            return [
                'available' => collect([]),
                'required_count' => 0,
                'can_cancel' => false,
                'reason' => 'هذا النوع من العقوبات لا يمكن إلغاؤه بالشكر حسب القانون'
            ];
        }

        $requiredCount = $penalty->getAppreciationsRequiredToCancel();

        // الحصول على كتب الشكر المتاحة (الصادرة بعد العقوبة وغير المستخدمة)
        $availableLetters = AppreciationLetterUsage::getAvailableLettersForPenaltyCancellation(
            $penalty->employee,
            $penalty->penalty_date
        );

        return [
            'available' => $availableLetters,
            'required_count' => $requiredCount,
            'can_cancel' => $availableLetters->count() >= $requiredCount,
            'reason' => null
        ];
    }

    /**
     * ✅ إلغاء عقوبة بالشكر (المادة 21 ثانياً) - مع تحديد كتب الشكر
     * 
     * "إذا كان الموظف معاقباً فإن الشكر يلغي عقوبة لفت النظر 
     * وإذا حصل على شكرين فيلغيان عقوبة الإنذار المفروضة عليه"
     * 
     * @param int $penaltyId
     * @param array $letterIds معرفات كتب الشكر المختارة
     * @param string $orderNumber رقم الأمر
     * @return bool
     * @throws \Exception
     */
    public function cancelPenaltyByAppreciation(
        int $penaltyId,
        array $letterIds,
        string $orderNumber
    ): bool {
        $penalty = EmployeePenalty::with(['employee', 'penaltyType'])->findOrFail($penaltyId);

        // ✅ التحقق من إمكانية الإلغاء بالشكر
        if (!$penalty->canBeCancelledByAppreciation()) {
            throw new \Exception(
                "لا يمكن إلغاء عقوبة '{$penalty->penaltyType->penalty_name}' بالشكر حسب القانون"
            );
        }

        // ✅ التحقق من عدد كتب الشكر
        $requiredCount = $penalty->getAppreciationsRequiredToCancel();
        if (count($letterIds) < $requiredCount) {
            throw new \Exception(
                "يتطلب إلغاء هذه العقوبة {$requiredCount} كتاب شكر، لكن تم تحديد " . count($letterIds) . " فقط"
            );
        }

        // ✅ التحقق من صحة كل كتاب شكر
        foreach ($letterIds as $letterId) {
            [$canUse, $error] = AppreciationLetterUsage::canUseLetterForPenaltyCancellation(
                $letterId,
                $penalty->employee_id,
                $penalty->penalty_date
            );

            if (!$canUse) {
                $letter = AppreciationLetter::find($letterId);
                throw new \Exception(
                    "كتاب الشكر رقم '{$letter->letter_number}': {$error}"
                );
            }
        }

        // ✅ تسجيل استخدام كتب الشكر
        foreach ($letterIds as $letterId) {
            AppreciationLetterUsage::recordPenaltyCancellation(
                $letterId,
                $penalty->employee_id,
                $penaltyId
            );
        }

        // ✅ إلغاء العقوبة
        return $this->cancelPenalty(
            $penaltyId,
            $orderNumber,
            now(),
            'appreciation' // المادة 21
        );
    }

    /**
     * ✅ الحصول على كل عقوبات الموظف
     * 
     * @param Employee $employee
     * @param bool $activeOnly
     * @return Collection
     */
    public function getEmployeePenalties(Employee $employee, bool $activeOnly = false): Collection
    {
        $query = EmployeePenalty::with('penaltyType')
            ->where('employee_id', $employee->id);

        if ($activeOnly) {
            $query->active();
        }

        return $query->orderBy('penalty_date', 'desc')->get();
    }

    /**
     * ✅ حساب مجموع التأخير منذ التعيين
     * 
     * @param Employee $employee
     * @param string $affectsType
     * @return int
     */
    public function getTotalDelayMonths(Employee $employee, string $affectsType = 'allowance'): int
    {
        if (!$employee->appointment_date) {
            return 0;
        }

        $appointmentDate = Carbon::parse($employee->appointment_date);
        return $this->calculateDelayMonths($employee, $appointmentDate, $affectsType);
    }

    /**
     * ✅ التحقق من وجود عقوبات تمنع الشكر (المادة 21 أولاً)
     * 
     * "إذا وجه للموظف شكر... ولم يكن معاقباً أو كان معاقباً واستنفدت العقوبة أثرها"
     * 
     * @param Employee $employee
     * @return bool true إذا كانت هناك عقوبات نافذة تمنع الشكر
     */
    public function hasActivePenaltiesBlockingAppreciation(Employee $employee): bool
    {
        $activePenalties = EmployeePenalty::where('employee_id', $employee->id)
            ->active()
            ->count();

        return $activePenalties > 0;
    }

    /**
     * ✅ التحقق من استنفاد أثر العقوبات
     * 
     * يتم فحص جميع العقوبات النافذة وتحديث حالتها إذا انتهى أثرها
     * 
     * @param Employee $employee
     * @return int عدد العقوبات التي استنفدت أثرها
     */
    public function checkAndUpdateExpiredPenalties(Employee $employee): int
    {
        $penalties = EmployeePenalty::where('employee_id', $employee->id)
            ->active()
            ->get();

        $expiredCount = 0;

        foreach ($penalties as $penalty) {
            if ($penalty->checkIfExpired()) {
                $expiredCount++;
            }
        }

        return $expiredCount;
    }

    /**
     * ✅ الحصول على الإحصائيات
     * 
     * @param Employee $employee
     * @return array
     */
    public function getPenaltyStatistics(Employee $employee): array
    {
        $allPenalties = $this->getEmployeePenalties($employee);
        $activePenalties = $this->getEmployeePenalties($employee, true);

        // ✅ تطبيق المادة 9 ثانياً (العقوبة الأشد)
        $severestDelay = 0;
        if ($activePenalties->isNotEmpty()) {
            $severestDelay = $this->applySeverestPenaltyRule($activePenalties);
        }

        return [
            'total_penalties' => $allPenalties->count(),
            'active_penalties' => $activePenalties->count(),
            'expired_penalties' => $allPenalties->where('status', 'expired')->count(),
            'cancelled_penalties' => $allPenalties->where('status', 'cancelled')->count(),

            // ✅ التأخير المُطبّق (حسب المادة 9 ثانياً)
            'applied_delay_months' => $severestDelay,

            // مجموع كل العقوبات (للمعلومات فقط)
            'total_delay_months' => $activePenalties->sum('calculated_delay_months'),

            // ✅ هل يوجد عقوبات تمنع الشكر
            'blocks_appreciation' => $this->hasActivePenaltiesBlockingAppreciation($employee),

            // ✅ العقوبات القابلة للإلغاء بالشكر
            'cancellable_by_appreciation' => $activePenalties->filter(function ($p) {
                return $p->canBeCancelledByAppreciation();
            })->count(),
        ];
    }

    /**
     * ✅ الحصول على العقوبة الأشد (المادة 9 ثانياً)
     * 
     * @param Employee $employee
     * @param Carbon $fromDate
     * @param string $affectsType
     * @return EmployeePenalty|null
     */
    public function getSeverestPenalty(
        Employee $employee,
        Carbon $fromDate,
        string $affectsType = 'allowance'
    ): ?EmployeePenalty {
        $penalties = $this->getActivePenalties($employee, $fromDate, $affectsType);

        if ($penalties->isEmpty()) {
            return null;
        }

        return $penalties->sortByDesc('calculated_delay_months')->first();
    }

    /**
     * ✅ الحصول على العقوبات التي تدخل في حساب الفصل (المادة 8 سابعاً)
     * 
     * العقوبات المشمولة: التوبيخ، إنقاص الراتب، تنزيل الدرجة
     * خلال 5 سنوات من تاريخ أول عقوبة
     * 
     * @param Employee $employee
     * @return Collection
     */
    public function getPenaltiesForDismissalCalculation(Employee $employee): Collection
    {
        $severePenaltyCodes = [
            PenaltyType::REPRIMAND,
            PenaltyType::SALARY_REDUCTION,
            PenaltyType::GRADE_DEMOTION,
        ];

        $penalties = EmployeePenalty::with('penaltyType')
            ->where('employee_id', $employee->id)
            ->whereHas('penaltyType', function ($q) use ($severePenaltyCodes) {
                $q->whereIn('penalty_code', $severePenaltyCodes);
            })
            ->whereIn('status', ['active', 'expired']) // نشطة أو استنفدت أثرها
            ->orderBy('penalty_date', 'asc')
            ->get();

        if ($penalties->isEmpty()) {
            return collect([]);
        }

        // ✅ فقط العقوبات خلال 5 سنوات من تاريخ أول عقوبة
        $firstPenaltyDate = $penalties->first()->penalty_date;
        $fiveYearsLater = $firstPenaltyDate->copy()->addYears(5);

        return $penalties->filter(function ($penalty) use ($fiveYearsLater) {
            return $penalty->penalty_date <= $fiveYearsLater;
        });
    }
}
