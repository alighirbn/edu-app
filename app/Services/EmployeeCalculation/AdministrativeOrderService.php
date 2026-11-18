<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\Financial\Salary_Scale;
use App\Models\HR\AdministrativeOrder;
use App\Models\HR\AdministrativeOrderDetail;
use App\Models\HR\AllowanceHistory;
use App\Models\HR\PromotionHistory;
use App\Models\HR\JobGradeRule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdministrativeOrderService
{
    protected AllowanceCalculationService $allowanceService;
    protected PromotionCalculationService $promotionService;
    protected AppreciationService $appreciationService;
    protected PenaltyService $penaltyService;
    protected PromotionLimitService $promotionLimitService;
    protected CareerTimelineService $careerTimelineService;

    public function __construct()
    {
        $this->allowanceService    = new AllowanceCalculationService();
        $this->promotionService    = new PromotionCalculationService();
        $this->appreciationService = new AppreciationService();
        $this->penaltyService      = new PenaltyService();
        $this->promotionLimitService = new PromotionLimitService();
        $this->careerTimelineService = new CareerTimelineService();
    }

    /**
     * ✅ تسجيل استخدام كتب الشكر للعلاوة (محدّث - يستخدم AppreciationService)
     *
     * القواعد:
     * - إذا وجد 2+ كتاب رئيس وزراء: 12 شهر فقط (بدون كتب اعتيادية)
     * - إذا وجد 1 كتاب رئيس وزراء: 6 + حد أقصى 2 اعتيادية = 8 أشهر
     * - إذا لم يوجد كتاب رئيس وزراء: حد أقصى 3 كتب اعتيادية
     *
     * @param Employee $employee
     * @param AdministrativeOrder $order
     * @param Carbon $executionDate تاريخ الاستحقاق (يبحث عن كتب تاريخها >= تاريخ دخول المرحلة السابقة)
     */
    private function recordAppreciationUsageForAllowance(
        Employee $employee,
        AdministrativeOrder $order,
        Carbon $executionDate
    ): void {
        // ✅ تحديد تاريخ دخول المرحلة الحالية (قبل العلاوة)
        $stageStartDate = $employee->career_stage_date
            ? Carbon::parse($employee->career_stage_date)
            : ($employee->job_grade_date
                ? Carbon::parse($employee->job_grade_date)
                : Carbon::parse($employee->appointment_date));

        // ✅ استخدام دالة AppreciationService التي تطبق القواعد الصحيحة
        // البحث عن كتب الشكر التي تاريخها >= تاريخ دخول المرحلة
        $this->appreciationService->recordLetterUsageForOrder(
            $employee,
            $stageStartDate,
            'allowance',
            $order->id,
            $employee->job_grade_id,
            $employee->career_stage_id
        );
    }

    /**
     * ✅ تسجيل استخدام كتب الشكر للترفيع (محدّث - يستخدم AppreciationService)
     *
     * القواعد:
     * - إذا وجد 2+ كتاب رئيس وزراء: 12 شهر فقط (بدون كتب اعتيادية)
     * - إذا وجد 1 كتاب رئيس وزراء: 6 + حد أقصى 2 اعتيادية = 8 أشهر
     * - إذا لم يوجد كتاب رئيس وزراء: حد أقصى 3 كتب اعتيادية
     *
     * @param Employee $employee
     * @param AdministrativeOrder $order
     * @param Carbon $gradeStartDate تاريخ بداية الدرجة القديمة (يُحسب قبل تحديث بيانات الموظف)
     * @param int $oldJobGradeId معرف الدرجة القديمة (قبل التحديث)
     */
    private function recordAppreciationUsageForPromotion(
        Employee $employee,
        AdministrativeOrder $order,
        Carbon $gradeStartDate,
        int $oldJobGradeId
    ): void {
        // ✅ تسجيل كتب الشكر التي تاريخها >= تاريخ بداية الدرجة
        $this->appreciationService->recordLetterUsageForOrder(
            $employee,
            $gradeStartDate,
            'promotion',
            $order->id,
            $oldJobGradeId,              // الدرجة القديمة قبل الترفيع
            $employee->career_stage_id
        );
    }

    /**
     * ✅ تحديد تاريخ بداية الدرجة (للدرجة الحالية)
     */
    private function determineGradeStartDate(Employee $employee): Carbon
    {
        return PromotionHistory::currentGradeEntryDate($employee)
            ?? Carbon::parse($employee->appointment_date);
    }

    /**
     * ✅ تحديد تاريخ بداية الدرجة (لدرجة محددة)
     */
    private function determineGradeStartDateForOldGrade(int $employeeId, int $jobGradeId): Carbon
    {
        $lastPromotion = PromotionHistory::where('employee_id', $employeeId)
            ->where('to_job_grade', $jobGradeId)
            ->orderBy('promotion_date', 'desc')
            ->first();

        if ($lastPromotion) {
            return Carbon::parse($lastPromotion->promotion_date);
        }

        $employee = Employee::find($employeeId);

        if ($employee && $employee->job_grade_date) {
            return Carbon::parse($employee->job_grade_date);
        }

        return Carbon::parse($employee->appointment_date);
    }

    /**
     * ✅ تحديث التواريخ المحسوبة للموظف بنفس منطق EmployeeRecalculationService::recalculateSingleEmployee
     *
     * يُستدعى بعد تحديث الدرجة/المرحلة وتسجيل السجل وكتب الشكر.
     * بعكس recalculateSingleEmployee: يرمي exception عند الفشل (حتى يرجع savepoint الموظف) بدل ما يفشل بصمت.
     */
    private function refreshCalculatedDates(Employee $employee): void
    {
        $employee->refresh();

        $employee->update([
            'next_allowance_date'       => $this->allowanceService->calculateNextAllowanceDate($employee),
            'next_promotion_date'       => $this->promotionService->calculateNextPromotionDate($employee),
            'total_appreciation_months' => $this->appreciationService->getTotalAdvancementMonths($employee),
            'total_penalty_months'      => $this->penaltyService->getTotalDelayMonths($employee),
            'last_recalculation_date'   => now(),
        ]);
    }

    /**
     * ✅ إنشاء قائمة مستحقي العلاوات
     *
     * ⚡ محسّن للأداء: جلب سلم الرواتب مرة واحدة فقط
     */
    public function createAllowanceOrder(?array $employeeIds = null, ?Carbon $untilDate = null): array
    {
        try {
            DB::beginTransaction();

            $result = $this->getEligibleEmployeesForAllowance($employeeIds, null, $untilDate);
            $eligibleEmployees = $result['employees'];

            if ($eligibleEmployees->isEmpty()) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'لا يوجد موظفين مستحقين للعلاوة حالياً',
                ];
            }

            $order = AdministrativeOrder::create([
                'order_type'   => 'allowance',
                'status'       => 'draft',
                'created_date' => now(),
                'created_by'   => auth()->id(),
            ]);

            // ⚡ جلب سلم الرواتب مرة واحدة فقط وتخزينه في ذاكرة cache
            $salaryScaleCache = [];
            $salaryScales = Salary_Scale::select(['job_grade_id', 'career_stage_id', 'salary'])->get();
            foreach ($salaryScales as $scale) {
                $key = "{$scale->job_grade_id}_{$scale->career_stage_id}";
                $salaryScaleCache[$key] = $scale->salary;
            }

            $detailsAdded = 0;
            $detailsToInsert = []; // ⚡ Bulk insert

            // ✅ الحصول على إعدادات المراحل الإضافية
            $maxCareerStage = config('hr.allowances.max_career_stage', 11);

            foreach ($eligibleEmployees as $employee) {
                $fromCareerStage = $employee->career_stage_id;
                $toCareerStage   = $fromCareerStage + 1;

                // ⚡ استخدام الـ cache بدلاً من استعلامات منفصلة
                $oldSalaryKey = "{$employee->job_grade_id}_{$fromCareerStage}";
                $newSalaryKey = "{$employee->job_grade_id}_{$toCareerStage}";

                $oldSalary = $salaryScaleCache[$oldSalaryKey] ?? 0;
                $newSalary = $salaryScaleCache[$newSalaryKey] ?? 0;

                // ✅ إذا لم نجد الراتب القديم (مرحلة إضافية)، نحاول من آخر مرحلة متاحة
                if ($oldSalary == 0 && $fromCareerStage > $maxCareerStage) {
                    $lastStageKey = "{$employee->job_grade_id}_{$maxCareerStage}";
                    $prevStageKey = "{$employee->job_grade_id}_" . ($maxCareerStage - 1);
                    $lastStageSalary = $salaryScaleCache[$lastStageKey] ?? 0;
                    $prevStageSalary = $salaryScaleCache[$prevStageKey] ?? 0;

                    if ($lastStageSalary > 0 && $prevStageSalary > 0) {
                        $allowanceAmount = $lastStageSalary - $prevStageSalary;
                        // حساب الراتب للمراحل الإضافية
                        $stagesAfterMax = $fromCareerStage - $maxCareerStage;
                        $oldSalary = $lastStageSalary + ($allowanceAmount * $stagesAfterMax);
                    }
                }

                // ✅ إذا لم نجد الراتب الجديد (مرحلة إضافية 12، 13، ...)
                if ($newSalary == 0 && $toCareerStage > $maxCareerStage) {
                    $lastStageKey = "{$employee->job_grade_id}_{$maxCareerStage}";
                    $prevStageKey = "{$employee->job_grade_id}_" . ($maxCareerStage - 1);
                    $lastStageSalary = $salaryScaleCache[$lastStageKey] ?? 0;
                    $prevStageSalary = $salaryScaleCache[$prevStageKey] ?? 0;

                    if ($lastStageSalary > 0 && $prevStageSalary > 0) {
                        $allowanceAmount = $lastStageSalary - $prevStageSalary;
                        // حساب الراتب للمرحلة الجديدة
                        $stagesAfterMax = $toCareerStage - $maxCareerStage;
                        $newSalary = $lastStageSalary + ($allowanceAmount * $stagesAfterMax);
                    }
                }

                if ($oldSalary == 0 || $newSalary == 0) {
                    Log::warning('لم يتم العثور على راتب في السلم لموظف في قائمة العلاوات', [
                        'employee_id'       => $employee->id,
                        'job_grade_id'      => $employee->job_grade_id,
                        'from_career_stage' => $fromCareerStage,
                        'to_career_stage'   => $toCareerStage,
                    ]);
                    continue;
                }

                // ⚡ تجميع البيانات للـ bulk insert بدلاً من insert فردي
                $detailsToInsert[] = [
                    'administrative_order_id' => $order->id,
                    'employee_id'             => $employee->id,
                    'from_job_grade'          => $employee->job_grade_id,
                    'to_job_grade'            => $employee->job_grade_id,
                    'from_career_stage'       => $fromCareerStage,
                    'to_career_stage'         => $toCareerStage,
                    'old_salary'              => $oldSalary,
                    'new_salary'              => $newSalary,
                    'eligibility_date'        => $employee->next_allowance_date, // ⚡ استخدام البيانات المحسوبة مسبقاً
                    'calculation_details'     => null, // ⚡ لا حاجة لحفظ التفاصيل هنا
                    'status'                  => 'pending',
                    'created_at'              => now(),
                    'updated_at'              => now(),
                ];

                $detailsAdded++;
            }

            // ⚡ Bulk insert على دفعات (لتجنب MySQL placeholder limit)
            if (!empty($detailsToInsert)) {
                $chunkSize = config('hr.administrative_orders.bulk_insert_chunk_size', 500);
                foreach (array_chunk($detailsToInsert, $chunkSize) as $chunk) {
                    AdministrativeOrderDetail::insert($chunk);
                }
            }

            // ✅ بدون تفاصيل: نلغي الأمر بدل ما يبقى أمر مسودة فارغ بالقاعدة
            if ($detailsAdded === 0) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'تعذر إنشاء القائمة، لعدم توفر بيانات سلم رواتب مناسبة للموظفين المستحقين.',
                ];
            }

            DB::commit();

            return [
                'success'          => true,
                'order_id'         => $order->id,
                'employees_count'  => $detailsAdded,
                'message'          => "تم إنشاء قائمة العلاوات بنجاح ({$detailsAdded} موظف)",
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في إنشاء قائمة العلاوات: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * ✅ إنشاء قائمة مستحقي الترفيعات
     *
     * ⚡ محسّن للأداء: جلب سلم الرواتب مرة واحدة فقط + bulk insert
     */
    public function createPromotionOrder(?array $employeeIds = null, ?Carbon $untilDate = null): array
    {
        try {
            DB::beginTransaction();

            $result = $this->getEligibleEmployeesForPromotion($employeeIds, null, $untilDate);
            $eligibleEmployees = $result['employees'];

            if ($eligibleEmployees->isEmpty()) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'لا يوجد موظفين مستحقين للترفيع حالياً',
                ];
            }

            // ✅ بدون عنوان تالي: ما يدخلون الأمر (الترفيع راح يبقي عنوانهم القديم بالدرجة الجديدة)
            $withoutNextTitle = $eligibleEmployees->filter(fn ($employee) => $employee->has_next_job_title === false);
            $eligibleEmployees = $eligibleEmployees->reject(fn ($employee) => $employee->has_next_job_title === false);

            // ✅ فلترة الموظفين المستوفين لشرط الدورات فقط
            $eligibleWithTraining = $eligibleEmployees->filter(function ($employee) {
                return $employee->has_training_requirement === true;
            });

            // ✅ تحقق من وجود موظفين يفتقدون للدورات
            $withoutTraining = $eligibleEmployees->filter(function ($employee) {
                return $employee->has_training_requirement === false;
            });

            $titleNote = $withoutNextTitle->isNotEmpty()
                ? ' تم استبعاد ' . $withoutNextTitle->count() . ' موظف بدون عنوان وظيفي تالي (صحّح عناوينهم).'
                : '';

            if ($eligibleWithTraining->isEmpty()) {
                DB::rollBack();
                $message = 'لا يوجد موظفين مستحقين مستوفين لشرط الدورات التدريبية.';
                if ($withoutTraining->isNotEmpty()) {
                    $message .= ' يوجد ' . $withoutTraining->count() . ' موظف يفتقد للدورات التدريبية.';
                }
                return [
                    'success' => false,
                    'message' => $message . $titleNote,
                ];
            }

            // ✅ تحذير إذا كان هناك موظفين تم استبعادهم
            $warningMessage = '';
            if ($withoutTraining->isNotEmpty()) {
                $warningMessage = ' (تم استبعاد ' . $withoutTraining->count() . ' موظف يفتقد للدورات التدريبية)';
            }
            $warningMessage .= $titleNote;

            // ✅ استخدام الموظفين المستوفين فقط
            $eligibleEmployees = $eligibleWithTraining;

            $order = AdministrativeOrder::create([
                'order_type'   => 'promotion',
                'status'       => 'draft',
                'created_date' => now(),
                'created_by'   => auth()->id(),
            ]);

            // ⚡ جلب سلم الرواتب مرة واحدة فقط
            $salaryScaleCache = [];
            $salaryScales = Salary_Scale::select(['job_grade_id', 'career_stage_id', 'salary'])->get();
            foreach ($salaryScales as $scale) {
                $key = "{$scale->job_grade_id}_{$scale->career_stage_id}";
                $salaryScaleCache[$key] = $scale->salary;
            }

            $detailsAdded = 0;
            $detailsToInsert = [];

            foreach ($eligibleEmployees as $employee) {
                $fromGrade = $employee->job_grade_id;
                $toGrade   = $fromGrade - 1;

                $fromCareerStage = $employee->career_stage_id;
                $toCareerStage   = 1;

                // ⚡ استخدام الـ cache
                $oldSalaryKey = "{$fromGrade}_{$fromCareerStage}";
                $newSalaryKey = "{$toGrade}_{$toCareerStage}";

                $oldSalary = $salaryScaleCache[$oldSalaryKey] ?? 0;
                $newSalary = $salaryScaleCache[$newSalaryKey] ?? 0;

                if ($oldSalary == 0 || $newSalary == 0) {
                    Log::warning('لم يتم العثور على راتب في السلم لموظف في قائمة الترفيعات', [
                        'employee_id'       => $employee->id,
                        'from_job_grade'    => $fromGrade,
                        'to_job_grade'      => $toGrade,
                        'from_career_stage' => $fromCareerStage,
                        'to_career_stage'   => $toCareerStage,
                    ]);
                    continue;
                }

                // ⚡ تجميع البيانات للـ bulk insert
                $detailsToInsert[] = [
                    'administrative_order_id' => $order->id,
                    'employee_id'             => $employee->id,
                    'from_job_grade'          => $fromGrade,
                    'to_job_grade'            => $toGrade,
                    'from_career_stage'       => $fromCareerStage,
                    'to_career_stage'         => $toCareerStage,
                    'old_salary'              => $oldSalary,
                    'new_salary'              => $newSalary,
                    'eligibility_date'        => $employee->next_promotion_date, // ⚡ استخدام البيانات المحسوبة مسبقاً
                    'calculation_details'     => null,
                    'status'                  => 'pending',
                    'created_at'              => now(),
                    'updated_at'              => now(),
                ];

                $detailsAdded++;
            }

            // ⚡ Bulk insert على دفعات (لتجنب MySQL placeholder limit)
            if (!empty($detailsToInsert)) {
                $chunkSize = config('hr.administrative_orders.bulk_insert_chunk_size', 500);
                foreach (array_chunk($detailsToInsert, $chunkSize) as $chunk) {
                    AdministrativeOrderDetail::insert($chunk);
                }
            }

            if ($detailsAdded === 0) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'تعذر إنشاء قائمة الترفيعات، لعدم توفر بيانات سلم رواتب مناسبة للموظفين المستحقين.',
                ];
            }

            DB::commit();

            return [
                'success'          => true,
                'order_id'         => $order->id,
                'employees_count'  => $detailsAdded,
                'message'          => "تم إنشاء قائمة الترفيعات بنجاح ({$detailsAdded} موظف)" . $warningMessage,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في إنشاء قائمة الترفيعات: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * ✅ الحصول على الموظفين المستحقين للعلاوة
     *
     * يتحقق من الأهلية الكاملة باستخدام isEligibleForAllowance لضمان تطبيق جميع القواعد:
     * - التحقق من عدم وجود تسريع نشط
     * - التحقق من عدم الوصول للحد الأقصى (إذا كان يمكن ترفيعه)
     * - التحقق من عدم وجود إجازة مؤثرة نشطة
     * - التحقق من عدم وجود غياب نشط
     */
    /**
     * ✅ الحصول على الموظفين المستحقين للعلاوة (محسّن للأداء)
     *
     * @param array|null $employeeIds تحديد موظفين معينين (اختياري)
     * @param int|null $limit عدد النتائج للعرض (null = الكل)
     * @param Carbon|null $untilDate المستحقين لحد هذا التاريخ (null = اليوم)، للتحضير المسبق
     * @return array ['employees' => Collection, 'total_count' => int]
     */
    public function getEligibleEmployeesForAllowance(?array $employeeIds = null, ?int $limit = null, ?Carbon $untilDate = null): array
    {
        $untilDate = $untilDate ?? today();

        // ✅ التصفية الأولية بالـ Database (استخدام البيانات المحسوبة مسبقاً)
        $query = Employee::query()
            ->whereNotNull('next_allowance_date')
            ->whereDate('next_allowance_date', '<=', $untilDate)
            // ✅ استبعاد من هو بقائمة علاوات ما تنفذت بعد (حتى ما ينضاف لقائمتين)
            ->whereNotIn('id', $this->employeesInOpenOrders('allowance'))
            // ✅ استبعاد من لديهم تسريع نشط (database-level)
            ->whereDoesntHave('activeAccelerations')
            // ✅ استبعاد من لديهم إجازة مؤثرة نشطة (أي إجازة صدر انفكاكها ولم تنتهِ بعد)
            ->whereDoesntHave('activeAffectingLeaves')
            // ✅ استبعاد من لديهم غياب نشط
            ->whereDoesntHave('activeAbsences')
            ->orderBy('next_allowance_date', 'asc');

        if ($employeeIds && count($employeeIds) > 0) {
            $query->whereIn('id', $employeeIds);
        }

        // ✅ جلب المرشحين
        $candidates = $query->get();

        // ✅ التصفية في الذاكرة (بدون queries إضافية)
        $eligibleEmployees = collect();
        $totalEligible = 0;

        foreach ($candidates as $employee) {
            // ✅ التحقق من الحد الأقصى المطلق للراتب (جديد)
            if ($this->promotionLimitService->hasReachedAbsoluteMaxSalary($employee)) {
                continue; // تخطي الموظفين الذين وصلوا للحد الأقصى للراتب
            }

            // ✅ الموظف مستحق (اجتاز جميع الفحوصات)
            $totalEligible++;

            if (!$limit || $eligibleEmployees->count() < $limit) {
                $eligibleEmployees->push($employee);
            }
        }

        return [
            'employees' => $eligibleEmployees,
            'total_count' => $totalEligible
        ];
    }

    /**
     * ✅ الموظفين اللي إلهم تفصيل ما تنفذ بأمر من نفس النوع (غير محذوف). تاريخ استحقاقهم ما يتغير
     * إلا بالتنفيذ، فبدون هالاستبعاد يطلعون بقائمة ثانية، خصوصاً مع التحضير المسبق (until_date).
     * حذف المسودة يرجّعهم للقائمة.
     */
    private function employeesInOpenOrders(string $orderType): \Illuminate\Database\Query\Builder
    {
        return DB::table('administrative_order_details as d')
            ->join('administrative_orders as o', 'o.id', '=', 'd.administrative_order_id')
            ->where('o.order_type', $orderType)
            ->whereNull('o.deleted_at')
            ->where('d.status', '!=', 'executed')
            ->select('d.employee_id');
    }

    /**
     * ✅ الحصول على الموظفين المستحقين للترفيع (محسّن للأداء)
     *
     * @param array|null $employeeIds تحديد موظفين معينين (اختياري)
     * @param int|null $limit عدد النتائج للعرض (null = الكل)
     * @param Carbon|null $untilDate المستحقين لحد هذا التاريخ (null = اليوم)، للتحضير المسبق
     * @return array ['employees' => Collection, 'total_count' => int, 'with_training_count' => int, 'without_training_count' => int]
     */
    public function getEligibleEmployeesForPromotion(?array $employeeIds = null, ?int $limit = null, ?Carbon $untilDate = null): array
    {
        $untilDate = $untilDate ?? today();

        // ✅ التصفية الأولية بالـ Database
        $query = Employee::query()
            ->with(['jobTitle', 'get_academic_achievement']) // ✅ تحميل العلاقات لتجنب N+1
            ->whereNotNull('next_promotion_date')
            ->whereDate('next_promotion_date', '<=', $untilDate)
            // ✅ استبعاد من هو بقائمة ترفيعات ما تنفذت بعد (حتى ما ينضاف لقائمتين)
            ->whereNotIn('id', $this->employeesInOpenOrders('promotion'))
            ->where('job_grade_id', '>', 1) // لا ترفيع من الدرجة 1
            // ✅ استبعاد من لديهم تسريع نشط
            ->whereDoesntHave('activeAccelerations')
            // ✅ استبعاد من لديهم إجازة مؤثرة نشطة (أي إجازة صدر انفكاكها ولم تنتهِ بعد)
            ->whereDoesntHave('activeAffectingLeaves')
            // ✅ استبعاد من لديهم غياب نشط
            ->whereDoesntHave('activeAbsences')
            ->orderBy('next_promotion_date', 'asc');

        if ($employeeIds && count($employeeIds) > 0) {
            $query->whereIn('id', $employeeIds);
        }

        // ✅ جلب المرشحين
        $candidates = $query->get();

        // ✅ إضافة حقل has_training_requirement لكل موظف
        $eligibleEmployees = collect();
        $totalEligible = 0;
        $withTraining = 0;
        $withoutTraining = 0;

        foreach ($candidates as $employee) {
            // ✅ نفس قرار حساب العلاوة: الدرجة 1، حد الشهادة، قاعدة الدرجة
            if (!$this->promotionLimitService->canBePromotedStructurally($employee)) {
                continue;
            }

            // ✅ تنبيه بيانات: ما معرّف عنوان تالي لعنوانه ودرجته (يظهر بالقائمة، وما يدخل الأمر حتى يتصحح)
            $employee->has_next_job_title = $this->promotionLimitService->hasNextJobTitle($employee);
            $employee->next_title_status_text = $employee->has_next_job_title
                ? ''
                : 'لا يوجد عنوان وظيفي تالي لعنوانه بهذه الدرجة (صحّح العنوان أو أضف قاعدة بالسلّم)';

            // ✅ التحقق من شرط الدورات التدريبية أو الإعفاء منها
            $hasTraining = $this->hasCompletedTrainingInCurrentGrade($employee);

            // ✅ إضافة حقل جديد للموظف
            $employee->has_training_requirement = $hasTraining;

            // ✅ تحديد سبب الإعفاء أو النقص
            if ($hasTraining) {
                if (in_array($employee->academic_achievement_id, [9, 10])) {
                    $employee->training_status = 'exempt'; // معفى
                    $employee->training_status_text = 'معفى (حامل شهادة عليا)';
                } else {
                    $employee->training_status = 'completed'; // مكتمل
                    $employee->training_status_text = 'أكمل الدورات المطلوبة';
                }
                $withTraining++;
            } else {
                $employee->training_status = 'missing'; // ناقص
                $employee->training_status_text = 'يفتقد للدورات التدريبية';
                $withoutTraining++;
            }

            // ✅ إضافة جميع الموظفين (مع وبدون دورات)
            $totalEligible++;

            if (!$limit || $eligibleEmployees->count() < $limit) {
                $eligibleEmployees->push($employee);
            }
        }

        return [
            'employees' => $eligibleEmployees,
            'total_count' => $totalEligible,
            'with_training_count' => $withTraining,
            'without_training_count' => $withoutTraining,
        ];
    }

    /**
     * التحقق من إكمال دورة تدريبية خلال الدرجة الحالية
     *
     * @param Employee $employee
     * @return bool
     */
    protected function hasCompletedTrainingInCurrentGrade(Employee $employee): bool
    {
        // استثناء: حملة الماجستير (ID=9) والدكتوراه (ID=10)
        if (in_array($employee->academic_achievement_id, [9, 10])) {
            return true; // معفيون من شرط الدورة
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
     * ✅ إرسال الأمر إلى الصادرة
     */
    public function sendToPending(int $orderId): array
    {
        try {
            $order = AdministrativeOrder::findOrFail($orderId);

            if (!$order->isDraft()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن إرسال الأمر، حالته ليست مسودة',
                ];
            }

            $order->markAsPending();

            return [
                'success' => true,
                'message' => 'تم إرسال الأمر إلى الصادرة بنجاح',
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في إرسال الأمر: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * ✅ إصدار الأمر - مبسط
     */
    public function issueOrder(int $orderId, string $orderNumber, $orderDate): array
    {
        try {
            $order = AdministrativeOrder::findOrFail($orderId);

            // تبسيط: السماح بالإصدار من draft أو pending مباشرة
            if (!$order->isDraft() && !$order->isPending()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن إصدار الأمر في هذه المرحلة',
                ];
            }

            $order->issue($orderNumber, $orderDate);

            return [
                'success' => true,
                'message' => 'تم إصدار الأمر بنجاح',
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في إصدار الأمر: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * ✅ تنفيذ الأمر الإداري (محسّن للأعداد الكبيرة)
     */
    public function executeOrder(int $orderId, ?Carbon $executionDate = null): array
    {
        try {
            $order = AdministrativeOrder::findOrFail($orderId);

            if (!$order->isIssued()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن تنفيذ الأمر، يجب أن يكون صادراً',
                ];
            }

            $executionDate = $executionDate ?? now();
            $executed      = 0;
            $failed        = 0;
            $errors        = [];

            // ⚡ معالجة على دفعات (بدون إعادة حساب منفصلة)
            $chunkSize = config('hr.administrative_orders.execution_chunk_size', 500);
            $order->details()->where('status', '!=', 'executed')
                ->chunkById($chunkSize, function ($detailsChunk) use (
                    $order,
                    $executionDate,
                    &$executed,
                    &$failed,
                    &$errors
                ) {
                    DB::beginTransaction();

                    try {
                        foreach ($detailsChunk as $detail) {
                            $employee = Employee::find($detail->employee_id);
                            if (!$employee) {
                                $failed++;
                                continue;
                            }

                            // ✅ تنفيذ التفاصيل مع حساب التواريخ المستقبلية مباشرة
                            $result = $this->executeOrderDetailOptimized(
                                $employee,
                                $detail,
                                $order,
                                $executionDate,
                                false // لا حاجة - التواريخ محسوبة inline
                            );

                            if ($result['success']) {
                                $detail->update(['status' => 'executed']);
                                $executed++;
                            } else {
                                $failed++;
                                $errors[] = [
                                    'employee_id'   => $detail->employee_id,
                                    'employee_name' => $employee->full_name,
                                    'error'         => $result['message'],
                                ];
                            }
                        }

                        DB::commit();

                        // تحرير الذاكرة
                        unset($detailsChunk);
                    } catch (\Exception $e) {
                        DB::rollBack();
                        Log::error('خطأ في معالجة دفعة: ' . $e->getMessage());
                        $failed += $detailsChunk->count();
                    }
                });

            // ✅ لا حاجة لإعادة الحساب - التواريخ محسوبة مباشرة أثناء التنفيذ

            // تحديث حالة الأمر
            if ($failed === 0) {
                $order->update([
                    'status' => 'executed',
                    'execution_date' => $executionDate,
                    'executed_by' => auth()->id(),
                ]);
            }

            return [
                'success'  => true,
                'executed' => $executed,
                'failed'   => $failed,
                'errors'   => $errors,
                'message'  => "تم تنفيذ الأمر: {$executed} نجح، {$failed} فشل",
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في تنفيذ الأمر: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * ⚡ تنفيذ تفصيل محسّن (مع خيار تعطيل إعادة الحساب)
     */
    private function executeOrderDetailOptimized(
        Employee $employee,
        AdministrativeOrderDetail $detail,
        AdministrativeOrder $order,
        Carbon $executionDate,
        bool $shouldRecalculate = false
    ): array {
        try {
            // ✅ savepoint لكل موظف: إذا فشل، تنلغي كل كتاباته فقط وتكمل الدفعة
            return DB::transaction(function () use ($employee, $detail, $order, $executionDate, $shouldRecalculate) {
                if ($order->order_type === 'allowance') {
                    return $this->executeAllowanceDetailOptimized(
                        $employee,
                        $detail,
                        $order,
                        $executionDate,
                        $shouldRecalculate
                    );
                }

                return $this->executePromotionDetailOptimized(
                    $employee,
                    $detail,
                    $order,
                    $executionDate,
                    $shouldRecalculate
                );
            });
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * ⚡ تنفيذ علاوة محسّن (مع حساب التاريخ التالي مباشرة)
     */
    private function executeAllowanceDetailOptimized(
        Employee $employee,
        AdministrativeOrderDetail $detail,
        AdministrativeOrder $order,
        Carbon $executionDate,
        bool $shouldRecalculate = false
    ): array {
        // ✅ تحديد تاريخ المرحلة الجديدة حسب الإعدادات
        $newCareerStageDate = $this->determineAllowanceDate(
            $detail,
            $employee,
            $order,
            $executionDate
        );

        // تسجيل في سجل العلاوات
        AllowanceHistory::create([
            'employee_id'        => $employee->id,
            'from_career_stage'  => $detail->from_career_stage,
            'to_career_stage'    => $detail->to_career_stage,
            'job_grade_id'       => $detail->to_job_grade,
            'old_salary'         => $detail->old_salary,
            'new_salary'         => $detail->new_salary,
            'allowance_date'     => $newCareerStageDate,
            'effective_date'     => $executionDate,
            'notes'              => "تنفيذ أمر إداري رقم {$order->administrative_order_number}",
        ]);

        // ✅ تسجيل استخدام كتب الشكر أولاً (قبل حساب التاريخ القادم، وقبل تغيير career_stage_date)
        $this->recordAppreciationUsageForAllowance($employee, $order, $newCareerStageDate);

        $employee->update([
            'career_stage_id'      => $detail->to_career_stage,
            'nominal_salary'       => $detail->new_salary,
            'career_stage_date'    => $newCareerStageDate,
        ]);

        // ✅ نفس حساب إعادة الحساب العادية (بعد تسجيل السجل وكتب الشكر)
        $this->refreshCalculatedDates($employee);

        // ✅ إضافة حدث للمسار الوظيفي
        try {
            $this->careerTimelineService->addEvent($employee, [
                'event_type' => 'allowance',
                'from_job_grade' => $detail->from_job_grade,
                'to_job_grade' => $detail->to_job_grade,
                'from_career_stage' => $detail->from_career_stage,
                'to_career_stage' => $detail->to_career_stage,
                'old_salary' => $detail->old_salary,
                'new_salary' => $detail->new_salary,
                'administrative_order_id' => $order->id,
                'order_number' => $order->order_number ?? $order->administrative_order_number,
                'order_date' => $order->order_date ?? $order->administrative_order_date,
                'start_date' => $newCareerStageDate,
            ]);
        } catch (\Exception $e) {
            Log::warning("فشل إضافة حدث للمسار الوظيفي: " . $e->getMessage(), [
                'employee_id' => $employee->id,
                'order_id' => $order->id,
            ]);
        }

        return [
            'success' => true,
            'message' => 'تم تنفيذ العلاوة بنجاح',
        ];
    }

    /**
     * ⚡ تنفيذ ترفيع محسّن (مع حساب التاريخ التالي مباشرة)
     */
    private function executePromotionDetailOptimized(
        Employee $employee,
        AdministrativeOrderDetail $detail,
        AdministrativeOrder $order,
        Carbon $executionDate,
        bool $shouldRecalculate = false
    ): array {
        $oldJobGradeId = $employee->job_grade_id;
        $oldJobTitleId = $employee->job_title_id;

        // ✅ بداية الدرجة القديمة لازم تنحسب قبل تحديث job_grade_date (لتسجيل كتب الشكر)
        $oldGradeStartDate = $this->determineGradeStartDateForOldGrade($employee->id, $oldJobGradeId);

        // ✅ تحديد تاريخ الدرجة الجديدة حسب الإعدادات
        $newJobGradeDate = $this->determinePromotionDate(
            $detail,
            $employee,
            $order,
            $executionDate
        );

        $newJobTitleId = $this->promotionService->updateJobTitleOnPromotion(
            $employee,
            $detail->to_job_grade
        );

        $updateData = [
            'job_grade_id'           => $detail->to_job_grade,
            'career_stage_id'        => $detail->to_career_stage,
            'nominal_salary'         => $detail->new_salary,
            'job_grade_date'         => $newJobGradeDate,
            'career_stage_date'      => $newJobGradeDate,
        ];

        if ($newJobTitleId) {
            $updateData['job_title_id'] = $newJobTitleId;
        }

        $employee->update($updateData);

        PromotionHistory::create([
            'employee_id'        => $employee->id,
            'from_job_grade'     => $detail->from_job_grade,
            'to_job_grade'       => $detail->to_job_grade,
            'from_career_stage'  => $detail->from_career_stage,
            'to_career_stage'    => $detail->to_career_stage,
            'old_salary'         => $detail->old_salary,
            'new_salary'         => $detail->new_salary,
            'promotion_date'     => $newJobGradeDate,
            'promotion_type'     => 'regular',
            'order_number'       => $order->administrative_order_number,
            'order_date'         => $order->administrative_order_date,
            'notes'              => 'ترفيع دوري',
        ]);

        $this->recordAppreciationUsageForPromotion($employee, $order, $oldGradeStartDate, $oldJobGradeId);

        // ✅ نفس حساب إعادة الحساب العادية (بعد تحديث الدرجة وتسجيل السجل وكتب الشكر)
        $this->refreshCalculatedDates($employee);

        // ✅ إضافة حدث للمسار الوظيفي
        try {
            $this->careerTimelineService->addEvent($employee, [
                'event_type' => 'promotion',
                'from_job_grade' => $detail->from_job_grade,
                'to_job_grade' => $detail->to_job_grade,
                'from_career_stage' => $detail->from_career_stage,
                'to_career_stage' => $detail->to_career_stage,
                'from_job_title' => $oldJobTitleId,
                'to_job_title' => $newJobTitleId,
                'old_salary' => $detail->old_salary,
                'new_salary' => $detail->new_salary,
                'administrative_order_id' => $order->id,
                'order_number' => $order->administrative_order_number,
                'order_date' => $order->administrative_order_date,
                'start_date' => $newJobGradeDate,
            ]);
        } catch (\Exception $e) {
            Log::warning("فشل إضافة حدث للمسار الوظيفي: " . $e->getMessage(), [
                'employee_id' => $employee->id,
                'order_id' => $order->id,
            ]);
        }

        return [
            'success' => true,
            'message' => 'تم تنفيذ الترفيع بنجاح',
            'job_title_updated' => $newJobTitleId && $newJobTitleId !== $oldJobTitleId,
        ];
    }

    /**
     * ⚡ إعادة حساب الموظفين على دفعات باستخدام Queue Jobs
     *
     * @param array $employeeIds معرفات الموظفين المطلوب إعادة حسابهم
     * @param int $orderId معرف الأمر الإداري (للتتبع)
     * @param bool|null $async استخدام Queue (null = استخدام القيمة من config)
     */
    private function batchRecalculateEmployees(
        array $employeeIds,
        ?int $orderId = null,
        ?bool $async = null
    ): void {
        // ✅ استخدام القيمة من config إذا لم تُحدد
        $async = $async ?? config('hr.administrative_orders.use_queue_for_recalculation', true);

        $recalculationService = new EmployeeRecalculationService();

        if ($async) {
            // ✅ معالجة خلفية - إرسال Jobs للـ Queue
            $reason = $orderId ? "administrative_order:{$orderId}" : 'batch_execution';

            $result = $recalculationService->dispatchRecalculationJobs($employeeIds, $reason);

            Log::info("تم إرسال Jobs لإعادة حساب الموظفين", [
                'employee_count' => count($employeeIds),
                'jobs_dispatched' => $result['jobs_dispatched'],
                'order_id' => $orderId,
            ]);
        } else {
            // ⚠️ معالجة متزامنة (للحالات الخاصة فقط - غير مستحسن للأعداد الكبيرة)
            $chunkSize = config('hr.recalculation.batch_size', 100);
            $chunks = array_chunk($employeeIds, $chunkSize);

            foreach ($chunks as $chunk) {
                try {
                    foreach ($chunk as $employeeId) {
                        $recalculationService->recalculateSingleEmployee($employeeId);
                    }

                    // تحرير الذاكرة
                    unset($chunk);
                } catch (\Exception $e) {
                    Log::error("خطأ في إعادة حساب دفعة: " . $e->getMessage());
                }
            }
        }
    }

    /**
     * ✅ تحديد تاريخ الترفيع حسب الإعدادات
     *
     * @param AdministrativeOrderDetail $detail
     * @param Employee $employee
     * @param AdministrativeOrder $order
     * @param Carbon $executionDate
     * @return Carbon
     */
    private function determinePromotionDate(
        AdministrativeOrderDetail $detail,
        Employee $employee,
        AdministrativeOrder $order,
        Carbon $executionDate
    ): Carbon {
        $method = config('hr.administrative_orders.promotion_date_calculation_method', 'eligibility_date');

        switch ($method) {
            case 'order_date':
                // استخدام تاريخ إصدار الأمر الإداري
                if ($order->order_date) {
                    return Carbon::parse($order->order_date);
                }
                // إذا لم يكن هناك order_date، نستخدم تاريخ الإصدار للترفيعات
                if ($order->administrative_order_date) {
                    return Carbon::parse($order->administrative_order_date);
                }
                // Fallback لتاريخ الاستحقاق
                return $this->getEligibilityDateFallback($detail, $employee, $executionDate, 'promotion');

            case 'execution_date':
                // استخدام تاريخ التنفيذ
                return $executionDate;

            case 'eligibility_date':
            default:
                // استخدام تاريخ الاستحقاق (الطريقة الموصى بها)
                return $this->getEligibilityDateFallback($detail, $employee, $executionDate, 'promotion');
        }
    }

    /**
     * ✅ تحديد تاريخ العلاوة حسب الإعدادات
     *
     * @param AdministrativeOrderDetail $detail
     * @param Employee $employee
     * @param AdministrativeOrder $order
     * @param Carbon $executionDate
     * @return Carbon
     */
    private function determineAllowanceDate(
        AdministrativeOrderDetail $detail,
        Employee $employee,
        AdministrativeOrder $order,
        Carbon $executionDate
    ): Carbon {
        $method = config('hr.administrative_orders.allowance_date_calculation_method', 'eligibility_date');

        switch ($method) {
            case 'order_date':
                // استخدام تاريخ إصدار الأمر الإداري
                if ($order->order_date) {
                    return Carbon::parse($order->order_date);
                }
                // Fallback لتاريخ الاستحقاق
                return $this->getEligibilityDateFallback($detail, $employee, $executionDate, 'allowance');

            case 'execution_date':
                // استخدام تاريخ التنفيذ
                return $executionDate;

            case 'eligibility_date':
            default:
                // استخدام تاريخ الاستحقاق (الطريقة الموصى بها)
                return $this->getEligibilityDateFallback($detail, $employee, $executionDate, 'allowance');
        }
    }

    /**
     * ✅ الحصول على تاريخ الاستحقاق مع Fallback
     *
     * @param AdministrativeOrderDetail $detail
     * @param Employee $employee
     * @param Carbon $executionDate
     * @param string $type 'promotion' أو 'allowance'
     * @return Carbon
     */
    private function getEligibilityDateFallback(
        AdministrativeOrderDetail $detail,
        Employee $employee,
        Carbon $executionDate,
        string $type
    ): Carbon {
        // الأولوية الأولى: eligibility_date من التفاصيل
        if ($detail->eligibility_date) {
            return Carbon::parse($detail->eligibility_date);
        }

        // الأولوية الثانية: next_promotion_date أو next_allowance_date
        if ($type === 'promotion' && $employee->next_promotion_date) {
            return Carbon::parse($employee->next_promotion_date);
        }

        if ($type === 'allowance' && $employee->next_allowance_date) {
            return Carbon::parse($employee->next_allowance_date);
        }

        // الأولوية الأخيرة: تاريخ التنفيذ
        return $executionDate;
    }

    /**
     * حذف أمر (المسودات فقط)
     */
    public function deleteOrder(int $orderId): array
    {
        try {
            $order = AdministrativeOrder::findOrFail($orderId);

            if (!$order->isDraft()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن حذف الأمر، يمكن حذف المسودات فقط',
                ];
            }

            $order->delete();

            return [
                'success' => true,
                'message' => 'تم حذف الأمر بنجاح',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * إحصائيات الأوامر
     */
    public function getOrdersStatistics(): array
    {
        return [
            'allowances' => [
                'draft'    => AdministrativeOrder::allowances()->draft()->count(),
                'pending'  => AdministrativeOrder::allowances()->pending()->count(),
                'issued'   => AdministrativeOrder::allowances()->issued()->count(),
                'executed' => AdministrativeOrder::allowances()->executed()->count(),
            ],
            'promotions' => [
                'draft'    => AdministrativeOrder::promotions()->draft()->count(),
                'pending'  => AdministrativeOrder::promotions()->pending()->count(),
                'issued'   => AdministrativeOrder::promotions()->issued()->count(),
                'executed' => AdministrativeOrder::promotions()->executed()->count(),
            ],
        ];
    }

    // ========== مراحل الترفيع: المحضر ==========

    /**
     * ✅ إرسال الأمر للمحضر
     */
    public function sendToProtocol(int $orderId): array
    {
        try {
            $order = AdministrativeOrder::findOrFail($orderId);

            if (!$order->isDraft()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن إرسال الأمر، حالته ليست مسودة',
                ];
            }

            if ($order->order_type !== 'promotion') {
                return [
                    'success' => false,
                    'message' => 'هذه المرحلة خاصة بالترفيعات فقط',
                ];
            }

            $order->sendToProtocol();

            return [
                'success' => true,
                'message' => 'تم إرسال الأمر للمحضر بنجاح',
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في إرسال الأمر للمحضر: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * ✅ إنشاء المحضر
     */
    public function createProtocol(int $orderId, string $protocolNumber, $protocolDate): array
    {
        try {
            $order = AdministrativeOrder::findOrFail($orderId);

            // تبسيط: السماح بإنشاء المحضر من draft أو pending_protocol
            if (!$order->isDraft() && !$order->isPendingProtocol()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن إنشاء المحضر في هذه المرحلة',
                ];
            }

            $order->createProtocol($protocolNumber, $protocolDate);

            return [
                'success' => true,
                'message' => 'تم إنشاء المحضر بنجاح',
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في إنشاء المحضر: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    // ========== مراحل الترفيع: القرار ==========

    /**
     * ✅ إرسال الأمر للقرار
     */
    public function sendToDecision(int $orderId): array
    {
        try {
            $order = AdministrativeOrder::findOrFail($orderId);

            if (!$order->hasProtocol()) {
                return [
                    'success' => false,
                    'message' => 'يجب إنشاء المحضر أولاً',
                ];
            }

            $order->sendToDecision();

            return [
                'success' => true,
                'message' => 'تم إرسال الأمر للقرار بنجاح',
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في إرسال الأمر للقرار: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * ✅ إصدار القرار
     */
    public function issueDecision(int $orderId, string $decisionNumber, $decisionDate): array
    {
        try {
            $order = AdministrativeOrder::findOrFail($orderId);

            // تبسيط: السماح بإصدار القرار من protocol أو pending_decision
            if (!$order->hasProtocol() || $order->hasDecision()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن إصدار القرار في هذه المرحلة',
                ];
            }

            $order->issueDecision($decisionNumber, $decisionDate);

            return [
                'success' => true,
                'message' => 'تم إصدار القرار بنجاح',
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في إصدار القرار: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    // ========== مراحل الترفيع: الأمر الإداري ==========

    /**
     * ✅ إرسال للأمر الإداري
     */
    public function sendToAdministrativeOrder(int $orderId): array
    {
        try {
            $order = AdministrativeOrder::findOrFail($orderId);

            if (!$order->hasDecision()) {
                return [
                    'success' => false,
                    'message' => 'يجب إصدار القرار أولاً',
                ];
            }

            $order->sendToAdministrativeOrder();

            return [
                'success' => true,
                'message' => 'تم إرسال الأمر للأمر الإداري بنجاح',
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في إرسال الأمر للأمر الإداري: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * ✅ إصدار الأمر الإداري
     */
    public function issueAdministrativeOrder(int $orderId, string $orderNumber, $orderDate): array
    {
        try {
            $order = AdministrativeOrder::findOrFail($orderId);

            // تبسيط: السماح بإصدار الأمر الإداري إذا كان هناك قرار ولم يتم الإصدار بعد
            if (!$order->hasDecision() || $order->isIssued() || $order->isExecuted()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن إصدار الأمر الإداري في هذه المرحلة',
                ];
            }

            $order->issueAdministrativeOrder($orderNumber, $orderDate);

            return [
                'success' => true,
                'message' => 'تم إصدار الأمر الإداري بنجاح',
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في إصدار الأمر الإداري: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
