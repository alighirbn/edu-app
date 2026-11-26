<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\Financial\Salary_Scale;
use App\Models\HR\JobGradeRule;
use Carbon\Carbon;

/**
 * خدمة تحديد حدود الترفيع والعلاوات حسب الشهادة
 *
 * تحدد الحد الأقصى للدرجة الوظيفية ومسار العلاوات بعد الوصول للحد
 * بناءً على:
 * 1. التحصيل الأكاديمي
 * 2. مطابقة الشهادة للعنوان الوظيفي
 * 3. سنوات الخبرة (للدبلوم)
 */
class PromotionLimitService
{
    /**
     * معرفات الشهادات
     */
    const DOCTORATE_ID = 10;
    const MASTERS_ID = 9;
    const HIGHER_DIPLOMA_ID = 8;
    const BACHELORS_ID = 7;
    const DIPLOMA_ID = 6;
    const HIGH_SCHOOL_ID = 5;  // إعدادية
    const LITERACY_ID = 11;    // محو الامية (نفس الابتدائية)
    const LOWER_CERTIFICATES = [1, 2, 3, 4, self::LITERACY_ID]; // غير محدد، بدون، ابتدائية، متوسطة، محو الامية

    /**
     * الحصول على الحد الأقصى للدرجة الوظيفية
     *
     * @param Employee $employee
     * @return int|null الحد الأقصى للدرجة (null = بلا حد خاص)
     */
    public function getMaxJobGrade(Employee $employee): ?int
    {
        // التحقق من تفعيل النظام
        if (!config('hr.promotion_limits.enabled', true)) {
            return null;
        }

        $certificateId = $employee->academic_achievement_id;
        $isCertificateMatching = $this->isCertificateMatching($employee);

        // الماجستير والدكتوراه: بلا حد خاص
        if (in_array($certificateId, [self::DOCTORATE_ID, self::MASTERS_ID])) {
            return null;
        }

        // البكالوريوس والدبلوم العالي
        if (in_array($certificateId, [self::BACHELORS_ID, self::HIGHER_DIPLOMA_ID])) {
            if ($isCertificateMatching) {
                return null; // وفق القاعدة العامة
            }
            return 4; // الحد الأعلى = الدرجة 4
        }

        // الدبلوم: المطابق (والمعلم دائماً) يوصل الدرجة 2 ويستمر بالعلاوات.
        // الإداري: الترفيع للـ 3 والـ 2 ينتظر سنوات الخدمة (serviceEligibilityDate)
        if ($certificateId == self::DIPLOMA_ID) {
            return $isCertificateMatching ? 2 : 4;
        }

        // الإعدادية
        if ($certificateId == self::HIGH_SCHOOL_ID) {
            return 3;
        }

        // المتوسطة وما دون
        if (in_array($certificateId, self::LOWER_CERTIFICATES)) {
            return 4;
        }

        // افتراضي: بلا حد
        return null;
    }

    /**
     * التحقق مما إذا كان الموظف قد وصل لحده الأقصى في الترفيع
     *
     * @param Employee $employee
     * @return bool
     */
    public function hasReachedMaxGrade(Employee $employee): bool
    {
        $maxGrade = $this->getMaxJobGrade($employee);

        if ($maxGrade === null) {
            return false; // لا حد
        }

        // الدرجات في النظام تترتيب تنازلياً (1 = أعلى درجة، 10 = أدنى درجة)
        return $employee->job_grade_id <= $maxGrade;
    }

    /**
     * ✅ المكان الوحيد اللي يقرر: هل الموظف يقدر يترفّع من درجته الحالية؟ (أسباب حقيقية فقط)
     *
     * - الدرجة 1 = أعلى درجة
     * - حد الشهادة (getMaxJobGrade)
     * - قاعدة الدرجة (JobGradeRule::can_promote)
     *
     * ⚠️ وجود "عنوان وظيفي تالي" مو جزء من هذا القرار: نقصه نقص بيانات (hasNextJobTitle)
     * ينعرض كتنبيه بقائمة الترفيع، وما يحوّل الموظف لمستحق علاوة بصمت.
     *
     * يستعمله: AllowanceCalculationService (علاوة أو ترفيع؟)، PromotionCalculationService (تاريخ وأهلية الترفيع)،
     * AdministrativeOrderService (قائمة المستحقين).
     */
    public function canBePromotedStructurally(Employee $employee): bool
    {
        if ($employee->job_grade_id <= 1) {
            return false;
        }

        if ($this->hasReachedMaxGrade($employee)) {
            return false;
        }

        // شرط الخدمة بدون تاريخ تعيين: ما نعرف متى يكمل، فنعتمد الخبرة اليدوية إذا تكفي
        if ($this->lacksServiceData($employee, $employee->job_grade_id - 1)) {
            return false;
        }

        $gradeRule = \App\Models\HR\JobGradeRule::forGrade($employee->job_grade_id);

        return $gradeRule && $gradeRule->can_promote;
    }

    /**
     * العنوان الوظيفي تدريسي (معلم...)؟ فئته معلّمة is_teaching.
     * العناوين التدريسية ما تخضع لقاعدة مطابقة الشهادة وسنوات الخدمة؛ القاعدة للعناوين الإدارية بس.
     */
    public function isTeachingTitle(Employee $employee): bool
    {
        return (bool) $employee->jobTitle?->category?->is_teaching;
    }

    /** مطابقة الشهادة الفعلية: العنوان التدريسي يُعامل مطابق دائماً */
    public function isCertificateMatching(Employee $employee): bool
    {
        return $this->isTeachingTitle($employee) || (bool) $employee->is_certificate_matching;
    }

    /** سنوات الخدمة من تاريخ التعيين لحد $at (افتراضي اليوم). بدون تاريخ تعيين: الخبرة المدخلة يدوياً */
    public function serviceYears(Employee $employee, ?Carbon $at = null): float
    {
        if (!$employee->appointment_date) {
            return (float) ($employee->experience_years ?? 0);
        }

        $months = Carbon::parse($employee->appointment_date)->diffInMonths($at ?? now(), false);

        return max(0, $months) / 12;
    }

    /**
     * سنوات الخدمة المطلوبة للترفيع للدرجة $targetGrade (null = ماكو شرط).
     * بس الدبلوم المطابق بعنوان إداري: الدرجة 3 بعد 20 سنة، والدرجة 2 بعد 25 (config).
     */
    public function requiredServiceYears(Employee $employee, int $targetGrade): ?int
    {
        if ((int) $employee->academic_achievement_id !== self::DIPLOMA_ID
            || $this->isTeachingTitle($employee)
            || !$this->isCertificateMatching($employee)) {
            return null;
        }

        return match (true) {
            $targetGrade <= 2 => (int) config('hr.promotion_limits.diploma_grade_2_min_experience', 25),
            $targetGrade === 3 => (int) config('hr.promotion_limits.diploma_grade_3_min_experience', 20),
            default => null,
        };
    }

    /**
     * أقرب تاريخ يسمح بيه شرط الخدمة بالترفيع للدرجة $targetGrade = تاريخ التعيين + السنوات المطلوبة.
     * null = ماكو شرط (أو ماكو تاريخ تعيين، وهذا يتعالج بـ lacksServiceData).
     */
    public function serviceEligibilityDate(Employee $employee, int $targetGrade): ?Carbon
    {
        $years = $this->requiredServiceYears($employee, $targetGrade);
        if ($years === null || !$employee->appointment_date) {
            return null;
        }

        return Carbon::parse($employee->appointment_date)->startOfDay()->addYears($years);
    }

    /** شرط خدمة مطلوب، وماكو تاريخ تعيين، والخبرة اليدوية ما تكفي ← ما يترفّع */
    public function lacksServiceData(Employee $employee, int $targetGrade): bool
    {
        $years = $this->requiredServiceYears($employee, $targetGrade);

        return $years !== null
            && !$employee->appointment_date
            && (float) ($employee->experience_years ?? 0) < $years;
    }

    /**
     * هل معرّف عنوان وظيفي تالي لعنوان الموظف ودرجته؟ (تنبيه بيانات، مو شرط استحقاق)
     */
    public function hasNextJobTitle(Employee $employee): bool
    {
        return (bool) \App\Models\HR\JobTitleRule::getNextJobTitle($employee->job_title_id, $employee->job_grade_id);
    }

    /**
     * الحصول على مسار العلاوات بعد الحد الأقصى
     *
     * @param Employee $employee
     * @return array|null مصفوفة تحتوي على تسلسل الدرجات للعلاوات
     */
    public function getAllowancePathAfterLimit(Employee $employee): ?array
    {
        $certificateId = $employee->academic_achievement_id;
        $isCertificateMatching = $this->isCertificateMatching($employee);
        $maxStage = config('hr.promotion_limits.max_stage_in_allowance_path', 11);

        // البكالوريوس/الدبلوم العالي غير المطابق
        if (in_array($certificateId, [self::BACHELORS_ID, self::HIGHER_DIPLOMA_ID]) && !$isCertificateMatching) {
            // المرحلة 11 ← علاوة الدرجة 3 حتى المرحلة 11 ← علاوة الدرجة 2 حتى المرحلة 11 ← علاوة الدرجة 1 (بلا حد)
            return [
                ['grade' => 4, 'max_stage' => $maxStage],
                ['grade' => 3, 'max_stage' => $maxStage],
                ['grade' => 2, 'max_stage' => $maxStage],
                ['grade' => 1, 'max_stage' => null], // بلا حد
            ];
        }

        // الدبلوم (مطابق وغير مطابق - نفس الآلية)
        if ($certificateId == self::DIPLOMA_ID) {
            $maxGrade = $this->getMaxJobGrade($employee);
            $path = [];

            // بناء المسار من حده، أو من درجته الحالية إذا واقف تحت حده (بانتظار سنوات الخدمة أو بدون تاريخ تعيين)،
            // حتى قيمة العلاوة بعد المرحلة 11 تنحسب من درجته مو من الدرجة 2
            $startGrade = max($maxGrade ?? 4, (int) $employee->job_grade_id);
            for ($grade = $startGrade; $grade >= 1; $grade--) {
                $path[] = [
                    'grade' => $grade,
                    'max_stage' => $maxStage, // بحد أقصى المرحلة 11
                ];
            }

            return $path;
        }

        // الإعدادية
        if ($certificateId == self::HIGH_SCHOOL_ID) {
            // المرحلة 11 من الدرجة 3 ← علاوة الدرجة 2 حتى المرحلة 11 (بحد أقصى)
            return [
                ['grade' => 3, 'max_stage' => $maxStage],
                ['grade' => 2, 'max_stage' => $maxStage],
            ];
        }

        // المتوسطة وما دون
        if (in_array($certificateId, self::LOWER_CERTIFICATES)) {
            // المرحلة 11 من الدرجة 4 ← علاوة الدرجة 3 حتى المرحلة 11 (بحد أقصى)
            return [
                ['grade' => 4, 'max_stage' => $maxStage],
                ['grade' => 3, 'max_stage' => $maxStage],
            ];
        }

        return null;
    }

    /**
     * الحصول على الدرجة المستخدمة لحساب قيمة العلاوة بعد الحد
     *
     * @param Employee $employee
     * @param float $currentSalary الراتب الحالي
     * @return int معرف الدرجة المستخدمة لحساب قيمة العلاوة
     */
    public function getAllowanceSourceGrade(Employee $employee, float $currentSalary): int
    {
        $path = $this->getAllowancePathAfterLimit($employee);

        if (!$path) {
            // استخدام المنطق الافتراضي (الدرجة الأعلى)
            return max(1, $employee->job_grade_id - 1);
        }

        $maxStage = config('hr.promotion_limits.max_stage_in_allowance_path', 11);

        // البحث عن الدرجة المناسبة بناءً على الراتب الحالي
        foreach ($path as $index => $step) {
            $grade = $step['grade'];
            $stepMaxStage = $step['max_stage'] ?? PHP_INT_MAX;

            // الحصول على راتب المرحلة الأخيرة في هذه الدرجة
            $maxSalaryInGrade = $this->getSalaryFromScale($grade, $maxStage);

            if ($maxSalaryInGrade === null) {
                continue;
            }

            // إذا كان الراتب الحالي أقل من الحد الأقصى لهذه الدرجة
            if ($currentSalary < $maxSalaryInGrade) {
                return $grade;
            }

            // إذا كان هذا آخر step في المسار ولا حد له
            if ($stepMaxStage === null || $stepMaxStage === PHP_INT_MAX) {
                return $grade;
            }
        }

        // الافتراضي: آخر درجة في المسار
        $lastStep = end($path);
        return $lastStep['grade'] ?? 1;
    }

    /**
     * التحقق من وصول الموظف للحد الأقصى المطلق للراتب
     *
     * @param Employee $employee
     * @return bool
     */
    public function hasReachedAbsoluteMaxSalary(Employee $employee): bool
    {
        $path = $this->getAllowancePathAfterLimit($employee);

        if (!$path) {
            return false;
        }

        $lastStep = end($path);

        // إذا كان آخر step بدون حد، لا يوجد حد أقصى مطلق
        if ($lastStep['max_stage'] === null) {
            return false;
        }

        // الحصول على الراتب الأقصى المطلق
        $maxSalary = $this->getAbsoluteMaxSalary($employee);

        if ($maxSalary === null) {
            return false;
        }

        return $employee->nominal_salary >= $maxSalary;
    }

    /**
     * الحصول على الراتب الأقصى المطلق للموظف
     *
     * @param Employee $employee
     * @return float|null
     */
    public function getAbsoluteMaxSalary(Employee $employee): ?float
    {
        $path = $this->getAllowancePathAfterLimit($employee);

        if (!$path) {
            return null;
        }

        $lastStep = end($path);

        // إذا كان آخر step بدون حد، لا يوجد راتب أقصى
        if ($lastStep['max_stage'] === null) {
            return null;
        }

        $lastGrade = $lastStep['grade'];
        $maxStage = $lastStep['max_stage'];

        return $this->getSalaryFromScale($lastGrade, $maxStage);
    }

    /**
     * الحصول على تفاصيل حدود الترفيع للموظف
     *
     * @param Employee $employee
     * @return array
     */
    public function getPromotionLimitDetails(Employee $employee): array
    {
        $maxGrade = $this->getMaxJobGrade($employee);
        $hasReachedLimit = $this->hasReachedMaxGrade($employee);
        $allowancePath = $this->getAllowancePathAfterLimit($employee);
        $absoluteMaxSalary = $this->getAbsoluteMaxSalary($employee);
        $hasReachedMaxSalary = $this->hasReachedAbsoluteMaxSalary($employee);

        // تحديد السبب
        $reason = $this->getPromotionLimitReason($employee);

        return [
            'max_job_grade' => $maxGrade,
            'max_job_grade_name' => $maxGrade ? $this->getGradeName($maxGrade) : null,
            'has_reached_limit' => $hasReachedLimit,
            'can_promote' => !$hasReachedLimit,
            'allowance_path' => $allowancePath,
            'absolute_max_salary' => $absoluteMaxSalary,
            'has_reached_max_salary' => $hasReachedMaxSalary,
            'certificate_id' => $employee->academic_achievement_id,
            'is_certificate_matching' => $this->isCertificateMatching($employee),
            'is_teaching_title' => $this->isTeachingTitle($employee),
            'experience_years' => round($this->serviceYears($employee), 1),
            'service_eligibility_date' => $this->serviceEligibilityDate($employee, $employee->job_grade_id - 1)?->toDateString(),
            'reason' => $reason,
        ];
    }

    /**
     * الحصول على سبب حد الترفيع
     *
     * @param Employee $employee
     * @return string|null
     */
    protected function getPromotionLimitReason(Employee $employee): ?string
    {
        $certificateId = $employee->academic_achievement_id;
        $isCertificateMatching = $this->isCertificateMatching($employee);
        $maxGrade = $this->getMaxJobGrade($employee);

        if ($maxGrade === null) {
            return null;
        }


        // البكالوريوس/الدبلوم العالي غير المطابق
        if (in_array($certificateId, [self::BACHELORS_ID, self::HIGHER_DIPLOMA_ID]) && !$isCertificateMatching) {
            return 'الشهادة غير مطابقة للعنوان الوظيفي';
        }

        // الدبلوم
        if ($certificateId == self::DIPLOMA_ID) {
            if ($this->isTeachingTitle($employee)) {
                return 'معلم دبلوم: الحد الأعلى الدرجة الثانية، ويستمر بالعلاوات (بدون شرط مطابقة أو خدمة)';
            }
            if ($isCertificateMatching) {
                return sprintf(
                    'دبلوم مطابق: الدرجة 3 بعد %d سنة خدمة والدرجة 2 بعد %d (خدمته %.1f سنة)',
                    config('hr.promotion_limits.diploma_grade_3_min_experience', 20),
                    config('hr.promotion_limits.diploma_grade_2_min_experience', 25),
                    $this->serviceYears($employee)
                );
            }
            return 'الشهادة غير مطابقة للعنوان الوظيفي';
        }

        // الإعدادية
        if ($certificateId == self::HIGH_SCHOOL_ID) {
            return 'شهادة إعدادية';
        }

        // المتوسطة وما دون
        if (in_array($certificateId, self::LOWER_CERTIFICATES)) {
            return 'شهادة متوسطة أو أقل';
        }

        return null;
    }

    /**
     * الحصول على اسم الدرجة
     *
     * @param int $gradeId
     * @return string
     */
    protected function getGradeName(int $gradeId): string
    {
        $names = [
            1 => 'الأولى',
            2 => 'الثانية',
            3 => 'الثالثة',
            4 => 'الرابعة',
            5 => 'الخامسة',
            6 => 'السادسة',
            7 => 'السابعة',
            8 => 'الثامنة',
            9 => 'التاسعة',
            10 => 'العاشرة',
        ];

        return $names[$gradeId] ?? "الدرجة {$gradeId}";
    }

    /**
     * الحصول على الراتب من سلم الرواتب
     *
     * @param int $jobGradeId
     * @param int $careerStageId
     * @return float|null
     */
    protected function getSalaryFromScale(int $jobGradeId, int $careerStageId): ?float
    {
        $salaryScale = Salary_Scale::where('job_grade_id', $jobGradeId)
            ->where('career_stage_id', $careerStageId)
            ->first();

        return $salaryScale ? (float) $salaryScale->salary : null;
    }

    /**
     * حساب قيمة العلاوة من الدرجة المحددة
     *
     * @param int $gradeId
     * @return float
     */
    public function calculateAllowanceAmount(int $gradeId): float
    {
        $maxStage = config('hr.promotion_limits.max_stage_in_allowance_path', 11);

        $lastStageSalary = $this->getSalaryFromScale($gradeId, $maxStage);
        $prevStageSalary = $this->getSalaryFromScale($gradeId, $maxStage - 1);

        if ($lastStageSalary && $prevStageSalary) {
            return $lastStageSalary - $prevStageSalary;
        }

        return 0;
    }

    /**
     * ✅ حساب المسار المستقبلي الكامل للموظف
     *
     * يعرض جميع الخطوات المستقبلية (ترفيعات وعلاوات) مع الرواتب المتوقعة
     *
     * @param Employee $employee
     * @param int $maxSteps الحد الأقصى للخطوات المعروضة (افتراضي 50)
     * @return array
     */
    public function calculateFutureCareerPath(Employee $employee, int $maxSteps = 50): array
    {
        $steps = [];
        $currentGrade = $employee->job_grade_id;
        $currentStage = $employee->career_stage_id;
        $currentSalary = (float) $employee->nominal_salary;
        $maxGrade = $this->getMaxJobGrade($employee);
        $allowancePath = $this->getAllowancePathAfterLimit($employee);

        // ✅ تاريخ الاستحقاق - يبدأ من تاريخ استحقاق العلاوة القادمة للموظف
        $currentDueDate = $employee->next_allowance_date
            ? \Carbon\Carbon::parse($employee->next_allowance_date)
            : ($employee->career_stage_date
                ? \Carbon\Carbon::parse($employee->career_stage_date)->addYear()
                : null);

        $stepNumber = 0;
        $reachedPromotionLimit = false;
        $reachedSalaryLimit = false;

        // ========== مرحلة الترفيعات والعلاوات العادية ==========
        while ($stepNumber < $maxSteps && !$reachedSalaryLimit) {

            // التحقق من إمكانية الترفيع
            $canPromote = ($maxGrade === null || $currentGrade > $maxGrade) && $currentGrade > 1;

            // شرط الخدمة (دبلوم مطابق إداري): الترفيع ينتظر، والعلاوات تستمر بالدرجة لحد ما يكمل
            $serviceDate = $canPromote ? $this->serviceEligibilityDate($employee, $currentGrade - 1) : null;
            $waitingForService = $serviceDate && $currentDueDate && $currentDueDate->lt($serviceDate);
            if ($canPromote && $this->lacksServiceData($employee, $currentGrade - 1)) {
                $canPromote = false;
            }

            // ✅ الحصول على عدد العلاوات المطلوبة للترفيع من JobGradeRule
            $gradeRule = JobGradeRule::forGrade($currentGrade);
            $maxAllowancesForGrade = $gradeRule ? $gradeRule->max_allowances : 10;
            // المرحلة التي يُرفّع عندها = 1 + عدد العلاوات (يبدأ من المرحلة 1)
            $promotionStage = 1 + $maxAllowancesForGrade;

            if ($currentStage < $promotionStage || ($canPromote && $waitingForService && $currentStage < 11)) {
                // ========== علاوة عادية (أو علاوة بانتظار إكمال سنوات الخدمة للترفيع) ==========
                $stepNumber++;
                $currentStage++;
                $newSalary = $this->getSalaryFromScale($currentGrade, $currentStage);

                if ($newSalary === null) {
                    $newSalary = $currentSalary + $this->calculateAllowanceAmount($currentGrade);
                }

                $steps[] = [
                    'step' => $stepNumber,
                    'type' => 'allowance',
                    'type_text' => 'علاوة',
                    'grade' => $currentGrade,
                    'grade_name' => $this->getGradeName($currentGrade),
                    'stage' => $currentStage,
                    'salary' => $newSalary,
                    'salary_increase' => $newSalary - $currentSalary,
                    'due_date' => $currentDueDate ? $currentDueDate->format('Y-m-d') : null,
                    'note' => ($canPromote && $waitingForService && $currentStage > $promotionStage)
                        ? 'بانتظار إكمال سنوات الخدمة للترفيع'
                        : null,
                ];

                $currentSalary = $newSalary;
                // تحديث تاريخ الاستحقاق للخطوة التالية (بعد سنة)
                if ($currentDueDate) {
                    $currentDueDate = $currentDueDate->copy()->addYear();
                }

            } elseif ($canPromote) {
                // ========== ترفيع ==========
                if ($serviceDate && $currentDueDate && $currentDueDate->lt($serviceDate)) {
                    $currentDueDate = $serviceDate->copy();
                }
                $stepNumber++;
                $currentGrade--;
                $currentStage = 1;
                $newSalary = $this->getSalaryFromScale($currentGrade, $currentStage);

                if ($newSalary === null) {
                    $newSalary = $currentSalary;
                }

                $note = null;
                if ($maxGrade !== null && $currentGrade == $maxGrade) {
                    $note = '⛔ الحد الأقصى للترفيع';
                    $reachedPromotionLimit = true;
                }

                $steps[] = [
                    'step' => $stepNumber,
                    'type' => 'promotion',
                    'type_text' => 'ترفيع',
                    'grade' => $currentGrade,
                    'grade_name' => $this->getGradeName($currentGrade),
                    'stage' => $currentStage,
                    'salary' => $newSalary,
                    'salary_increase' => $newSalary - $currentSalary,
                    'due_date' => $currentDueDate?->format('Y-m-d'),
                    'note' => $note,
                ];

                $currentSalary = $newSalary;
                // تحديث تاريخ الاستحقاق للخطوة التالية (بعد سنة)
                if ($currentDueDate) {
                    $currentDueDate = $currentDueDate->copy()->addYear();
                }

            } else {
                // ========== وصل للحد الأقصى للترفيع - يستمر في العلاوات ==========
                $reachedPromotionLimit = true;

                if ($allowancePath === null) {
                    // لا يوجد مسار علاوات خاص - استخدام المنطق الافتراضي
                    $allowancePath = $this->buildDefaultAllowancePath($currentGrade);
                }

                // حساب العلاوات بعد الحد الأقصى
                $pathSteps = $this->calculateAllowancePathSteps(
                    $currentGrade,
                    $currentStage,
                    $currentSalary,
                    $allowancePath,
                    $maxSteps - $stepNumber,
                    $stepNumber,
                    $currentDueDate
                );

                $steps = array_merge($steps, $pathSteps['steps']);
                $reachedSalaryLimit = $pathSteps['reached_limit'];
                break;
            }
        }

        // ========== إعداد الملخص ==========
        $lastStep = end($steps);
        $absoluteMaxSalary = $this->getAbsoluteMaxSalary($employee);

        return [
            'current_position' => [
                'grade' => $employee->job_grade_id,
                'grade_name' => $this->getGradeName($employee->job_grade_id),
                'stage' => $employee->career_stage_id,
                'salary' => (float) $employee->nominal_salary,
            ],
            'max_promotion_grade' => $maxGrade,
            'max_promotion_grade_name' => $maxGrade ? $this->getGradeName($maxGrade) : null,
            'absolute_max_salary' => $absoluteMaxSalary,
            'has_salary_limit' => $absoluteMaxSalary !== null,
            'reached_promotion_limit' => $reachedPromotionLimit,
            'reached_salary_limit' => $reachedSalaryLimit,
            'total_steps' => count($steps),
            'steps' => $steps,
            'final_position' => $lastStep ? [
                'grade' => $lastStep['grade'],
                'grade_name' => $lastStep['grade_name'],
                'stage' => $lastStep['stage'],
                'salary' => $lastStep['salary'],
            ] : null,
        ];
    }

    /**
     * حساب خطوات العلاوات بعد الحد الأقصى للترفيع
     */
    protected function calculateAllowancePathSteps(
        int $currentGrade,
        int $currentStage,
        float $currentSalary,
        array $allowancePath,
        int $maxSteps,
        int $startingStep,
        ?\Carbon\Carbon $currentDueDate = null
    ): array {
        $steps = [];
        $stepNumber = $startingStep;
        $reachedLimit = false;
        $maxStageInPath = config('hr.promotion_limits.max_stage_in_allowance_path', 11);

        // تحديد الـ path index الحالي
        $currentPathIndex = 0;
        foreach ($allowancePath as $index => $pathStep) {
            if ($pathStep['grade'] == $currentGrade) {
                $currentPathIndex = $index;
                break;
            }
        }

        $virtualStage = $currentStage;
        $sourceGradeIndex = $currentPathIndex;

        while (\count($steps) < $maxSteps && !$reachedLimit) {
            $stepNumber++;
            $virtualStage++;

            // تحديد الدرجة المصدر للعلاوة
            $sourcePathStep = $allowancePath[$sourceGradeIndex] ?? null;

            if ($sourcePathStep === null) {
                break;
            }

            $sourceGrade = $sourcePathStep['grade'];
            $maxStageForSource = $sourcePathStep['max_stage'];

            // حساب قيمة العلاوة
            $allowanceAmount = $this->calculateAllowanceAmount($sourceGrade);

            // التحقق من الحد الأقصى للراتب في الدرجة الحالية
            $maxSalaryForSource = $this->getSalaryFromScale($sourceGrade, $maxStageInPath);

            $note = null;

            // ✅ إصلاح: التحقق مما إذا كان المتبقي للحد الأقصى أقل من العلاوة الكاملة
            // في هذه الحالة، ننتقل مباشرة لعلاوة الدرجة الأعلى
            if ($maxSalaryForSource) {
                $remainingToMax = $maxSalaryForSource - $currentSalary;

                // إذا كان المتبقي أقل من العلاوة الكاملة، ننتقل للدرجة التالية
                if ($remainingToMax < $allowanceAmount && $remainingToMax > 0) {
                    // الانتقال للدرجة التالية في المسار
                    if ($sourceGradeIndex + 1 < \count($allowancePath)) {
                        $sourceGradeIndex++;
                        $nextSourceGrade = $allowancePath[$sourceGradeIndex]['grade'];
                        $allowanceAmount = $this->calculateAllowanceAmount($nextSourceGrade);
                        $note = "↑ انتقل لعلاوات الدرجة {$this->getGradeName($nextSourceGrade)}";
                    } else {
                        // آخر درجة في المسار - تطبيق الحد الأقصى
                        if ($maxStageForSource === null) {
                            $note = '∞ يستمر بلا حد';
                        } else {
                            $allowanceAmount = $remainingToMax;
                            $note = '⛔ الحد الأقصى المطلق للراتب';
                            $reachedLimit = true;
                        }
                    }
                } elseif ($remainingToMax <= 0) {
                    // وصل بالفعل للحد الأقصى، ننتقل للدرجة التالية
                    if ($sourceGradeIndex + 1 < \count($allowancePath)) {
                        $sourceGradeIndex++;
                        $nextSourceGrade = $allowancePath[$sourceGradeIndex]['grade'];
                        $allowanceAmount = $this->calculateAllowanceAmount($nextSourceGrade);
                        $note = "↑ انتقل لعلاوات الدرجة {$this->getGradeName($nextSourceGrade)}";
                    } else {
                        // آخر درجة في المسار
                        if ($maxStageForSource === null) {
                            $note = '∞ يستمر بلا حد';
                        } else {
                            $note = '⛔ الحد الأقصى المطلق للراتب';
                            $reachedLimit = true;
                            break;
                        }
                    }
                }
            }

            $newSalary = $currentSalary + $allowanceAmount;

            // ✅ تحديث الدرجة المصدر الفعلية بعد أي انتقال
            $actualSourceGrade = $allowancePath[$sourceGradeIndex]['grade'];

            $steps[] = [
                'step' => $stepNumber,
                'type' => 'allowance_after_limit',
                'type_text' => 'علاوة',
                'grade' => $currentGrade,
                'grade_name' => $this->getGradeName($currentGrade),
                'stage' => $virtualStage,
                'salary' => $newSalary,
                'salary_increase' => $newSalary - $currentSalary,
                'due_date' => $currentDueDate?->format('Y-m-d'),
                'allowance_source_grade' => $actualSourceGrade,
                'allowance_source_grade_name' => $this->getGradeName($actualSourceGrade),
                'note' => $note,
            ];

            $currentSalary = $newSalary;
            // تحديث تاريخ الاستحقاق للخطوة التالية (بعد سنة)
            if ($currentDueDate) {
                $currentDueDate = $currentDueDate->copy()->addYear();
            }

            // إذا وصل للحد المطلق، توقف
            if ($reachedLimit) {
                break;
            }
        }

        return [
            'steps' => $steps,
            'reached_limit' => $reachedLimit,
        ];
    }

    /**
     * بناء مسار علاوات افتراضي
     */
    protected function buildDefaultAllowancePath(int $startGrade): array
    {
        $path = [];
        $maxStage = config('hr.promotion_limits.max_stage_in_allowance_path', 11);

        for ($grade = $startGrade; $grade >= 1; $grade--) {
            $path[] = [
                'grade' => $grade,
                'max_stage' => ($grade == 1) ? null : $maxStage,
            ];
        }

        return $path;
    }
}
