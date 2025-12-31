<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\Financial\Salary_Scale;
use App\Models\HR\AdministrativeOrder;
use App\Models\HR\AdministrativeOrderDetail;
use App\Models\HR\AllowanceHistory;
use App\Models\HR\PromotionHistory;
use App\Models\HR\AppreciationLetter;
use App\Models\HR\AppreciationLetterUsage;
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

    public function __construct()
    {
        $this->allowanceService    = new AllowanceCalculationService();
        $this->promotionService    = new PromotionCalculationService();
        $this->appreciationService = new AppreciationService();
        $this->penaltyService      = new PenaltyService();
        $this->promotionLimitService = new PromotionLimitService();
    }

    /**
     * ✅ تنفيذ علاوة - مع تسجيل استخدام كتب الشكر (محدّث مع حساب مباشر)
     */
    private function executeAllowanceDetail(
        Employee $employee,
        AdministrativeOrderDetail $detail,
        AdministrativeOrder $order,
        Carbon $executionDate
    ): array {
        // ✅ تحديد تاريخ المرحلة الجديدة حسب الإعدادات
        $newCareerStageDate = $this->determineAllowanceDate(
            $detail,
            $employee,
            $order,
            $executionDate
        );

        // ✅ حساب تاريخ العلاوة القادمة مباشرة
        $nextAllowanceDate = $this->calculateNextAllowanceDateInline(
            $employee,
            $detail->to_career_stage,
            $newCareerStageDate
        );

        // تحديث بيانات الموظف
        $employee->update([
            'career_stage_id'      => $detail->to_career_stage,
            'nominal_salary'       => $detail->new_salary,
            'career_stage_date'    => $newCareerStageDate, // ✅ تاريخ الاستحقاق وليس التنفيذ
            'next_allowance_date'  => $nextAllowanceDate,  // ✅ محسوب مباشرة
            'last_recalculation_date' => now(),
        ]);

        // تسجيل في سجل العلاوات
        AllowanceHistory::create([
            'employee_id'        => $employee->id,
            'from_career_stage'  => $detail->from_career_stage,
            'to_career_stage'    => $detail->to_career_stage,
            'job_grade_id'       => $detail->to_job_grade,
            'old_salary'         => $detail->old_salary,
            'new_salary'         => $detail->new_salary,
            'allowance_date'     => $newCareerStageDate, // ✅ تاريخ الاستحقاق
            'effective_date'     => $executionDate,      // تاريخ التنفيذ الفعلي
            'notes'              => "تنفيذ أمر إداري رقم {$order->order_number}",
        ]);

        // ✅ تسجيل استخدام كتب الشكر (استخدام تاريخ الاستحقاق)
        $this->recordAppreciationUsageForAllowance($employee, $order, $newCareerStageDate);

        // ✅ لا حاجة لإعادة الحساب المنفصلة - تم الحساب أعلاه

        return [
            'success' => true,
            'message' => 'تم تنفيذ العلاوة بنجاح',
        ];
    }

    /**
     * ✅ تنفيذ ترفيع - مع تسجيل استخدام كتب الشكر وتحديث العنوان الوظيفي (محدّث مع حساب مباشر)
     */
    private function executePromotionDetail(
        Employee $employee,
        AdministrativeOrderDetail $detail,
        AdministrativeOrder $order,
        Carbon $executionDate
    ): array {
        // ✅ حفظ معرف الدرجة والعنوان القديم قبل التحديث
        $oldJobGradeId = $employee->job_grade_id;
        $oldJobTitleId = $employee->job_title_id;

        // ✅ تحديد تاريخ الدرجة الجديدة حسب الإعدادات
        $newJobGradeDate = $this->determinePromotionDate(
            $detail,
            $employee,
            $order,
            $executionDate
        );

        // ✅ تحديث العنوان الوظيفي
        $newJobTitleId = $this->promotionService->updateJobTitleOnPromotion(
            $employee,
            $detail->to_job_grade
        );

        // ✅ حساب تاريخ الترفيع القادم مباشرة
        $nextPromotionDate = $this->calculateNextPromotionDateInline(
            $employee,
            $detail->to_job_grade,
            $detail->to_career_stage,
            $newJobGradeDate
        );

        // ✅ حساب تاريخ العلاوة القادمة بعد الترفيع
        $nextAllowanceDate = $this->calculateNextAllowanceDateInline(
            $employee,
            $detail->to_career_stage,
            $newJobGradeDate
        );

        // تحديث بيانات الموظف
        $updateData = [
            'job_grade_id'           => $detail->to_job_grade,
            'career_stage_id'        => $detail->to_career_stage,
            'nominal_salary'         => $detail->new_salary,
            'job_grade_date'         => $newJobGradeDate,
            'career_stage_date'      => $newJobGradeDate,
            'next_promotion_date'    => $nextPromotionDate,  // ✅ محسوب مباشرة
            'next_allowance_date'    => $nextAllowanceDate,  // ✅ محسوب مباشرة
            'last_recalculation_date' => now(),
        ];

        // ✅ إضافة العنوان الوظيفي الجديد إذا وُجد
        if ($newJobTitleId) {
            $updateData['job_title_id'] = $newJobTitleId;
        }

        $employee->update($updateData);

        // تسجيل في سجل الترفيعات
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
            'order_number'       => $order->order_number,
            'order_date'         => $order->order_date,
            'notes'              => 'ترفيع دوري',
        ]);

        // ✅ تسجيل استخدام كتب الشكر (باستخدام الدرجة القديمة وتاريخ الاستحقاق)
        $this->recordAppreciationUsageForPromotion($employee, $order, $newJobGradeDate, $oldJobGradeId);

        // ✅ لا حاجة لإعادة الحساب المنفصلة - تم الحساب أعلاه

        // ✅ Log التحديث
        if ($newJobTitleId && $newJobTitleId !== $oldJobTitleId) {
            Log::info("تم تحديث العنوان الوظيفي عند الترفيع", [
                'employee_id' => $employee->id,
                'old_job_title_id' => $oldJobTitleId,
                'new_job_title_id' => $newJobTitleId,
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
     * ✅ تسجيل استخدام كتب الشكر للعلاوة (محدّث)
     * 
     * @param Employee $employee
     * @param AdministrativeOrder $order
     * @param Carbon $executionDate
     */
    private function recordAppreciationUsageForAllowance(
        Employee $employee,
        AdministrativeOrder $order,
        Carbon $executionDate
    ): void {
        $year = $executionDate->year;

        // ✅ الحصول على كتب الشكر المنطبقة على الموظف لهذه السنة
        // الدالة ترجع مصفوفة من المصفوفات وليس كائنات
        $appreciationLettersArray = $this->appreciationService->getEmployeeAppreciationLetters(
            $employee,
            $year,
            'allowance'
        );

        foreach ($appreciationLettersArray as $letterData) {
            // ✅ letterData هي مصفوفة تحتوي على: id, title, letter_number, category, etc.
            $letterId = $letterData['id'];
            $letterCategory = $letterData['category'] === 'رئيس وزراء' ? 'prime_minister' : 'regular';

            // التحقق من عدم التسجيل المسبق
            if ($letterCategory === 'regular') {
                $alreadyRecorded = AppreciationLetterUsage::where('appreciation_letter_id', $letterId)
                    ->where('employee_id', $employee->id)
                    ->where('used_for', 'allowance')
                    ->where('year', $year)
                    ->exists();

                if ($alreadyRecorded) {
                    continue;
                }

                // ✅ تسجيل استخدام كتاب شكر عادي (مع الدرجة والمرحلة)
                AppreciationLetterUsage::create([
                    'appreciation_letter_id' => $letterId,
                    'employee_id' => $employee->id,
                    'administrative_order_id' => $order->id,
                    'used_for' => 'allowance',
                    'used_date' => $executionDate,
                    'year' => $year,
                    'used_at_grade' => $employee->job_grade_id,
                    'used_at_stage' => $employee->career_stage_id,
                    'months_credited' => 1,
                    'selected_by_user' => false,
                ]);
            } else {
                // ✅ كتاب رئيس وزراء (استخدام الجدول الموحد)
                $pmUsed = AppreciationLetterUsage::hasUsedPmLetterInYear(
                    $employee->id,
                    $year,
                    'allowance'
                );

                if (!$pmUsed) {
                    AppreciationLetterUsage::create([
                        'appreciation_letter_id' => $letterId,
                        'employee_id' => $employee->id,
                        'administrative_order_id' => $order->id,
                        'used_for' => 'allowance',
                        'used_date' => $executionDate,
                        'year' => $year,
                        'used_at_grade' => $employee->job_grade_id,
                        'used_at_stage' => $employee->career_stage_id,
                        'months_credited' => 6, // كتب رئيس الوزراء = 6 أشهر
                        'selected_by_user' => false,
                    ]);
                }
            }
        }
    }

    /**
     * ✅ تسجيل استخدام كتب الشكر للترفيع (محدّث)
     * 
     * @param Employee $employee
     * @param AdministrativeOrder $order
     * @param Carbon $executionDate
     * @param int $oldJobGradeId معرف الدرجة القديمة (قبل التحديث)
     */
    private function recordAppreciationUsageForPromotion(
        Employee $employee,
        AdministrativeOrder $order,
        Carbon $executionDate,
        int $oldJobGradeId
    ): void {
        // تحديد تاريخ بداية الدرجة القديمة
        $gradeStartDate = $this->determineGradeStartDateForOldGrade($employee->id, $oldJobGradeId);

        // ✅ الحصول على جميع السنوات من بداية الدرجة حتى الآن
        $startYear = $gradeStartDate->year;
        $endYear = $executionDate->year;

        // ✅ تسجيل كتب الشكر لكل سنة في هذه الفترة
        for ($year = $startYear; $year <= $endYear; $year++) {
            // ✅ الحصول على كتب الشكر المنطبقة لهذه السنة
            $appreciationLettersArray = $this->appreciationService->getEmployeeAppreciationLetters(
                $employee,
                $year,
                'promotion'
            );

            foreach ($appreciationLettersArray as $letterData) {
                $letterId = $letterData['id'];
                $letterCategory = $letterData['category'] === 'رئيس وزراء' ? 'prime_minister' : 'regular';

                // التحقق من عدم التسجيل المسبق
                if ($letterCategory === 'regular') {
                    $alreadyRecorded = AppreciationLetterUsage::where('appreciation_letter_id', $letterId)
                        ->where('employee_id', $employee->id)
                        ->where('used_for', 'promotion')
                        ->where('year', $year)
                        ->exists();

                    if ($alreadyRecorded) {
                        continue;
                    }

                    // ✅ تسجيل استخدام كتاب شكر عادي (مع الدرجة القديمة)
                    AppreciationLetterUsage::create([
                        'appreciation_letter_id' => $letterId,
                        'employee_id' => $employee->id,
                        'administrative_order_id' => $order->id,
                        'used_for' => 'promotion',
                        'used_date' => $executionDate,
                        'year' => $year,
                        'used_at_grade' => $oldJobGradeId, // الدرجة القديمة قبل الترفيع
                        'used_at_stage' => $employee->career_stage_id,
                        'months_credited' => 1,
                        'selected_by_user' => false,
                    ]);
                } else {
                    // ✅ كتاب رئيس وزراء (استخدام الجدول الموحد)
                    $pmUsed = AppreciationLetterUsage::hasUsedPmLetterInYear(
                        $employee->id,
                        $year,
                        'promotion'
                    );

                    if (!$pmUsed) {
                        AppreciationLetterUsage::create([
                            'appreciation_letter_id' => $letterId,
                            'employee_id' => $employee->id,
                            'administrative_order_id' => $order->id,
                            'used_for' => 'promotion',
                            'used_date' => $executionDate,
                            'year' => $year,
                            'used_at_grade' => $oldJobGradeId, // الدرجة القديمة قبل الترفيع
                            'used_at_stage' => $employee->career_stage_id,
                            'months_credited' => 6, // كتب رئيس الوزراء = 6 أشهر
                            'selected_by_user' => false,
                        ]);
                    }
                }
            }
        }
    }

    /**
     * ✅ تحديد تاريخ بداية الدرجة (للدرجة الحالية)
     */
    private function determineGradeStartDate(Employee $employee): Carbon
    {
        $lastPromotion = PromotionHistory::where('employee_id', $employee->id)
            ->where('to_job_grade', $employee->job_grade_id)
            ->orderBy('promotion_date', 'desc')
            ->first();

        if ($lastPromotion) {
            return Carbon::parse($lastPromotion->promotion_date);
        }

        if ($employee->job_grade_date) {
            return Carbon::parse($employee->job_grade_date);
        }

        return Carbon::parse($employee->hiring_date);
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

        return Carbon::parse($employee->hiring_date);
    }

    /**
     * ✅ إنشاء قائمة مستحقي العلاوات
     *
     * ⚡ محسّن للأداء: جلب سلم الرواتب مرة واحدة فقط
     */
    public function createAllowanceOrder(?array $employeeIds = null): array
    {
        try {
            DB::beginTransaction();

            $result = $this->getEligibleEmployeesForAllowance($employeeIds);
            $eligibleEmployees = $result['employees'];

            if ($eligibleEmployees->isEmpty()) {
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

            DB::commit();

            if ($detailsAdded === 0) {
                return [
                    'success' => false,
                    'message' => 'تعذر إنشاء القائمة، لعدم توفر بيانات سلم رواتب مناسبة للموظفين المستحقين.',
                ];
            }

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
    public function createPromotionOrder(?array $employeeIds = null): array
    {
        try {
            DB::beginTransaction();

            $result = $this->getEligibleEmployeesForPromotion($employeeIds);
            $eligibleEmployees = $result['employees'];

            if ($eligibleEmployees->isEmpty()) {
                return [
                    'success' => false,
                    'message' => 'لا يوجد موظفين مستحقين للترفيع حالياً',
                ];
            }

            // ✅ فلترة الموظفين المستوفين لشرط الدورات فقط
            $eligibleWithTraining = $eligibleEmployees->filter(function ($employee) {
                return $employee->has_training_requirement === true;
            });

            // ✅ تحقق من وجود موظفين يفتقدون للدورات
            $withoutTraining = $eligibleEmployees->filter(function ($employee) {
                return $employee->has_training_requirement === false;
            });

            if ($eligibleWithTraining->isEmpty()) {
                $message = 'لا يوجد موظفين مستحقين مستوفين لشرط الدورات التدريبية.';
                if ($withoutTraining->isNotEmpty()) {
                    $message .= ' يوجد ' . $withoutTraining->count() . ' موظف يفتقد للدورات التدريبية.';
                }
                return [
                    'success' => false,
                    'message' => $message,
                ];
            }

            // ✅ تحذير إذا كان هناك موظفين تم استبعادهم
            $warningMessage = '';
            if ($withoutTraining->isNotEmpty()) {
                $warningMessage = ' (تم استبعاد ' . $withoutTraining->count() . ' موظف يفتقد للدورات التدريبية)';
            }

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

            DB::commit();

            if ($detailsAdded === 0) {
                return [
                    'success' => false,
                    'message' => 'تعذر إنشاء قائمة الترفيعات، لعدم توفر بيانات سلم رواتب مناسبة للموظفين المستحقين.',
                ];
            }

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
     * @return array ['employees' => Collection, 'total_count' => int]
     */
    public function getEligibleEmployeesForAllowance(?array $employeeIds = null, ?int $limit = null): array
    {
        // ✅ التصفية الأولية بالـ Database (استخدام البيانات المحسوبة مسبقاً)
        $query = Employee::query()
            ->whereNotNull('next_allowance_date')
            ->whereDate('next_allowance_date', '<=', now())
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
     * ✅ الحصول على الموظفين المستحقين للترفيع (محسّن للأداء)
     *
     * @param array|null $employeeIds تحديد موظفين معينين (اختياري)
     * @param int|null $limit عدد النتائج للعرض (null = الكل)
     * @return array ['employees' => Collection, 'total_count' => int, 'with_training_count' => int, 'without_training_count' => int]
     */
    public function getEligibleEmployeesForPromotion(?array $employeeIds = null, ?int $limit = null): array
    {
        // ✅ التصفية الأولية بالـ Database
        $query = Employee::query()
            ->with(['jobTitle', 'get_academic_achievement']) // ✅ تحميل العلاقات لتجنب N+1
            ->whereNotNull('next_promotion_date')
            ->whereDate('next_promotion_date', '<=', now())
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
            // ✅ التحقق من حدود الترفيع حسب الشهادة (جديد)
            if ($this->promotionLimitService->hasReachedMaxGrade($employee)) {
                continue; // تخطي الموظفين الذين وصلوا للحد الأقصى
            }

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
     * تنفيذ تفصيل واحد من الأمر
     */
    private function executeOrderDetail(
        AdministrativeOrderDetail $detail,
        AdministrativeOrder $order,
        Carbon $executionDate
    ): array {
        try {
            $employee = $detail->employee;

            if ($order->order_type === 'allowance') {
                return $this->executeAllowanceDetail($employee, $detail, $order, $executionDate);
            }

            return $this->executePromotionDetail($employee, $detail, $order, $executionDate);
        } catch (\Exception $e) {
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

        // ✅ حساب تاريخ العلاوة القادمة مباشرة (بدون خدمة منفصلة)
        $nextAllowanceDate = $this->calculateNextAllowanceDateInline(
            $employee,
            $detail->to_career_stage,
            $newCareerStageDate
        );

        // تحديث بيانات الموظف (مع التاريخ التالي)
        $employee->update([
            'career_stage_id'      => $detail->to_career_stage,
            'nominal_salary'       => $detail->new_salary,
            'career_stage_date'    => $newCareerStageDate,
            'next_allowance_date'  => $nextAllowanceDate, // ✅ محسوب مباشرة
            'last_recalculation_date' => now(),
        ]);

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

        // تسجيل استخدام كتب الشكر
        $this->recordAppreciationUsageForAllowance($employee, $order, $newCareerStageDate);

        // ✅ لا حاجة لإعادة الحساب المنفصلة - تم الحساب أعلاه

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

        // ✅ حساب تاريخ الترفيع القادم مباشرة
        $nextPromotionDate = $this->calculateNextPromotionDateInline(
            $employee,
            $detail->to_job_grade,
            $detail->to_career_stage,
            $newJobGradeDate
        );

        // ✅ حساب تاريخ العلاوة القادمة بعد الترفيع
        $nextAllowanceDate = $this->calculateNextAllowanceDateInline(
            $employee,
            $detail->to_career_stage,
            $newJobGradeDate
        );

        $updateData = [
            'job_grade_id'           => $detail->to_job_grade,
            'career_stage_id'        => $detail->to_career_stage,
            'nominal_salary'         => $detail->new_salary,
            'job_grade_date'         => $newJobGradeDate,
            'career_stage_date'      => $newJobGradeDate,
            'next_promotion_date'    => $nextPromotionDate,  // ✅ محسوب مباشرة
            'next_allowance_date'    => $nextAllowanceDate,  // ✅ محسوب مباشرة
            'last_recalculation_date' => now(),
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

        $this->recordAppreciationUsageForPromotion($employee, $order, $newJobGradeDate, $oldJobGradeId);

        // ✅ لا حاجة لإعادة الحساب المنفصلة - تم الحساب أعلاه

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
     * ⚡ حساب تاريخ العلاوة القادمة بشكل مباشر (Inline - محسّن)
     *
     * @param Employee $employee
     * @param int $newCareerStageId المرحلة الجديدة بعد العلاوة
     * @param Carbon $newCareerStageDate تاريخ المرحلة الجديدة
     * @return Carbon|null
     */
    private function calculateNextAllowanceDateInline(
        Employee $employee,
        int $newCareerStageId,
        Carbon $newCareerStageDate
    ): ?Carbon {
        // التحقق من قاعدة الدرجة
        $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);
        if (!$gradeRule) {
            return null;
        }

        // ✅ الحصول على الإعدادات من config
        $maxCareerStage = config('hr.allowances.max_career_stage', 11);
        $allowAfterMaxGrade = config('hr.allowances.allow_after_max_grade', true);

        // التحقق من عدد العلاوات في الدرجة
        $allowancesInGrade = AllowanceHistory::where('employee_id', $employee->id)
            ->where('job_grade_id', $employee->job_grade_id)
            ->count() + 1; // +1 لأننا أضفنا علاوة جديدة للتو

        // التحقق من الوصول للحد الأقصى
        if ($allowancesInGrade >= $gradeRule->max_allowances) {
            // التحقق من إمكانية الترفيع
            if ($employee->job_grade_id > 1 && $gradeRule->can_promote) {
                return null; // يحتاج ترفيع
            } elseif (!$allowAfterMaxGrade) {
                return null; // لا يسمح بعلاوة بعد الحد الأقصى
            }
        }

        // التحقق من المرحلة القصوى
        if ($newCareerStageId >= $maxCareerStage) {
            if ($employee->job_grade_id > 1 && $gradeRule->can_promote) {
                return null; // يحتاج ترفيع
            } elseif (!$allowAfterMaxGrade) {
                return null;
            }
        }

        // حساب الأشهر المطلوبة
        $baseMonths = 12;

        // حساب القدم من كتب الشكر (الكتب المضافة للسنة الحالية)
        $year = $newCareerStageDate->year;
        $advancementMonths = $this->appreciationService->calculateAdvancementMonths(
            $employee,
            $newCareerStageDate,
            'allowance',
            false // لا نتحقق من الاستخدام السابق لأنه للمستقبل
        );

        // حساب التأخير من العقوبات (مع فلترة بالدرجة والمرحلة الجديدة)
        $delayMonths = $this->penaltyService->calculateDelayMonths(
            $employee,
            $newCareerStageDate,
            'allowance',
            true,                           // applySeverestRule
            $employee->job_grade_id,        // فلترة بالدرجة
            $newCareerStageId               // فلترة بالمرحلة الجديدة
        );

        $totalMonths = $baseMonths - $advancementMonths + $delayMonths;

        // حساب التاريخ التالي
        $nextDate = $newCareerStageDate->copy()->addMonths($totalMonths);

        // تعديل حسب الإجازات (مع فلترة بالدرجة والمرحلة الجديدة)
        $leaveService = new LeaveService();
        $nextDate = $leaveService->adjustDateForLeaves(
            $nextDate,
            $employee,
            'allowance',
            null,                           // startDate
            $employee->job_grade_id,        // فلترة بالدرجة
            $newCareerStageId               // فلترة بالمرحلة الجديدة
        );

        return $nextDate;
    }

    /**
     * ⚡ حساب تاريخ الترفيع القادم بشكل مباشر (Inline - محسّن)
     *
     * @param Employee $employee
     * @param int $newJobGradeId الدرجة الجديدة بعد الترفيع
     * @param int $newCareerStageId المرحلة الجديدة بعد الترفيع
     * @param Carbon $newJobGradeDate تاريخ الدرجة الجديدة
     * @return Carbon|null
     */
    private function calculateNextPromotionDateInline(
        Employee $employee,
        int $newJobGradeId,
        int $newCareerStageId,
        Carbon $newJobGradeDate
    ): ?Carbon {
        // التحقق من إمكانية الترفيع التالي
        if ($newJobGradeId <= 1) {
            return null; // وصل لأعلى درجة
        }

        // التحقق من قاعدة الدرجة الجديدة
        $gradeRule = JobGradeRule::forGrade($newJobGradeId);
        if (!$gradeRule || !$gradeRule->can_promote) {
            return null;
        }

        // حساب الأشهر المطلوبة حسب قاعدة الدرجة
        $requiredMonths = $gradeRule->promotion_months ?? 48; // افتراضياً 4 سنوات

        // حساب القدم من كتب الشكر (لجميع السنوات من الآن للمستقبل)
        $advancementMonths = $this->appreciationService->calculateAdvancementMonths(
            $employee,
            $newJobGradeDate,
            'promotion',
            false
        );

        // حساب التأخير من العقوبات (مع فلترة بالدرجة الجديدة فقط)
        $delayMonths = $this->penaltyService->calculateDelayMonths(
            $employee,
            $newJobGradeDate,
            'promotion',
            true,                           // applySeverestRule
            $newJobGradeId,                 // فلترة بالدرجة الجديدة
            null                            // بدون فلترة بالمرحلة (للترفيع)
        );

        $totalMonths = $requiredMonths - $advancementMonths + $delayMonths;

        // حساب التاريخ التالي
        $nextDate = $newJobGradeDate->copy()->addMonths($totalMonths);

        // تعديل حسب الإجازات (مع فلترة بالدرجة الجديدة فقط)
        $leaveService = new LeaveService();
        $nextDate = $leaveService->adjustDateForLeaves(
            $nextDate,
            $employee,
            'promotion',
            null,                           // startDate
            $newJobGradeId,                 // فلترة بالدرجة الجديدة
            null                            // بدون فلترة بالمرحلة (للترفيع)
        );

        return $nextDate;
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
