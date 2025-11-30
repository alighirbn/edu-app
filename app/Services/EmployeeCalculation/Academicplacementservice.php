<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AcademicPlacementService
{
    /**
     * تسكين أكاديمي مع حساب الفترة المدورة والقدم
     * 
     * القواعد:
     * 1. تسكين في نفس الدرجة → الخدمة السابقة تستمر
     * 2. قدم ماجستير = 6 أشهر (حسب القانون العراقي)
     * 3. قدم دكتوراه = 12 شهر (حسب القانون العراقي)
     * 4. شرط القدم: التسكين ≥ الدرجة/المرحلة الحالية
     */
    public function placeEmployee(
        Employee $employee,
        int $newGradeId,
        int $newStageId,
        string $qualificationType,
        Carbon $placementDate
    ): array {
        DB::beginTransaction();

        try {
            $currentGrade = $employee->job_grade_id;
            $currentStage = $employee->career_stage_id;

            // حساب الخدمة الحالية
            $currentServiceMonths = $this->calculateServiceInCurrentGrade($employee);

            // نوع التسكين
            $isSameGrade = ($currentGrade === $newGradeId);

            // حساب الفترة المدورة والقدم
            if ($isSameGrade) {
                // نفس الدرجة → الخدمة تستمر
                $carriedService = $currentServiceMonths;
                $gradeStartDate = $employee->job_grade_date ?? $employee->hiring_date;
            } else {
                // درجة جديدة → بداية جديدة
                $carriedService = 0;
                $gradeStartDate = $placementDate;
            }

            // حساب القدم الأكاديمي
            $academicCredit = $this->calculateAcademicCredit(
                $currentGrade,
                $currentStage,
                $newGradeId,
                $newStageId,
                $qualificationType
            );

            // تحديث الموظف
            $employee->update([
                'previous_job_grade_id' => $currentGrade,
                'previous_career_stage_id' => $currentStage,
                'job_grade_id' => $newGradeId,
                'career_stage_id' => $newStageId,
                'carried_service_months' => $carriedService,
                'academic_credit_months' => $employee->academic_credit_months + $academicCredit,
                'last_academic_placement_date' => $placementDate,
                'job_grade_date' => $gradeStartDate,
            ]);

            DB::commit();

            return [
                'success' => true,
                'carried_service' => $carriedService,
                'academic_credit' => $academicCredit,
                'same_grade' => $isSameGrade,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    protected function calculateServiceInCurrentGrade(Employee $employee): int
    {
        $startDate = $employee->job_grade_date
            ? Carbon::parse($employee->job_grade_date)
            : Carbon::parse($employee->hiring_date);

        return $startDate->diffInMonths(now()) + $employee->carried_service_months;
    }

    protected function calculateAcademicCredit(
        int $currentGrade,
        int $currentStage,
        int $newGrade,
        int $newStage,
        string $qualificationType
    ): int {
        // التسكين أقل من الحالي → لا قدم
        if (
            $newGrade > $currentGrade ||
            ($newGrade === $currentGrade && $newStage < $currentStage)
        ) {
            return 0;
        }

        // ✅ القدم حسب نوع الشهادة (محدّث حسب القانون العراقي)
        return $qualificationType === 'masters' ? 6 : ($qualificationType === 'phd' ? 12 : 0);
    }

    /**
     * التحقق من أن الموظف يحتاج تسكين أكاديمي
     * 
     * الموظف يحتاج تسكين إذا:
     * 1. الشهادة الحالية أعلى من شهادة التعيين
     * 2. لم يتم تسكينه للشهادة الجديدة بعد
     */
    public function needsPlacement(Employee $employee): bool
    {
        // إذا ما عنده شهادة حالية، ما يحتاج تسكين
        if (!$employee->academic_achievement_id) {
            return false;
        }

        // إذا ما عنده شهادة تعيين، نعتبرها أقل شهادة (بكالوريوس مثلاً)
        $firstAchievement = $employee->first_academic_achievement_id ?? 1;

        // إذا الشهادة الحالية أعلى من شهادة التعيين
        if ($employee->academic_achievement_id > $firstAchievement) {
            // تحقق إذا تم التسكين قبل كذا
            // إذا last_academic_placement_date فارغة، يعني ما تسكن
            if (!$employee->last_academic_placement_date) {
                return true;
            }

            // أو إذا حصل على شهادة جديدة بعد آخر تسكين
            // (هذا يتطلب تاريخ الحصول على الشهادة - غير متوفر حالياً)
            // نفترض أنه إذا academic_achievement_id تغير، يحتاج تسكين جديد
        }

        return false;
    }

    /**
     * التحقق من أهلية الموظف للتسكين
     * 
     * @param Employee $employee
     * @param int $newGradeId الدرجة المقترحة
     * @param int $newStageId المرحلة المقترحة
     * @return array
     */
    public function canBePlaced(Employee $employee, int $newGradeId, int $newStageId): array
    {
        $currentGrade = $employee->job_grade_id;
        $currentStage = $employee->career_stage_id;

        // التحقق 1: التسكين يجب أن يكون أعلى أو مساوي للوضع الحالي
        if ($newGradeId > $currentGrade) {
            return [
                'can_place' => false,
                'reason' => 'لا يمكن التسكين في درجة أقل من الدرجة الحالية'
            ];
        }

        if ($newGradeId === $currentGrade && $newStageId < $currentStage) {
            return [
                'can_place' => false,
                'reason' => 'لا يمكن التسكين في مرحلة أقل من المرحلة الحالية في نفس الدرجة'
            ];
        }

        // التحقق 2: الموظف لديه شهادة أكاديمية
        if (!$employee->academic_achievement_id) {
            return [
                'can_place' => false,
                'reason' => 'الموظف ليس لديه شهادة أكاديمية'
            ];
        }

        // التحقق 3: الشهادة أعلى من شهادة التعيين
        $firstAchievement = $employee->first_academic_achievement_id ?? 1;
        if ($employee->academic_achievement_id <= $firstAchievement) {
            return [
                'can_place' => false,
                'reason' => 'الشهادة الحالية ليست أعلى من شهادة التعيين'
            ];
        }

        return [
            'can_place' => true,
            'reason' => null
        ];
    }

    /**
     * اقتراح التسكين الأنسب للموظف
     * 
     * @param Employee $employee
     * @param string $qualificationType (masters, phd)
     * @return array
     */
    public function suggestPlacement(Employee $employee, string $qualificationType): array
    {
        $currentGrade = $employee->job_grade_id;
        $currentStage = $employee->career_stage_id;

        // القواعد العامة للتسكين حسب الشهادة
        $suggestions = [];

        if ($qualificationType === 'masters') {
            // ✅ ماجستير: قدم 6 أشهر
            // عادة درجة واحدة أعلى أو مرحلتين في نفس الدرجة

            // اقتراح 1: درجة أعلى، مرحلة 1
            if ($currentGrade > 1) {
                $suggestions[] = [
                    'grade' => $currentGrade - 1,
                    'stage' => 1,
                    'description' => 'ترفيع لدرجة أعلى',
                    'academic_credit' => 6, // ✅ محدّث
                ];
            }

            // اقتراح 2: نفس الدرجة، مرحلتين أعلى
            if ($currentStage <= 9) {
                $suggestions[] = [
                    'grade' => $currentGrade,
                    'stage' => min(11, $currentStage + 2),
                    'description' => 'تسكين في نفس الدرجة',
                    'academic_credit' => 6, // ✅ محدّث
                ];
            }
        } elseif ($qualificationType === 'phd') {
            // ✅ دكتوراه: قدم 12 شهر
            // عادة درجتين أعلى أو 4 مراحل في نفس الدرجة

            // اقتراح 1: درجتين أعلى، مرحلة 1
            if ($currentGrade > 2) {
                $suggestions[] = [
                    'grade' => $currentGrade - 2,
                    'stage' => 1,
                    'description' => 'ترفيع لدرجتين أعلى',
                    'academic_credit' => 12, // ✅ محدّث
                ];
            }

            // اقتراح 2: درجة واحدة أعلى، مرحلة متقدمة
            if ($currentGrade > 1) {
                $suggestions[] = [
                    'grade' => $currentGrade - 1,
                    'stage' => 5,
                    'description' => 'ترفيع لدرجة أعلى مع مراحل متقدمة',
                    'academic_credit' => 12, // ✅ محدّث
                ];
            }

            // اقتراح 3: نفس الدرجة، 4 مراحل أعلى
            if ($currentStage <= 7) {
                $suggestions[] = [
                    'grade' => $currentGrade,
                    'stage' => min(11, $currentStage + 4),
                    'description' => 'تسكين في نفس الدرجة',
                    'academic_credit' => 12, // ✅ محدّث
                ];
            }
        }

        return $suggestions;
    }

    /**
     * الحصول على قيمة القدم الأكاديمي حسب نوع الشهادة
     * 
     * @param string $qualificationType
     * @return int عدد الأشهر
     */
    public function getAcademicCreditMonths(string $qualificationType): int
    {
        // ✅ محدّث حسب القانون العراقي
        return match ($qualificationType) {
            'masters' => 6,  // ماجستير = 6 أشهر
            'phd' => 12,     // دكتوراه = 12 شهر
            default => 0,
        };
    }
}
