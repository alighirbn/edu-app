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
use App\Models\HR\PmAppreciationUsage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdministrativeOrderService
{
    protected AllowanceCalculationService $allowanceService;
    protected PromotionCalculationService $promotionService;
    protected AppreciationService $appreciationService;

    public function __construct()
    {
        $this->allowanceService    = new AllowanceCalculationService();
        $this->promotionService    = new PromotionCalculationService();
        $this->appreciationService = new AppreciationService();
    }

    /**
     * ✅ تنفيذ علاوة - مع تسجيل استخدام كتب الشكر
     * 
     * ⚠️ مهم جداً: تاريخ المرحلة الجديدة يجب أن يكون تاريخ الاستحقاق الأصلي
     * وليس تاريخ التنفيذ، لضمان استمرارية حساب العلاوة التالية
     */
    private function executeAllowanceDetail(
        Employee $employee,
        AdministrativeOrderDetail $detail,
        AdministrativeOrder $order,
        Carbon $executionDate
    ): array {
        // ✅ تحديد تاريخ المرحلة الجديدة (تاريخ الاستحقاق الأصلي)
        $newCareerStageDate = $detail->eligibility_date
            ? Carbon::parse($detail->eligibility_date)
            : ($employee->next_allowance_date
                ? Carbon::parse($employee->next_allowance_date)
                : $executionDate);

        // تحديث بيانات الموظف
        $employee->update([
            'career_stage_id'   => $detail->to_career_stage,
            'nominal_salary'    => $detail->new_salary,
            'career_stage_date' => $newCareerStageDate, // ✅ تاريخ الاستحقاق وليس التنفيذ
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

        // إعادة حساب تواريخ الاستحقاق
        $recalculationService = new EmployeeRecalculationService();
        $recalculationService->recalculateSingleEmployee($employee->id);

        return [
            'success' => true,
            'message' => 'تم تنفيذ العلاوة بنجاح',
        ];
    }

    /**
     * ✅ تنفيذ ترفيع - مع تسجيل استخدام كتب الشكر وتحديث العنوان الوظيفي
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

        // ✅ تحديد تاريخ الدرجة الجديدة (تاريخ الاستحقاق الأصلي)
        $newJobGradeDate = $detail->eligibility_date
            ? Carbon::parse($detail->eligibility_date)
            : ($employee->next_promotion_date
                ? Carbon::parse($employee->next_promotion_date)
                : $executionDate);

        // ✅ تحديث العنوان الوظيفي
        $newJobTitleId = $this->promotionService->updateJobTitleOnPromotion(
            $employee,
            $detail->to_job_grade
        );

        // تحديث بيانات الموظف
        $updateData = [
            'job_grade_id'           => $detail->to_job_grade,
            'career_stage_id'        => $detail->to_career_stage,
            'nominal_salary'         => $detail->new_salary,
            'job_grade_date'         => $newJobGradeDate,
            'career_stage_date'      => $newJobGradeDate,
            'carried_service_months' => 0,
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

        // إعادة حساب تواريخ الاستحقاق
        $recalculationService = new EmployeeRecalculationService();
        $recalculationService->recalculateSingleEmployee($employee->id);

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

                // ✅ تسجيل استخدام كتاب شكر عادي
                AppreciationLetterUsage::create([
                    'appreciation_letter_id' => $letterId,
                    'employee_id' => $employee->id,
                    'administrative_order_id' => $order->id,
                    'used_for' => 'allowance',
                    'used_date' => $executionDate,
                    'year' => $year,
                    'months_credited' => 1,
                    'selected_by_user' => false,
                ]);
            } else {
                // ✅ كتاب رئيس وزراء
                $pmUsed = PmAppreciationUsage::where('employee_id', $employee->id)
                    ->where('year', $year)
                    ->where('used_for', 'allowance')
                    ->exists();

                if (!$pmUsed) {
                    PmAppreciationUsage::create([
                        'employee_id' => $employee->id,
                        'appreciation_letter_id' => $letterId,
                        'year' => $year,
                        'used_for' => 'allowance',
                        'administrative_order_id' => $order->id,
                        'used_date' => $executionDate,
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

                    // ✅ تسجيل استخدام كتاب شكر عادي
                    AppreciationLetterUsage::create([
                        'appreciation_letter_id' => $letterId,
                        'employee_id' => $employee->id,
                        'administrative_order_id' => $order->id,
                        'used_for' => 'promotion',
                        'used_date' => $executionDate,
                        'year' => $year,
                        'months_credited' => 1,
                        'selected_by_user' => false,
                    ]);
                } else {
                    // ✅ كتاب رئيس وزراء
                    $pmUsed = PmAppreciationUsage::where('employee_id', $employee->id)
                        ->where('year', $year)
                        ->where('used_for', 'promotion')
                        ->exists();

                    if (!$pmUsed) {
                        PmAppreciationUsage::create([
                            'employee_id' => $employee->id,
                            'appreciation_letter_id' => $letterId,
                            'year' => $year,
                            'used_for' => 'promotion',
                            'administrative_order_id' => $order->id,
                            'used_date' => $executionDate,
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
     */
    public function createAllowanceOrder(?array $employeeIds = null): array
    {
        try {
            DB::beginTransaction();

            $eligibleEmployees = $this->getEligibleEmployeesForAllowance($employeeIds);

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

            $detailsAdded = 0;

            foreach ($eligibleEmployees as $employee) {
                $calculationDetails = $this->allowanceService->getAllowanceCalculationDetails($employee);

                $fromCareerStage = $employee->career_stage_id;
                $toCareerStage   = $fromCareerStage + 1;

                $oldSalary = Salary_Scale::where('job_grade_id', $employee->job_grade_id)
                    ->where('career_stage_id', $fromCareerStage)
                    ->value('salary') ?? 0;

                $newSalary = Salary_Scale::where('job_grade_id', $employee->job_grade_id)
                    ->where('career_stage_id', $toCareerStage)
                    ->value('salary') ?? 0;

                if ($oldSalary == 0 || $newSalary == 0) {
                    Log::warning('لم يتم العثور على راتب في السلم لموظف في قائمة العلاوات', [
                        'employee_id'       => $employee->id,
                        'job_grade_id'      => $employee->job_grade_id,
                        'from_career_stage' => $fromCareerStage,
                        'to_career_stage'   => $toCareerStage,
                    ]);
                    continue;
                }

                AdministrativeOrderDetail::create([
                    'administrative_order_id' => $order->id,
                    'employee_id'             => $employee->id,
                    'from_job_grade'          => $employee->job_grade_id,
                    'to_job_grade'            => $employee->job_grade_id,
                    'from_career_stage'       => $fromCareerStage,
                    'to_career_stage'         => $toCareerStage,
                    'old_salary'              => $oldSalary,
                    'new_salary'              => $newSalary,
                    'salary_difference'       => $newSalary - $oldSalary,
                    'eligibility_date'        => $calculationDetails['next_allowance_date'] ?? null,
                    'calculation_details'     => $calculationDetails,
                    'status'                  => 'pending',
                ]);

                $detailsAdded++;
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
     */
    public function createPromotionOrder(?array $employeeIds = null): array
    {
        try {
            DB::beginTransaction();

            $eligibleEmployees = $this->getEligibleEmployeesForPromotion($employeeIds);

            if ($eligibleEmployees->isEmpty()) {
                return [
                    'success' => false,
                    'message' => 'لا يوجد موظفين مستحقين للترفيع حالياً',
                ];
            }

            $order = AdministrativeOrder::create([
                'order_type'   => 'promotion',
                'status'       => 'draft',
                'created_date' => now(),
                'created_by'   => auth()->id(),
            ]);

            $detailsAdded = 0;

            foreach ($eligibleEmployees as $employee) {
                $calculationDetails = $this->promotionService->getPromotionCalculationDetails($employee);

                $fromGrade = $employee->job_grade_id;
                $toGrade   = $fromGrade - 1;

                $fromCareerStage = $employee->career_stage_id;
                $toCareerStage   = 1;

                $oldSalary = Salary_Scale::where('job_grade_id', $fromGrade)
                    ->where('career_stage_id', $fromCareerStage)
                    ->value('salary') ?? 0;

                $newSalary = Salary_Scale::where('job_grade_id', $toGrade)
                    ->where('career_stage_id', $toCareerStage)
                    ->value('salary') ?? 0;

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

                AdministrativeOrderDetail::create([
                    'administrative_order_id' => $order->id,
                    'employee_id'             => $employee->id,
                    'from_job_grade'          => $fromGrade,
                    'to_job_grade'            => $toGrade,
                    'from_career_stage'       => $fromCareerStage,
                    'to_career_stage'         => $toCareerStage,
                    'old_salary'              => $oldSalary,
                    'new_salary'              => $newSalary,
                    'salary_difference'       => $newSalary - $oldSalary,
                    'eligibility_date'        => $calculationDetails['next_promotion_date'] ?? null,
                    'calculation_details'     => $calculationDetails,
                    'status'                  => 'pending',
                ]);

                $detailsAdded++;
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
                'message'          => "تم إنشاء قائمة الترفيعات بنجاح ({$detailsAdded} موظف)",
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
     */
    public function getEligibleEmployeesForAllowance(?array $employeeIds = null)
    {
        $query = Employee::query();

        $query->whereNotNull('next_allowance_date')
            ->whereDate('next_allowance_date', '<=', now())
            ->where('career_stage_id', '<', 11);

        if ($employeeIds && count($employeeIds) > 0) {
            $query->whereIn('id', $employeeIds);
        }

        return $query->get()->filter(function ($employee) {
            return $this->allowanceService->isEligibleForAllowance($employee);
        });
    }

    /**
     * ✅ الحصول على الموظفين المستحقين للترفيع
     */
    public function getEligibleEmployeesForPromotion(?array $employeeIds = null)
    {
        $query = Employee::query();

        $query->whereNotNull('next_promotion_date')
            ->whereDate('next_promotion_date', '<=', now())
            ->where('job_grade_id', '>', 1);

        if ($employeeIds && count($employeeIds) > 0) {
            $query->whereIn('id', $employeeIds);
        }

        return $query->get()->filter(function ($employee) {
            return $this->promotionService->isEligibleForPromotion($employee);
        });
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
     * ✅ إصدار الأمر
     */
    public function issueOrder(int $orderId, string $orderNumber, $orderDate): array
    {
        try {
            $order = AdministrativeOrder::findOrFail($orderId);

            if (!$order->isPending()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن إصدار الأمر، يجب أن يكون في حالة معلق',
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
     * ✅ تنفيذ الأمر الإداري
     */
    public function executeOrder(int $orderId, ?Carbon $executionDate = null): array
    {
        try {
            DB::beginTransaction();

            $order = AdministrativeOrder::with('details.employee')->findOrFail($orderId);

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

            foreach ($order->details as $detail) {
                if ($detail->isExecuted()) {
                    continue;
                }

                $result = $this->executeOrderDetail($detail, $order, $executionDate);

                if ($result['success']) {
                    $detail->markAsExecuted();
                    $executed++;
                } else {
                    $failed++;
                    $errors[] = [
                        'employee_id'   => $detail->employee_id,
                        'employee_name' => $detail->employee->full_name,
                        'error'         => $result['message'],
                    ];
                }
            }

            if ($failed === 0) {
                $order->execute($executionDate);
            }

            DB::commit();

            return [
                'success'  => true,
                'executed' => $executed,
                'failed'   => $failed,
                'errors'   => $errors,
                'message'  => "تم تنفيذ الأمر: {$executed} نجح، {$failed} فشل",
            ];
        } catch (\Exception $e) {
            DB::rollBack();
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
}
