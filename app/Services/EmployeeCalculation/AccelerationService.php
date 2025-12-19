<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Employee\Job_Grade;
use App\Models\HR\AcademicPlacementAcceleration;
use App\Models\HR\AcademicPlacementOrderDetail;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * خدمة آلية التسريع وفق قرار (103) لاحتساب الشهادات الأولية
 *
 * آلية التسريع:
 * - الترقية كل سنتين إلى الدرجة التالية / المرحلة الأولى
 * - يشترط اشتراك الموظف في دورة تدريبية أصولية
 * - يستمر التسريع إلى حين وصول الموظف إلى الدرجة والمرحلة السابقة
 */
class AccelerationService
{
    protected AcademicPlacementService $placementService;

    public function __construct()
    {
        $this->placementService = new AcademicPlacementService();
    }

    /**
     * تحديد ما إذا كان الموظف مشمولاً بآلية التسريع
     *
     * @param Employee $employee
     * @param int $newGradeId الدرجة الجديدة بعد الاحتساب
     * @param int $newStageId المرحلة الجديدة بعد الاحتساب
     * @param int $newJobTitleId العنوان الوظيفي الجديد
     * @return array
     */
    public function determineAccelerationEligibility(
        Employee $employee,
        int $newGradeId,
        int $newStageId,
        int $newJobTitleId
    ): array {
        try {
            // ✅ استخدام الدرجة والمرحلة الحالية (قبل الاحتساب) وليس الجديدة
            $oldGradeId = $employee->job_grade_id;
            $oldStageId = $employee->career_stage_id;
            $oldJobTitleId = $employee->job_title_id;

            // ملاحظة مهمة: الأرقام الأقل = درجات أعلى (درجة 1 أعلى من درجة 10)

            // التحقق 1: إذا كانت الدرجة الجديدة أعلى أو مساوية (رقم أقل أو يساوي)
            // لا يستحق التسريع لأنه حصل على ترقية أو بقي في نفس الدرجة
            if ($newGradeId <= $oldGradeId) {
                return [
                    'eligible' => false,
                    'type' => 'no_acceleration',
                    'reason' => 'الدرجة الجديدة أعلى أو مساوية للدرجة الحالية - لا يحتاج تسريع',
                    'target_grade' => null,
                    'target_stage' => null,
                ];
            }

            // التحقق 2: الفئة الوظيفية
            $oldJobCategory = $this->getJobCategory($oldJobTitleId);
            $newJobCategory = $this->getJobCategory($newJobTitleId);

            // حالة 1: نفس الفئة الوظيفية → قد يستحق التسريع إذا كان هناك فرق في الدرجة
            // ✅ التحديث: نفس الفئة الوظيفية ولكن الدرجة الجديدة أدنى من القديمة
            if ($oldJobCategory === $newJobCategory && $newGradeId > $oldGradeId) {
                return [
                    'eligible' => true,
                    'type' => 'same_category',
                    'reason' => 'نفس الفئة الوظيفية - يمكن التسريع للعودة إلى الدرجة السابقة',
                    'target_grade' => $oldGradeId,  // ✅ الهدف هو الدرجة الحالية (قبل الاحتساب)
                    'target_stage' => $oldStageId,  // ✅ الهدف هو المرحلة الحالية (قبل الاحتساب)
                ];
            }

            // حالة 2: نفس الفئة الوظيفية ونفس الدرجة أو أعلى → لا يحتاج تسريع
            if ($oldJobCategory === $newJobCategory && $newGradeId <= $oldGradeId) {
                return [
                    'eligible' => false,
                    'type' => 'no_acceleration',
                    'reason' => 'نفس الفئة الوظيفية والدرجة مساوية أو أعلى - لا يحتاج تسريع',
                    'target_grade' => null,
                    'target_stage' => null,
                ];
            }

            // حالة 3: فئة وظيفية مختلفة + الدرجة الجديدة أدنى من القديمة
            // يُقترح التسريع (المستخدم يقرر نهائياً)
            // الموظف يبدأ من الحد الأدنى للشهادة ويمكن أن يُسرّع للعودة إلى درجته السابقة
            if ($oldJobCategory !== $newJobCategory && $newGradeId > $oldGradeId) {
                return [
                    'eligible' => true,
                    'type' => 'different_category',
                    'reason' => 'فئة وظيفية مختلفة - يمكن التسريع للعودة إلى الدرجة السابقة',
                    'target_grade' => $oldGradeId,  // ✅ الهدف هو الدرجة الحالية (قبل الاحتساب)
                    'target_stage' => $oldStageId,  // ✅ الهدف هو المرحلة الحالية (قبل الاحتساب)
                ];
            }

            // حالة 4: فئة وظيفية مختلفة ولكن الدرجة الجديدة أعلى أو مساوية
            return [
                'eligible' => false,
                'type' => 'no_acceleration',
                'reason' => 'لا يحتاج تسريع',
                'target_grade' => null,
                'target_stage' => null,
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في تحديد أهلية التسريع', [
                'employee_id' => $employee->id,
                'error' => $e->getMessage()
            ]);

            return [
                'eligible' => false,
                'type' => 'no_acceleration',
                'reason' => 'حدث خطأ: ' . $e->getMessage(),
                'target_grade' => null,
                'target_stage' => null,
            ];
        }
    }

    /**
     * الحصول على الفئة الوظيفية من العنوان الوظيفي
     * يمكن تطوير هذه الدالة حسب بنية النظام
     */
    protected function getJobCategory(int $jobTitleId): ?int
    {
        // استخدام job_category_id من جدول العناوين الوظيفية
        $jobTitle = \App\Models\Basic\Employee\Job_Title::find($jobTitleId);
        return $jobTitle ? $jobTitle->job_category_id : null;
    }

    /**
     * البحث عن العنوان الوظيفي المناسب حسب الفئة والدرجة
     * يستخدم JobTitleRule أولاً للحصول على العنوان الصحيح حسب القواعد المعتمدة
     *
     * @param int $currentJobTitleId العنوان الوظيفي الحالي
     * @param int $jobCategoryId الفئة الوظيفية
     * @param int $targetGradeId الدرجة الوظيفية المستهدفة
     * @return int|null معرف العنوان الوظيفي أو null إذا لم يتم العثور عليه
     */
    protected function findJobTitleByGradeAndCategory(int $currentJobTitleId, int $jobCategoryId, int $targetGradeId): ?int
    {
        // الطريقة 1: استخدام JobTitleRule للحصول على العنوان من القواعد المعتمدة
        $rule = \App\Models\HR\JobTitleRule::where('job_category_id', $jobCategoryId)
            ->where('job_grade_id', $targetGradeId)
            ->where('is_active', true)
            ->first();

        if ($rule && $rule->job_title_id) {
            Log::info('تم العثور على العنوان الوظيفي من JobTitleRule', [
                'rule_id' => $rule->id,
                'job_title_id' => $rule->job_title_id,
                'job_category_id' => $jobCategoryId,
                'job_grade_id' => $targetGradeId,
            ]);
            return $rule->job_title_id;
        }

        // الطريقة 2: البحث المباشر في job_title كحل احتياطي
        $jobTitle = \App\Models\Basic\Employee\Job_Title::where('job_category_id', $jobCategoryId)
            ->where('job_grade_id', $targetGradeId)
            ->first();

        if ($jobTitle) {
            Log::info('تم العثور على العنوان الوظيفي من job_title مباشرة', [
                'job_title_id' => $jobTitle->id,
                'job_category_id' => $jobCategoryId,
                'job_grade_id' => $targetGradeId,
            ]);
            return $jobTitle->id;
        }

        Log::warning('لم يتم العثور على العنوان الوظيفي المناسب', [
            'current_job_title_id' => $currentJobTitleId,
            'job_category_id' => $jobCategoryId,
            'target_grade_id' => $targetGradeId,
        ]);

        return null;
    }

    /**
     * حساب خطوات التسريع وإنشاء السجلات
     *
     * @param AcademicPlacementOrderDetail $detail
     * @param Carbon $eligibilityDate تاريخ الاستحقاق (تاريخ التخرج أو تاريخ الأمر الإداري)
     * @return array
     */
    public function createAccelerationSteps(
        AcademicPlacementOrderDetail $detail,
        Carbon $eligibilityDate
    ): array {
        try {
            DB::beginTransaction();

            $employee = $detail->employee;
            $startGrade = $detail->to_job_grade; // الدرجة التي بدأ منها بعد الاحتساب
            $targetGrade = $detail->target_job_grade; // الدرجة المستهدفة
            $targetStage = $detail->target_career_stage; // المرحلة المستهدفة

            if (!$detail->is_acceleration_eligible || !$targetGrade) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'الموظف غير مشمول بآلية التسريع'
                ];
            }

            $accelerations = [];
            $currentGrade = $startGrade;
            $step = 1;
            $currentEligibilityDate = $eligibilityDate->copy();

            // حساب خطوات التسريع: كل سنتين ترقية إلى الدرجة التالية / المرحلة الأولى
            // نقارن بـ > لأن الأرقام الأكبر = درجات أدنى (مثال: درجة 7 أدنى من درجة 5)
            // للترقية من درجة أدنى (7) إلى أعلى (5)، نطرح 1 من الرقم (7 → 6 → 5)
            while ($currentGrade > $targetGrade) {
                $nextGrade = $currentGrade - 1;

                if ($nextGrade < $targetGrade) {
                    $nextGrade = $targetGrade;
                }

                // حساب الراتب للدرجة الجديدة / المرحلة الأولى
                $toStageId = ($nextGrade == $targetGrade) ? $targetStage : 1;
                $fromSalary = $this->placementService->calculateNewSalary($currentGrade, 1);
                $toSalary = $this->placementService->calculateNewSalary($nextGrade, $toStageId);

                 // تاريخ الاستحقاق: كل سنتين من تاريخ التخرج (بما في ذلك الخطوة الأولى)
                $currentEligibilityDate->addYears(2);

                $acceleration = AcademicPlacementAcceleration::create([
                    'employee_id' => $employee->id,
                    'academic_placement_order_detail_id' => $detail->id,
                    'academic_placement_order_id' => $detail->academic_placement_order_id,
                    'acceleration_step' => $step,
                    'from_job_grade' => $currentGrade,
                    'to_job_grade' => $nextGrade,
                    'from_career_stage' => 1, // دائماً من المرحلة الأولى
                    'to_career_stage' => $toStageId,
                    'from_salary' => $fromSalary ?? 0,
                    'to_salary' => $toSalary ?? 0,
                    'eligibility_date' => $currentEligibilityDate->copy(),
                    'status' => 'pending',
                    'training_course_completed' => false,
                ]);

                $accelerations[] = $acceleration;

                $currentGrade = $nextGrade;
                $step++;
            }

            DB::commit();

            return [
                'success' => true,
                'message' => "تم إنشاء {$step} خطوة تسريع للموظف",
                'accelerations' => $accelerations,
                'steps_count' => count($accelerations),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في إنشاء خطوات التسريع', [
                'detail_id' => $detail->id,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ];
        }
    }

    /**
     * تنفيذ ترقية بالتسريع
     *
     * @param AcademicPlacementAcceleration $acceleration
     * @param Carbon|null $executionDate
     * @return array
     */
    public function executeAcceleration(
        AcademicPlacementAcceleration $acceleration,
        ?Carbon $executionDate = null
    ): array {
        try {
            // التحقق من الشروط
            if (!$acceleration->isEligible()) {
                return [
                    'success' => false,
                    'message' => 'لم يحن موعد هذه الترقية بعد'
                ];
            }

            if (!$acceleration->hasCompletedTraining()) {
                return [
                    'success' => false,
                    'message' => 'يجب إكمال الدورة التدريبية أولاً'
                ];
            }

            if ($acceleration->isExecuted()) {
                return [
                    'success' => false,
                    'message' => 'هذه الترقية تم تنفيذها مسبقاً'
                ];
            }

            DB::beginTransaction();

            $employee = $acceleration->employee;
            $executionDate = $executionDate ?? now();

            // الحصول على الفئة الوظيفية الحالية للموظف
            $currentJobCategory = $this->getJobCategory($employee->job_title_id);

            // البحث عن العنوان الوظيفي المناسب من نفس الفئة الوظيفية للدرجة الجديدة
            $newJobTitleId = null;
            if ($currentJobCategory) {
                $newJobTitleId = $this->findJobTitleByGradeAndCategory(
                    $employee->job_title_id,
                    $currentJobCategory,
                    $acceleration->to_job_grade
                );
            }

            // تحديث بيانات الموظف
            // تاريخ المرحلة = تاريخ استحقاق التسريع
            // تاريخ الدرجة = تاريخ استحقاق التسريع - (رقم المرحلة * سنة) + سنة (تأخير)
            $eligibilityDate = Carbon::parse($acceleration->eligibility_date);
            $careerStageDate = $eligibilityDate;
            $jobGradeDate = $eligibilityDate->copy()->subYears($acceleration->to_career_stage - 1);

            $updateData = [
                'job_grade_id' => $acceleration->to_job_grade,
                'career_stage_id' => $acceleration->to_career_stage,
                'nominal_salary' => $acceleration->to_salary,
                'job_grade_date' => $jobGradeDate,
                'career_stage_date' => $careerStageDate,
            ];

            // تحديث العنوان الوظيفي إذا تم العثور على عنوان مناسب
            if ($newJobTitleId) {
                $updateData['job_title_id'] = $newJobTitleId;

                Log::info('تحديث العنوان الوظيفي عند تنفيذ التسريع', [
                    'employee_id' => $employee->id,
                    'old_job_title_id' => $employee->job_title_id,
                    'new_job_title_id' => $newJobTitleId,
                    'job_category_id' => $currentJobCategory,
                    'new_job_grade_id' => $acceleration->to_job_grade,
                ]);
            } else {
                Log::warning('لم يتم العثور على عنوان وظيفي مناسب عند تنفيذ التسريع', [
                    'employee_id' => $employee->id,
                    'job_category_id' => $currentJobCategory,
                    'new_job_grade_id' => $acceleration->to_job_grade,
                ]);
            }

            $employee->update($updateData);

            // تحديث حالة الترقية
            $acceleration->update([
                'status' => 'executed',
                'execution_date' => $executionDate,
                'executed_by' => auth()->id(),
            ]);

            // إعادة حساب التواريخ المستقبلية
            $this->placementService->recalculateFutureDates($employee);

            DB::commit();

            $message = 'تم تنفيذ الترقية بالتسريع بنجاح';
            if ($newJobTitleId) {
                $message .= ' (تم تحديث العنوان الوظيفي تلقائياً)';
            }

            return [
                'success' => true,
                'message' => $message,
                'job_title_updated' => $newJobTitleId !== null,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في تنفيذ الترقية بالتسريع', [
                'acceleration_id' => $acceleration->id,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ];
        }
    }

    /**
     * تحديث حالة الدورة التدريبية
     *
     * @param AcademicPlacementAcceleration $acceleration
     * @param int|null $trainingCourseId
     * @return array
     */
    public function markTrainingCompleted(
        AcademicPlacementAcceleration $acceleration,
        ?int $trainingCourseId = null
    ): array {
        try {
            // التحقق من وجود الدورة وأنها متاحة
            if ($trainingCourseId) {
                $trainingCourse = \App\Models\Hr\TrainingCourse::find($trainingCourseId);

                if (!$trainingCourse) {
                    return [
                        'success' => false,
                        'message' => 'الدورة التدريبية غير موجودة'
                    ];
                }

                if (!$trainingCourse->isAvailable()) {
                    return [
                        'success' => false,
                        'message' => 'الدورة التدريبية غير متاحة أو منتهية'
                    ];
                }
            }

            $acceleration->update([
                'training_course_completed' => true,
                'training_course_id' => $trainingCourseId,
            ]);

            // تحديث الحالة إلى eligible إذا حان الموعد
            if ($acceleration->eligibility_date <= now() && $acceleration->status === 'pending') {
                $acceleration->update(['status' => 'eligible']);
            }

            return [
                'success' => true,
                'message' => 'تم تسجيل إكمال الدورة التدريبية'
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في تحديث حالة الدورة التدريبية', [
                'acceleration_id' => $acceleration->id,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ];
        }
    }

    /**
     * الحصول على الترقيات المستحقة للتنفيذ
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getEligibleAccelerations()
    {
        return AcademicPlacementAcceleration::with([
            'employee',
            'orderDetail',
            'order'
        ])
            ->eligible()
            ->trainingCompleted()
            ->where('status', '!=', 'executed')
            ->where('status', '!=', 'cancelled')
            ->orderBy('eligibility_date')
            ->get();
    }

    /**
     * الحصول على حالة التسريع لموظف معين
     *
     * @param int $employeeId
     * @return array
     */
    public function getEmployeeAccelerationStatus(int $employeeId): array
    {
        $accelerations = AcademicPlacementAcceleration::with([
            'fromJobGrade',
            'toJobGrade',
            'fromCareerStage',
            'toCareerStage'
        ])
            ->where('employee_id', $employeeId)
            ->orderBy('acceleration_step')
            ->get();

        if ($accelerations->isEmpty()) {
            return [
                'has_acceleration' => false,
                'accelerations' => [],
                'total_steps' => 0,
                'completed_steps' => 0,
                'pending_steps' => 0,
            ];
        }

        return [
            'has_acceleration' => true,
            'accelerations' => $accelerations,
            'total_steps' => $accelerations->count(),
            'completed_steps' => $accelerations->where('status', 'executed')->count(),
            'pending_steps' => $accelerations->whereIn('status', ['pending', 'eligible'])->count(),
        ];
    }

    /**
     * إلغاء خطوات التسريع لموظف
     *
     * @param int $detailId
     * @param string $reason
     * @return array
     */
    public function cancelAccelerationSteps(int $detailId, string $reason): array
    {
        try {
            DB::beginTransaction();

            $accelerations = AcademicPlacementAcceleration::where('academic_placement_order_detail_id', $detailId)
                ->whereIn('status', ['pending', 'eligible'])
                ->get();

            foreach ($accelerations as $acceleration) {
                $acceleration->update([
                    'status' => 'cancelled',
                    'notes' => $reason,
                ]);
            }

            DB::commit();

            return [
                'success' => true,
                'message' => "تم إلغاء {$accelerations->count()} خطوة تسريع"
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في إلغاء خطوات التسريع', [
                'detail_id' => $detailId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ];
        }
    }

    /**
     * تحديث حالة الترقيات إلى eligible عند حلول موعدها
     */
    public function updateEligibleStatus(): array
    {
        try {
            $updated = AcademicPlacementAcceleration::where('status', 'pending')
                ->where('eligibility_date', '<=', now())
                ->update(['status' => 'eligible']);

            return [
                'success' => true,
                'message' => "تم تحديث {$updated} ترقية إلى حالة مستحق"
            ];
        } catch (\Exception $e) {
            Log::error('خطأ في تحديث حالة الترقيات المستحقة', [
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ];
        }
    }

    /**
     * ✅ التحقق من وجود تسريع نشط للموظف
     *
     * @param Employee|int $employee الموظف أو معرفه
     * @return bool
     */
    public function hasActiveAcceleration($employee): bool
    {
        $employeeId = $employee instanceof Employee ? $employee->id : $employee;

        return AcademicPlacementAcceleration::where('employee_id', $employeeId)
            ->whereIn('status', ['pending', 'eligible'])
            ->exists();
    }

    /**
     * ✅ الحصول على تفاصيل التسريع النشط
     *
     * @param Employee|int $employee الموظف أو معرفه
     * @return array|null
     */
    public function getActiveAccelerationDetails($employee): ?array
    {
        $employeeId = $employee instanceof Employee ? $employee->id : $employee;

        $activeAcceleration = AcademicPlacementAcceleration::with([
            'fromJobGrade',
            'toJobGrade',
            'fromCareerStage',
            'toCareerStage'
        ])
            ->where('employee_id', $employeeId)
            ->whereIn('status', ['pending', 'eligible'])
            ->orderBy('acceleration_step')
            ->first();

        if (!$activeAcceleration) {
            return null;
        }

        return [
            'has_active_acceleration' => true,
            'next_step' => $activeAcceleration->acceleration_step,
            'eligibility_date' => $activeAcceleration->eligibility_date,
            'from_grade' => $activeAcceleration->from_job_grade,
            'to_grade' => $activeAcceleration->to_job_grade,
            'status' => $activeAcceleration->status,
            'training_completed' => $activeAcceleration->training_course_completed,
        ];
    }
}
