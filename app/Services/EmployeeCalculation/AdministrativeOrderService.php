<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\HR\AdministrativeOrder;
use App\Models\HR\AdministrativeOrderDetail;
use App\Models\HR\AllowanceHistory;
use App\Models\HR\PromotionHistory;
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
        $this->allowanceService = new AllowanceCalculationService();
        $this->promotionService = new PromotionCalculationService();
        $this->appreciationService = new AppreciationService();
    }

    /**
     * ✅ إنشاء قائمة مستحقي العلاوات
     */
    public function createAllowanceOrder(?array $employeeIds = null): array
    {
        try {
            DB::beginTransaction();

            // الحصول على الموظفين المستحقين
            $eligibleEmployees = $this->getEligibleEmployeesForAllowance($employeeIds);

            if ($eligibleEmployees->isEmpty()) {
                return [
                    'success' => false,
                    'message' => 'لا يوجد موظفين مستحقين للعلاوة حالياً'
                ];
            }

            // إنشاء الأمر الإداري
            $order = AdministrativeOrder::create([
                'order_type' => 'allowance',
                'status' => 'draft',
                'created_date' => now(),
                'created_by' => auth()->id(),
            ]);

            // إضافة تفاصيل الموظفين
            $detailsAdded = 0;
            foreach ($eligibleEmployees as $employee) {
                $calculationDetails = $this->allowanceService->getAllowanceCalculationDetails($employee);

                $detail = AdministrativeOrderDetail::create([
                    'administrative_order_id' => $order->id,
                    'employee_id' => $employee->id,
                    'from_career_stage' => $employee->career_stage_id,
                    'to_career_stage' => $employee->career_stage_id + 1,
                    'old_salary' => $employee->nominal_salary,
                    'new_salary' => $this->allowanceService->getSalaryFromScale(
                        $employee->job_grade_id,
                        $employee->career_stage_id + 1
                    ),
                    'eligibility_date' => $calculationDetails['next_allowance_date'],
                    'calculation_details' => $calculationDetails,
                    'status' => 'pending',
                ]);

                $detailsAdded++;
            }

            DB::commit();

            return [
                'success' => true,
                'order_id' => $order->id,
                'employees_count' => $detailsAdded,
                'message' => "تم إنشاء قائمة العلاوات بنجاح ({$detailsAdded} موظف)"
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في إنشاء قائمة العلاوات: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage()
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

            // الحصول على الموظفين المستحقين
            $eligibleEmployees = $this->getEligibleEmployeesForPromotion($employeeIds);

            if ($eligibleEmployees->isEmpty()) {
                return [
                    'success' => false,
                    'message' => 'لا يوجد موظفين مستحقين للترفيع حالياً'
                ];
            }

            // إنشاء الأمر الإداري
            $order = AdministrativeOrder::create([
                'order_type' => 'promotion',
                'status' => 'draft',
                'created_date' => now(),
                'created_by' => auth()->id(),
            ]);

            // إضافة تفاصيل الموظفين
            $detailsAdded = 0;
            foreach ($eligibleEmployees as $employee) {
                $calculationDetails = $this->promotionService->getPromotionCalculationDetails($employee);

                $newGrade = $employee->job_grade_id - 1;

                $detail = AdministrativeOrderDetail::create([
                    'administrative_order_id' => $order->id,
                    'employee_id' => $employee->id,
                    'from_job_grade' => $employee->job_grade_id,
                    'to_job_grade' => $newGrade,
                    'from_career_stage' => $employee->career_stage_id,
                    'to_career_stage' => 1,
                    'old_salary' => $employee->nominal_salary,
                    'new_salary' => $this->promotionService->getSalaryFromScale($newGrade, 1),
                    'eligibility_date' => $calculationDetails['next_promotion_date'],
                    'calculation_details' => $calculationDetails,
                    'status' => 'pending',
                ]);

                $detailsAdded++;
            }

            DB::commit();

            return [
                'success' => true,
                'order_id' => $order->id,
                'employees_count' => $detailsAdded,
                'message' => "تم إنشاء قائمة الترفيعات بنجاح ({$detailsAdded} موظف)"
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في إنشاء قائمة الترفيعات: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * ✅ الحصول على الموظفين المستحقين للعلاوة
     * 
     * يستخدم في:
     * 1. createAllowanceOrder() - للحفظ
     * 2. API Controller - للعرض فقط
     * 
     * @param array|null $employeeIds قائمة IDs محددة أو null لجميع الموظفين
     * @return Collection
     */
    public function getEligibleEmployeesForAllowance(?array $employeeIds = null)
    {
        $query = Employee::query();

        // تصفية أولية بناءً على شروط أساسية
        $query->whereNotNull('next_allowance_date')
            ->whereDate('next_allowance_date', '<=', now())
            ->where('career_stage_id', '<', 11);

        // إذا تم تحديد موظفين محددين
        if ($employeeIds && count($employeeIds) > 0) {
            $query->whereIn('id', $employeeIds);
        }

        // الحصول على الموظفين وتصفيتهم بدقة
        return $query->get()->filter(function ($employee) {
            return $this->allowanceService->isEligibleForAllowance($employee);
        });
    }

    /**
     * ✅ الحصول على الموظفين المستحقين للترفيع
     * 
     * يستخدم في:
     * 1. createPromotionOrder() - للحفظ
     * 2. API Controller - للعرض فقط
     * 
     * @param array|null $employeeIds قائمة IDs محددة أو null لجميع الموظفين
     * @return Collection
     */
    public function getEligibleEmployeesForPromotion(?array $employeeIds = null)
    {
        $query = Employee::query();

        // تصفية أولية بناءً على شروط أساسية
        $query->whereNotNull('next_promotion_date')
            ->whereDate('next_promotion_date', '<=', now())
            ->where('job_grade_id', '>', 1);

        // إذا تم تحديد موظفين محددين
        if ($employeeIds && count($employeeIds) > 0) {
            $query->whereIn('id', $employeeIds);
        }

        // الحصول على الموظفين وتصفيتهم بدقة
        return $query->get()->filter(function ($employee) {
            return $this->promotionService->isEligibleForPromotion($employee);
        });
    }

    /**
     * ✅ إرسال الأمر إلى الصادرة (تحويل من draft إلى pending)
     */
    public function sendToPending(int $orderId): array
    {
        try {
            $order = AdministrativeOrder::findOrFail($orderId);

            if (!$order->isDraft()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن إرسال الأمر، حالته ليست مسودة'
                ];
            }

            $order->markAsPending();

            return [
                'success' => true,
                'message' => 'تم إرسال الأمر إلى الصادرة بنجاح'
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في إرسال الأمر: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * ✅ إصدار الأمر (إضافة رقم وتاريخ من الصادرة)
     */
    public function issueOrder(int $orderId, string $orderNumber, $orderDate): array
    {
        try {
            $order = AdministrativeOrder::findOrFail($orderId);

            if (!$order->isPending()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن إصدار الأمر، يجب أن يكون في حالة معلق'
                ];
            }

            $order->issue($orderNumber, $orderDate);

            return [
                'success' => true,
                'message' => 'تم إصدار الأمر بنجاح'
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في إصدار الأمر: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * ✅ تنفيذ الأمر الإداري (تطبيق العلاوات/الترفيعات)
     */
    public function executeOrder(int $orderId, ?Carbon $executionDate = null): array
    {
        try {
            DB::beginTransaction();

            $order = AdministrativeOrder::with('details.employee')->findOrFail($orderId);

            if (!$order->isIssued()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن تنفيذ الأمر، يجب أن يكون صادراً'
                ];
            }

            $executionDate = $executionDate ?? now();
            $executed = 0;
            $failed = 0;
            $errors = [];

            foreach ($order->details as $detail) {
                if ($detail->isExecuted()) {
                    continue; // تم تنفيذه مسبقاً
                }

                $result = $this->executeOrderDetail($detail, $order, $executionDate);

                if ($result['success']) {
                    $detail->markAsExecuted();
                    $executed++;
                } else {
                    $failed++;
                    $errors[] = [
                        'employee_id' => $detail->employee_id,
                        'employee_name' => $detail->employee->full_name,
                        'error' => $result['message']
                    ];
                }
            }

            // تحديث حالة الأمر
            if ($failed === 0) {
                $order->execute($executionDate);
            }

            DB::commit();

            return [
                'success' => true,
                'executed' => $executed,
                'failed' => $failed,
                'errors' => $errors,
                'message' => "تم تنفيذ الأمر: {$executed} نجح، {$failed} فشل"
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في تنفيذ الأمر: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage()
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
            } else {
                return $this->executePromotionDetail($employee, $detail, $order, $executionDate);
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * تنفيذ علاوة
     */
    private function executeAllowanceDetail(
        Employee $employee,
        AdministrativeOrderDetail $detail,
        AdministrativeOrder $order,
        Carbon $executionDate
    ): array {
        // تحديث بيانات الموظف
        $employee->update([
            'career_stage_id' => $detail->to_career_stage,
            'nominal_salary' => $detail->new_salary,
            'career_stage_date' => $executionDate,
        ]);

        // تسجيل في سجل العلاوات
        AllowanceHistory::create([
            'employee_id' => $employee->id,
            'from_career_stage' => $detail->from_career_stage,
            'to_career_stage' => $detail->to_career_stage,
            'job_grade_id' => $employee->job_grade_id,
            'old_salary' => $detail->old_salary,
            'new_salary' => $detail->new_salary,
            'allowance_date' => $executionDate,
            'effective_date' => $executionDate,
            'notes' => "أمر إداري رقم {$order->order_number}",
        ]);

        // ✅ تسجيل استخدام كتب الشكر
        $currentYear = $executionDate->year;
        $this->appreciationService->recordLetterUsageForOrder(
            $employee,
            $currentYear,
            'allowance',
            $order->id
        );

        // إعادة حساب التواريخ
        $recalculationService = new EmployeeRecalculationService();
        $recalculationService->recalculateSingleEmployee($employee->id);

        return [
            'success' => true,
            'message' => 'تم تنفيذ العلاوة بنجاح'
        ];
    }

    /**
     * تنفيذ ترفيع
     */
    private function executePromotionDetail(
        Employee $employee,
        AdministrativeOrderDetail $detail,
        AdministrativeOrder $order,
        Carbon $executionDate
    ): array {
        // تحديث بيانات الموظف
        $employee->update([
            'job_grade_id' => $detail->to_job_grade,
            'career_stage_id' => $detail->to_career_stage,
            'nominal_salary' => $detail->new_salary,
            'job_grade_date' => $executionDate,
            'career_stage_date' => $executionDate,
            'carried_service_months' => 0, // تصفير الفترة المدورة
        ]);

        // تسجيل في سجل الترفيعات
        PromotionHistory::create([
            'employee_id' => $employee->id,
            'from_job_grade' => $detail->from_job_grade,
            'to_job_grade' => $detail->to_job_grade,
            'from_career_stage' => $detail->from_career_stage,
            'to_career_stage' => $detail->to_career_stage,
            'old_salary' => $detail->old_salary,
            'new_salary' => $detail->new_salary,
            'promotion_date' => $executionDate,
            'order_number' => $order->order_number,
            'order_date' => $order->order_date,
            'notes' => "أمر إداري رقم {$order->order_number}",
        ]);

        // ✅ تسجيل استخدام كتب الشكر
        $currentYear = $executionDate->year;
        $this->appreciationService->recordLetterUsageForOrder(
            $employee,
            $currentYear,
            'promotion',
            $order->id
        );

        // إعادة حساب التواريخ
        $recalculationService = new EmployeeRecalculationService();
        $recalculationService->recalculateSingleEmployee($employee->id);

        return [
            'success' => true,
            'message' => 'تم تنفيذ الترفيع بنجاح'
        ];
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
                    'message' => 'لا يمكن حذف الأمر، يمكن حذف المسودات فقط'
                ];
            }

            $order->delete();

            return [
                'success' => true,
                'message' => 'تم حذف الأمر بنجاح'
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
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
                'draft' => AdministrativeOrder::allowances()->draft()->count(),
                'pending' => AdministrativeOrder::allowances()->pending()->count(),
                'issued' => AdministrativeOrder::allowances()->issued()->count(),
                'executed' => AdministrativeOrder::allowances()->executed()->count(),
            ],
            'promotions' => [
                'draft' => AdministrativeOrder::promotions()->draft()->count(),
                'pending' => AdministrativeOrder::promotions()->pending()->count(),
                'issued' => AdministrativeOrder::promotions()->issued()->count(),
                'executed' => AdministrativeOrder::promotions()->executed()->count(),
            ],
        ];
    }
}
