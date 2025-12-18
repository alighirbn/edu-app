<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\HR\AcademicPlacementOrder;
use App\Models\HR\AcademicPlacementOrderDetail;
use App\Models\HR\AcademicPlacementHistory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AcademicPlacementOrderService
{
    protected AcademicPlacementService $placementService;

    public function __construct()
    {
        $this->placementService = new AcademicPlacementService();
    }

    /**
     * ✅ إنشاء قائمة احتساب شهادة جديدة
     */
    public function createPlacementOrder(
        array $employeeData,
        string $placementType = 'all' // 'all' أو 'higher_only'
    ): array {
        try {
            DB::beginTransaction();

            $order = AcademicPlacementOrder::create([
                'status' => 'draft',
                'created_date' => now(),
                'created_by' => auth()->id(),
                'placement_type' => $placementType,
            ]);

            $successCount = 0;
            $failedCount = 0;

            foreach ($employeeData as $data) {
                $employee = Employee::find($data['employee_id']);

                if (!$employee) {
                    $failedCount++;
                    continue;
                }

                // حساب البيانات الجديدة
                $placementResult = $this->placementService->calculateAcademicPlacement(
                    $employee,
                    $data['academic_achievement_id'],
                    Carbon::parse($data['graduation_date'])
                );

                if (!$placementResult['success']) {
                    $failedCount++;
                    Log::warning('فشل حساب احتساب الشهادة للموظف', [
                        'employee_id' => $employee->id,
                        'error' => $placementResult['message']
                    ]);
                    continue;
                }

                // استخدام البيانات المختارة من المستخدم
                $newJobTitleId = isset($data['new_job_title_id']) ? $data['new_job_title_id'] : $placementResult['new_job_title_id'];
                $newJobGradeId = isset($data['new_job_grade_id']) ? $data['new_job_grade_id'] : $placementResult['new_grade_id'];
                $newCareerStageId = isset($data['new_career_stage_id']) ? $data['new_career_stage_id'] : $placementResult['new_stage_id'];

                // حساب الراتب الجديد بناءً على الدرجة والمرحلة المختارة
                $newSalary = $this->placementService->calculateNewSalary($newJobGradeId, $newCareerStageId);
                if (!$newSalary) {
                    $newSalary = $placementResult['new_salary']; // استخدام الراتب المحسوب إذا لم يتم العثور على الراتب
                }

                // ✅ معلومات التسريع - يحددها المستخدم أو يستخدم الاقتراح التلقائي
                $acceleration = $placementResult['acceleration'] ?? null;

                // إذا حدد المستخدم الأهلية يدوياً، نستخدمها، وإلا نستخدم الاقتراح
                if (isset($data['is_acceleration_eligible'])) {
                    // المستخدم حدد يدوياً
                    $isAccelerationEligible = $data['is_acceleration_eligible'];
                    $accelerationType = $data['acceleration_type'] ?? 'no_acceleration';
                    $targetGrade = $data['target_job_grade'] ?? null;
                    $targetStage = $data['target_career_stage'] ?? null;
                    $accelerationNotes = 'تم التحديد يدوياً من قبل المستخدم';
                } else {
                    // استخدام الاقتراح التلقائي
                    $isAccelerationEligible = $acceleration && $acceleration['eligible'];
                    $accelerationType = $acceleration['type'] ?? 'no_acceleration';
                    $targetGrade = $acceleration['target_grade'] ?? null;
                    $targetStage = $acceleration['target_stage'] ?? null;
                    $accelerationNotes = $acceleration['reason'] ?? null;
                }

                // إنشاء التفاصيل
                $detail = AcademicPlacementOrderDetail::create([
                    'academic_placement_order_id' => $order->id,
                    'employee_id' => $employee->id,
                    'from_job_grade' => $placementResult['old_grade_id'],
                    'to_job_grade' => $newJobGradeId,
                    'from_career_stage' => $placementResult['old_stage_id'],
                    'to_career_stage' => $newCareerStageId,
                    'from_job_title' => $placementResult['old_job_title_id'],
                    'to_job_title' => $newJobTitleId,
                    'old_salary' => $placementResult['old_salary'],
                    'new_salary' => $newSalary,
                    'eligibility_date' => $placementResult['graduation_date'],
                    'academic_achievement_id' => $data['academic_achievement_id'],
                    'graduation_date' => $placementResult['graduation_date'],
                    // ✅ حقول التسريع وفق قرار (103) - يحددها المستخدم
                    'is_acceleration_eligible' => $isAccelerationEligible,
                    'acceleration_type' => $accelerationType,
                    'acceleration_eligibility_date' => $isAccelerationEligible ? $placementResult['graduation_date'] : null,
                    'target_job_grade' => $targetGrade,
                    'target_career_stage' => $targetStage,
                    'acceleration_notes' => $accelerationNotes,
                ]);

                $successCount++;
            }

            if ($successCount === 0) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'لم يتم إضافة أي موظف للقائمة'
                ];
            }

            $order->update(['employee_count' => $successCount]);

            DB::commit();

            return [
                'success' => true,
                'message' => "تم إنشاء قائمة احتساب الشهادة بنجاح ({$successCount} موظف)",
                'order_id' => $order->id,
                'success_count' => $successCount,
                'failed_count' => $failedCount,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في إنشاء قائمة احتساب الشهادة: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ];
        }
    }

    /**
     * ✅ إرسال للمحضر
     */
    public function sendToProtocol(int $orderId): array
    {
        try {
            $order = AcademicPlacementOrder::findOrFail($orderId);

            if (!$order->isDraft()) {
                return [
                    'success' => false,
                    'message' => 'الأمر ليس في حالة مسودة'
                ];
            }

            $order->update([
                'status' => 'pending_protocol',
                'updated_at' => now()
            ]);

            return [
                'success' => true,
                'message' => 'تم إرسال الأمر للمحضر بنجاح'
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في إرسال الأمر للمحضر: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * ✅ إنشاء المحضر
     */
    public function createProtocol(int $orderId, string $protocolNumber, $protocolDate): array
    {
        try {
            $order = AcademicPlacementOrder::findOrFail($orderId);

            if (!$order->isDraft() && !$order->isPendingProtocol()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن إنشاء المحضر في هذه المرحلة'
                ];
            }

            $order->update([
                'protocol_number' => $protocolNumber,
                'protocol_date' => $protocolDate,
                'protocol_by' => auth()->id(),
                'status' => 'protocol',
                'updated_at' => now()
            ]);

            return [
                'success' => true,
                'message' => 'تم إنشاء المحضر بنجاح'
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في إنشاء المحضر: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * ✅ إرسال للقرار
     */
    public function sendToDecision(int $orderId): array
    {
        try {
            $order = AcademicPlacementOrder::findOrFail($orderId);

            if (!$order->hasProtocol()) {
                return [
                    'success' => false,
                    'message' => 'يجب إنشاء المحضر أولاً'
                ];
            }

            $order->update([
                'status' => 'pending_decision',
                'updated_at' => now()
            ]);

            return [
                'success' => true,
                'message' => 'تم إرسال الأمر للقرار بنجاح'
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في إرسال الأمر للقرار: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * ✅ إصدار القرار
     */
    public function issueDecision(int $orderId, string $decisionNumber, $decisionDate): array
    {
        try {
            $order = AcademicPlacementOrder::findOrFail($orderId);

            if (!$order->hasProtocol() || $order->hasDecision()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن إصدار القرار في هذه المرحلة'
                ];
            }

            $order->update([
                'decision_number' => $decisionNumber,
                'decision_date' => $decisionDate,
                'decision_by' => auth()->id(),
                'status' => 'decision',
                'updated_at' => now()
            ]);

            return [
                'success' => true,
                'message' => 'تم إصدار القرار بنجاح'
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في إصدار القرار: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * ✅ إرسال للأمر الإداري
     */
    public function sendToAdministrativeOrder(int $orderId): array
    {
        try {
            $order = AcademicPlacementOrder::findOrFail($orderId);

            if (!$order->hasDecision()) {
                return [
                    'success' => false,
                    'message' => 'يجب إصدار القرار أولاً'
                ];
            }

            $order->update([
                'status' => 'pending_order',
                'updated_at' => now()
            ]);

            return [
                'success' => true,
                'message' => 'تم إرسال للأمر الإداري بنجاح'
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في إرسال للأمر الإداري: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * ✅ إصدار الأمر الإداري
     */
    public function issueAdministrativeOrder(int $orderId, string $orderNumber, $orderDate): array
    {
        try {
            $order = AcademicPlacementOrder::findOrFail($orderId);

            if (!$order->hasDecision() || $order->isIssued() || $order->isExecuted()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن إصدار الأمر الإداري في هذه المرحلة'
                ];
            }

            $order->update([
                'administrative_order_number' => $orderNumber,
                'administrative_order_date' => $orderDate,
                'issued_by' => auth()->id(),
                'status' => 'issued',
                'updated_at' => now()
            ]);

            return [
                'success' => true,
                'message' => 'تم إصدار الأمر الإداري بنجاح'
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في إصدار الأمر الإداري: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * ✅ تنفيذ الأمر
     */
    public function executeOrder(int $orderId, ?Carbon $executionDate = null): array
    {
        try {
            $order = AcademicPlacementOrder::findOrFail($orderId);

            if (!$order->isIssued()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن تنفيذ الأمر، يجب أن يكون صادراً'
                ];
            }

            if ($order->isExecuted()) {
                return [
                    'success' => false,
                    'message' => 'هذا الأمر تم تنفيذه مسبقاً'
                ];
            }

            $executionDate = $executionDate ?? now();

            DB::beginTransaction();

            $details = $order->details()->with('employee')->get();
            $successCount = 0;
            $failedCount = 0;

            foreach ($details as $detail) {
                $result = $this->executeAcademicPlacementDetail(
                    $detail->employee,
                    $detail,
                    $order,
                    $executionDate
                );

                if ($result['success']) {
                    $successCount++;
                } else {
                    $failedCount++;
                    Log::warning('فشل تنفيذ احتساب الشهادة', [
                        'employee_id' => $detail->employee_id,
                        'error' => $result['message']
                    ]);
                }
            }

            $order->update([
                'status' => 'executed',
                'execution_date' => $executionDate,
                'executed_by' => auth()->id(),
                'updated_at' => now()
            ]);

            DB::commit();

            return [
                'success' => true,
                'message' => "تم تنفيذ الأمر بنجاح. نجح: {$successCount}، فشل: {$failedCount}",
                'success_count' => $successCount,
                'failed' => $failedCount
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في تنفيذ الأمر: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ];
        }
    }

    /**
     * ✅ تنفيذ احتساب الشهادة لموظف واحد
     */
    private function executeAcademicPlacementDetail(
        Employee $employee,
        AcademicPlacementOrderDetail $detail,
        AcademicPlacementOrder $order,
        Carbon $executionDate
    ): array {
        try {
            // تحديد تاريخ التخرج
            $graduationDate = $detail->graduation_date
                ? Carbon::parse($detail->graduation_date)
                : $executionDate;

            // تطبيق احتساب الشهادة
            $placementData = [
                'new_grade_id' => $detail->to_job_grade,
                'new_stage_id' => $detail->to_career_stage,
                'new_salary' => $detail->new_salary,
                'new_job_title_id' => $detail->to_job_title,
                'graduation_date' => $graduationDate->format('Y-m-d'),
            ];

            $success = $this->placementService->applyAcademicPlacement($employee, $placementData);

            if (!$success) {
                return [
                    'success' => false,
                    'message' => 'فشل تطبيق احتساب الشهادة'
                ];
            }

            // تحديث الشهادة في بيانات الموظف
            if ($detail->academic_achievement_id) {
                $employee->update([
                    'academic_achievement_id' => $detail->academic_achievement_id
                ]);
            }

            // تسجيل في سجل احتساب الشهادة
            $this->recordAcademicPlacementHistory($employee, $detail, $order, $graduationDate, $executionDate);

            // ✅ إنشاء خطوات التسريع وفق قرار (103) إذا كان مشمولاً
            if ($detail->is_acceleration_eligible) {
                $this->createAccelerationStepsForDetail($detail, $graduationDate);
            }

            return [
                'success' => true,
                'message' => 'تم تنفيذ احتساب الشهادة بنجاح'
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في تنفيذ احتساب الشهادة', [
                'employee_id' => $employee->id,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ];
        }
    }

    /**
     * ✅ تسجيل في سجل احتساب الشهادة
     */
    private function recordAcademicPlacementHistory(
        Employee $employee,
        AcademicPlacementOrderDetail $detail,
        AcademicPlacementOrder $order,
        Carbon $graduationDate,
        Carbon $executionDate
    ): void {
        try {
            AcademicPlacementHistory::create([
                'employee_id' => $employee->id,
                'from_job_grade' => $detail->from_job_grade,
                'to_job_grade' => $detail->to_job_grade,
                'from_career_stage' => $detail->from_career_stage,
                'to_career_stage' => $detail->to_career_stage,
                'from_job_title' => $detail->from_job_title,
                'to_job_title' => $detail->to_job_title,
                'old_salary' => $detail->old_salary,
                'new_salary' => $detail->new_salary,
                'academic_achievement_id' => $detail->academic_achievement_id,
                'graduation_date' => $graduationDate,
                'execution_date' => $executionDate,
                'academic_placement_order_id' => $order->id,
                'notes' => "احتساب شهادة - أمر إداري رقم {$order->administrative_order_number}",
            ]);
        } catch (\Exception $e) {
            Log::warning('فشل تسجيل السجل التاريخي لاحتساب الشهادة', [
                'employee_id' => $employee->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * ✅ حذف أمر (المسودات فقط)
     */
    public function deleteOrder(int $orderId): array
    {
        try {
            $order = AcademicPlacementOrder::findOrFail($orderId);

            if (!$order->isDraft()) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن حذف الأمر، يمكن حذف المسودات فقط'
                ];
            }

            DB::beginTransaction();

            // حذف التفاصيل
            $order->details()->delete();

            // حذف الأمر
            $order->delete();

            DB::commit();

            return [
                'success' => true,
                'message' => 'تم حذف الأمر بنجاح'
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في حذف الأمر: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * ✅ الحصول على الموظفين المؤهلين
     */
    public function getEligibleEmployees(?array $employeeIds = null, string $placementType = 'all', ?string $search = null)
    {
        if ($placementType === 'higher_only') {
            return $this->placementService->getEligibleForHigherDegrees($employeeIds, $search);
        }

        return $this->placementService->getEligibleForAllDegrees($employeeIds, $search);
    }

    /**
     * ✅ إنشاء خطوات التسريع وفق قرار (103)
     */
    private function createAccelerationStepsForDetail(
        AcademicPlacementOrderDetail $detail,
        Carbon $graduationDate
    ): void {
        try {
            $accelerationService = new AccelerationService();

            // تحديد تاريخ الاستحقاق (تاريخ التخرج أو تاريخ الأمر الإداري)
            $eligibilityDate = $detail->acceleration_eligibility_date
                ? Carbon::parse($detail->acceleration_eligibility_date)
                : $graduationDate;

            // إنشاء خطوات التسريع
            $result = $accelerationService->createAccelerationSteps($detail, $eligibilityDate);

            if (!$result['success']) {
                Log::warning('فشل إنشاء خطوات التسريع', [
                    'detail_id' => $detail->id,
                    'error' => $result['message']
                ]);
            }
        } catch (\Exception $e) {
            Log::error('خطأ في إنشاء خطوات التسريع', [
                'detail_id' => $detail->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}
