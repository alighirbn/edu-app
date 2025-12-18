<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Academic_Achievement;
use App\Models\Basic\Employee\Employee;
use App\Models\Financial\Salary_Scale;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AcademicPlacementService
{
    /**
     * حساب الدرجة والمرحلة الجديدة بناءً على الشهادة
     *
     * @param Employee $employee
     * @param int $academicAchievementId
     * @param Carbon $graduationDate
     * @return array
     */
    public function calculateAcademicPlacement(Employee $employee, int $academicAchievementId, Carbon $graduationDate): array
    {
        try {
            // جلب بيانات الشهادة
            $academicAchievement = Academic_Achievement::find($academicAchievementId);

            if (!$academicAchievement) {
                return [
                    'success' => false,
                    'message' => 'الشهادة غير موجودة'
                ];
            }

            // التحقق من الحد الأدنى للدرجة والمرحلة
            if (!$academicAchievement->min_job_grade_id || !$academicAchievement->min_career_stage_id) {
                return [
                    'success' => false,
                    'message' => 'الشهادة لا تحتوي على الحد الأدنى للدرجة والمرحلة'
                ];
            }

            $newGradeId = $academicAchievement->min_job_grade_id;
            $newStageId = $academicAchievement->min_career_stage_id;

            // حساب الراتب القديم من جدول الرواتب
            $oldSalary = $this->calculateNewSalary($employee->job_grade_id, $employee->career_stage_id);

            // إذا لم يتم العثور على الراتب القديم، استخدم الراتب الاسمي للموظف
            if (!$oldSalary) {
                $oldSalary = $employee->nominal_salary ?? 0;
            }

            // حساب الراتب الجديد
            $newSalary = $this->calculateNewSalary($newGradeId, $newStageId);

            if (!$newSalary) {
                return [
                    'success' => false,
                    'message' => 'لم يتم العثور على راتب للدرجة والمرحلة الجديدة'
                ];
            }

            // الحصول على العنوان الوظيفي الجديد (نفس العنوان الحالي أو حسب القواعد)
            $newJobTitleId = $this->determineNewJobTitle($employee, $newGradeId);

            // ✅ حساب معلومات التسريع وفق قرار (103)
            $accelerationService = new AccelerationService();
            $accelerationInfo = $accelerationService->determineAccelerationEligibility(
                $employee,
                $newGradeId,
                $newStageId,
                $newJobTitleId
            );

            return [
                'success' => true,
                'old_grade_id' => $employee->job_grade_id,
                'old_stage_id' => $employee->career_stage_id,
                'old_salary' => $oldSalary,
                'old_job_title_id' => $employee->job_title_id,
                'new_grade_id' => $newGradeId,
                'new_stage_id' => $newStageId,
                'new_salary' => $newSalary,
                'new_job_title_id' => $newJobTitleId,
                'graduation_date' => $graduationDate->format('Y-m-d'),
                // معلومات التسريع
                'acceleration' => $accelerationInfo,
            ];
        } catch (\Exception $e) {
            Log::error('Academic Placement Calculation Error', [
                'employee_id' => $employee->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء حساب احتساب الشهادة: ' . $e->getMessage()
            ];
        }
    }

    /**
     * حساب الراتب الجديد بناءً على الدرجة والمرحلة
     */
    public function calculateNewSalary(int $gradeId, int $stageId): ?float
    {
        $salaryScale = Salary_Scale::where('job_grade_id', $gradeId)
            ->where('career_stage_id', $stageId)
            ->first();

        return $salaryScale ? $salaryScale->salary : null;
    }

    /**
     * تحديد العنوان الوظيفي الجديد
     * يمكن تطوير هذه الدالة لاحقاً حسب قواعد النظام
     */
    protected function determineNewJobTitle(Employee $employee, int $newGradeId): int
    {
        // الآن: نحتفظ بنفس العنوان الوظيفي
        // يمكن تطويره لاحقاً لتغيير العنوان حسب الدرجة
        return $employee->job_title_id;
    }

    /**
     * تطبيق احتساب الشهادة على الموظف
     *
     * @param Employee $employee
     * @param array $placementData
     * @return bool
     */
    public function applyAcademicPlacement(Employee $employee, array $placementData): bool
    {
        try {
            DB::beginTransaction();

            // ✅ استخدام تاريخ التنفيذ (اليوم) وليس تاريخ التخرج
            // هذا هو التاريخ الفعلي لدخول الموظف في الدرجة والمرحلة الجديدة
            $effectiveDate = now()->format('Y-m-d');

            // تحديث بيانات الموظف
            $employee->update([
                'job_grade_id' => $placementData['new_grade_id'],
                'career_stage_id' => $placementData['new_stage_id'],
                'nominal_salary' => $placementData['new_salary'],
                'job_title_id' => $placementData['new_job_title_id'],
                'job_grade_date' => $effectiveDate, // ✅ تاريخ دخول الدرجة الجديدة (تاريخ التنفيذ)
                'career_stage_date' => $effectiveDate, // ✅ تاريخ دخول المرحلة الجديدة (تاريخ التنفيذ)
            ]);

            // إعادة حساب التواريخ المستقبلية
            $this->recalculateFutureDates($employee);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Apply Academic Placement Error', [
                'employee_id' => $employee->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * إعادة حساب تواريخ العلاوات والترفيعات بعد احتساب الشهادة
     */
    public function recalculateFutureDates(Employee $employee): void
    {
        // إعادة حساب تاريخ العلاوة القادمة
        $allowanceService = new AllowanceCalculationService();
        $nextAllowanceDate = $allowanceService->calculateNextAllowanceDate($employee);
        $employee->update(['next_allowance_date' => $nextAllowanceDate]);

        // إعادة حساب تاريخ الترفيع القادم
        $promotionService = new PromotionCalculationService();
        $nextPromotionDate = $promotionService->calculateNextPromotionDate($employee);
        $employee->update(['next_promotion_date' => $nextPromotionDate]);
    }

    /**
     * التحقق من صلاحية الموظف لاحتساب الشهادة
     *
     * @param Employee $employee
     * @param int $academicAchievementId
     * @return array
     */
    public function checkEligibility(Employee $employee, int $academicAchievementId): array
    {
        $academicAchievement = Academic_Achievement::find($academicAchievementId);

        if (!$academicAchievement) {
            return [
                'eligible' => false,
                'reason' => 'الشهادة غير موجودة'
            ];
        }

        // التحقق من أن الموظف لم يحصل على هذه الشهادة مسبقاً
        if ($employee->academic_achievement_id === $academicAchievementId) {
            return [
                'eligible' => false,
                'reason' => 'الموظف حاصل على هذه الشهادة بالفعل'
            ];
        }

        // التحقق من أن الشهادة الجديدة أعلى من الحالية
        $currentAchievement = Academic_Achievement::find($employee->academic_achievement_id);
        if ($currentAchievement && $currentAchievement->amount >= $academicAchievement->amount) {
            return [
                'eligible' => false,
                'reason' => 'الشهادة الجديدة يجب أن تكون أعلى من الشهادة الحالية'
            ];
        }

        // التحقق من أن درجة الموظف الحالية أقل من أو تساوي الحد الأدنى للشهادة الجديدة
        if ($employee->job_grade_id < $academicAchievement->min_job_grade_id) {
            return [
                'eligible' => false,
                'reason' => 'درجة الموظف الحالية أعلى من الحد الأدنى للشهادة'
            ];
        }

        return [
            'eligible' => true,
            'reason' => 'الموظف مؤهل لاحتساب الشهادة'
        ];
    }

    /**
     * احتساب الشهادات العليا فقط (ماجستير ودكتوراه)
     *
     * @param array $employeeIds
     * @param string|null $search
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getEligibleForHigherDegrees(array $employeeIds = null, ?string $search = null)
    {
        // الشهادات العليا: ماجستير (ID = 9) و دكتوراه (ID = 10)
        $higherDegreeIds = [9, 10];

        $query = Employee::query()
            ->with(['jobGrade', 'careerStage', 'jobTitle', 'facility', 'get_academic_achievement'])
            ->whereNotIn('academic_achievement_id', $higherDegreeIds)
            ->where('employee_status_id', 1); // 1 = على رأس العمل

        if ($employeeIds) {
            $query->whereIn('id', $employeeIds);
        }

        // إضافة البحث
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', '%' . $search . '%')
                    ->orWhere('job_number', 'like', '%' . $search . '%');
            });
        }

        return $query->get();
    }

    /**
     * احتساب جميع الشهادات
     *
     * @param array $employeeIds
     * @param string|null $search
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getEligibleForAllDegrees(array $employeeIds = null, ?string $search = null)
    {
        $query = Employee::query()
            ->with(['jobGrade', 'careerStage', 'jobTitle', 'facility', 'get_academic_achievement'])
            ->where('employee_status_id', 1); // 1 = على رأس العمل

        if ($employeeIds) {
            $query->whereIn('id', $employeeIds);
        }

        // إضافة البحث
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', '%' . $search . '%')
                    ->orWhere('job_number', 'like', '%' . $search . '%');
            });
        }

        return $query->get();
    }
}
