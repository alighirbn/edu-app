<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\HR\AppreciationLetter;
use App\Models\HR\AppreciationLetterUsage;
use App\Models\HR\EmployeeLeave;
use Carbon\Carbon;

class AppreciationService
{
    /**
     * ✅ حساب القدم بالأشهر للترفيع (القاعدة الصحيحة)
     *
     * للترفيع: يجب حساب كتب الشكر المستخدمة في الدرجة + غير المستخدمة
     * - الكتب المستخدمة للعلاوات في نفس الدرجة تُحتسب
     * - الكتب غير المستخدمة (في الدرجة والمرحلة الحالية) تُحتسب
     * - الحد الأقصى: 12 شهر
     *
     * @param Employee $employee
     * @param Carbon $gradeStartDate تاريخ بداية الدرجة
     * @return int عدد الأشهر
     */
    public function calculateAdvancementMonthsForPromotion(
        Employee $employee,
        Carbon $gradeStartDate
    ): int {
        // 1. حساب أشهر القدم من الكتب المستخدمة للعلاوات في نفس الدرجة
        $usedMonthsInGrade = AppreciationLetterUsage::where('employee_id', $employee->id)
            ->where('used_at_grade', $employee->job_grade_id)
            // allowance_correction = كتب انصرفت بعلاوة سابقة بنفس الدرجة عن طريق أمر تصويب (أو تصويب المسار القديم)
            ->whereIn('used_for', ['allowance', 'allowance_correction'])
            ->sum('months_credited');

        // 2. حساب أشهر القدم من الكتب غير المستخدمة (في المرحلة الحالية)
        $stageStartDate = $employee->career_stage_date
            ? Carbon::parse($employee->career_stage_date)
            : $gradeStartDate;

        $unusedMonths = $this->calculateAdvancementMonths(
            $employee,
            $stageStartDate,
            'promotion',
            true // checkUsage = true للحصول على الكتب غير المستخدمة فقط
        );

        // 3. جمع الأشهر مع تطبيق الحد الأقصى (12 شهر)
        $totalMonths = $usedMonthsInGrade + $unusedMonths;

        return min($totalMonths, 12);
    }

    /**
     * ✅ حساب القدم بالأشهر من كتب الشكر منذ تاريخ معين (محدّث)
     *
     * القواعد:
     * - كتاب شكر اعتيادي = 1 شهر
     * - كتاب شكر من رئيس الوزراء = 6 أشهر
     * - إذا لم يوجد كتاب رئيس وزراء: الحد الأقصى 3 كتب اعتيادية = 3 أشهر
     * - إذا وجد كتاب رئيس وزراء واحد: 6 + 2 اعتيادي = 8 أشهر
     * - إذا وجد كتابان رئيس وزراء: 6 + 6 = 12 شهر (بدون كتب اعتيادية)
     * - كتب رئيس الوزراء المؤثرة كتابين فقط طيلة الخدمة (الأوائل بالتاريخ)، والزايد يُحسب اعتيادي
     * - بعد استخدام الكتاب لا يمكن استخدامه مطلقاً (لا للعلاوة ولا للترفيع)
     * - ✅ تُحتسب الكتب التي تاريخها >= تاريخ دخول المرحلة (وليس حسب السنة)
     *
     * @param Employee $employee
     * @param Carbon $fromDate تاريخ البداية (تاريخ دخول المرحلة)
     * @param string $purpose 'allowance' or 'promotion'
     * @param bool $checkUsage هل نتحقق من الاستخدام السابق؟
     * @return int عدد الأشهر
     */
    public function calculateAdvancementMonths(
        Employee $employee,
        Carbon $fromDate,
        string $purpose = 'allowance',
        bool $checkUsage = true
    ): int {
        $pmLettersCount = 0;
        $regularLettersCount = 0;

        // كتب صادرة خلال إجازة لا تمنح قدم (معين متفرغ) ما تنحسب
        $noCreditPeriods = EmployeeLeave::noAppreciationCreditPeriods([$employee->id])[$employee->id] ?? [];

        // كتب رئيس الوزراء المؤثرة: أول كتابين طيلة الخدمة، والباقي يُحسب اعتيادي
        $effectivePm = AppreciationLetter::effectivePmLetterIds([$employee])[$employee->id] ?? [];

        // ✅ جلب الكتب الفردية التي تاريخها >= تاريخ دخول المرحلة (وليس حسب السنة)
        $individualLettersQuery = AppreciationLetter::issued()->where('type', 'individual')
            ->whereDate('letter_date', '>=', $fromDate)
            ->whereHas('employees', fn($q) => $q->where('employee_id', $employee->id));

        if ($checkUsage) {
            $individualLettersQuery->with([
                'regularUsages' => fn($q) => $q->where('employee_id', $employee->id),
                'pmUsages' => fn($q) => $q->where('employee_id', $employee->id)
            ]);
        }

        $individualLetters = $individualLettersQuery->get();

        foreach ($individualLetters as $letter) {
            if (EmployeeLeave::dateInPeriods($letter->letter_date, $noCreditPeriods)) {
                continue;
            }

            $isUsed = false;

            if ($checkUsage) {
                if ($letter->letter_category === 'prime_minister') {
                    $isUsed = $letter->pmUsages->isNotEmpty();
                } else {
                    $isUsed = $letter->regularUsages->isNotEmpty();
                }
            }

            if (!$isUsed) {
                if (in_array($letter->id, $effectivePm)) {
                    $pmLettersCount++;
                } else {
                    $regularLettersCount++;
                }
            }
        }

        // ✅ جلب الكتب الجماعية التي تاريخها >= تاريخ دخول المرحلة
        $collectiveLettersQuery = AppreciationLetter::issued()->with('criteria')
            ->where('type', 'collective')
            ->whereDate('letter_date', '>=', $fromDate);

        if ($checkUsage) {
            $collectiveLettersQuery->with([
                'regularUsages' => fn($q) => $q->where('employee_id', $employee->id),
                'pmUsages' => fn($q) => $q->where('employee_id', $employee->id)
            ]);
        }

        $collectiveLetters = $collectiveLettersQuery->get();

        foreach ($collectiveLetters as $letter) {
            if ($letter->appliesToEmployee($employee)
                && !EmployeeLeave::dateInPeriods($letter->letter_date, $noCreditPeriods)) {
                $isUsed = false;

                if ($checkUsage) {
                    if ($letter->letter_category === 'prime_minister') {
                        $isUsed = $letter->pmUsages->isNotEmpty();
                    } else {
                        $isUsed = $letter->regularUsages->isNotEmpty();
                    }
                }

                if (!$isUsed) {
                    if (in_array($letter->id, $effectivePm)) {
                        $pmLettersCount++;
                    } else {
                        $regularLettersCount++;
                    }
                }
            }
        }

        // ✅ تطبيق القواعد
        if ($pmLettersCount >= 2) {
            return 12;
        } elseif ($pmLettersCount == 1) {
            $regularMonths = min($regularLettersCount, 2);
            return 6 + $regularMonths;
        } else {
            return min($regularLettersCount, 3);
        }
    }

    /**
     * ⚡ حساب القدم لسنة واحدة محددة (محسّن - استعلام واحد بدلاً من 3)
     *
     * @param Employee $employee
     * @param int $year السنة
     * @param string $purpose 'allowance' or 'promotion'
     * @param bool $checkUsage هل نتحقق من الاستخدام السابق؟
     * @return int عدد الأشهر
     */
    public function calculateAdvancementMonthsForYear(
        Employee $employee,
        int $year,
        string $purpose = 'allowance',
        bool $checkUsage = true
    ): int {
        // ⚡ تحسين: جلب كل الكتب في استعلام واحد مع Eager Loading
        $pmLettersCount = 0;
        $regularIndividualCount = 0;
        $regularCollectiveCount = 0;

        // كتب صادرة خلال إجازة لا تمنح قدم (معين متفرغ) ما تنحسب
        $noCreditPeriods = EmployeeLeave::noAppreciationCreditPeriods([$employee->id])[$employee->id] ?? [];

        // كتب رئيس الوزراء المؤثرة: أول كتابين طيلة الخدمة، والباقي يُحسب اعتيادي
        $effectivePm = AppreciationLetter::effectivePmLetterIds([$employee])[$employee->id] ?? [];

        // استعلام واحد لكل الكتب الفردية
        $individualLettersQuery = AppreciationLetter::issued()->where('type', 'individual')
            ->where('year', $year)
            ->whereHas('employees', fn($q) => $q->where('employee_id', $employee->id));

        if ($checkUsage) {
            // ✅ التحقق من أي استخدام سابق (مطلقاً - بغض النظر عن الغرض)
            $individualLettersQuery->with([
                'regularUsages' => fn($q) => $q->where('employee_id', $employee->id)
                    ->where('year', $year),
                'pmUsages' => fn($q) => $q->where('employee_id', $employee->id)
                    ->where('year', $year)
            ]);
        }

        $individualLetters = $individualLettersQuery->get();

        foreach ($individualLetters as $letter) {
            if (EmployeeLeave::dateInPeriods($letter->letter_date, $noCreditPeriods)) {
                continue;
            }

            $isUsed = false;

            if ($checkUsage) {
                if ($letter->letter_category === 'prime_minister') {
                    $isUsed = $letter->pmUsages->isNotEmpty();
                } else {
                    $isUsed = $letter->regularUsages->isNotEmpty();
                }
            }

            if (!$isUsed) {
                if (in_array($letter->id, $effectivePm)) {
                    $pmLettersCount++;
                } else {
                    $regularIndividualCount++;
                }
            }
        }

        // استعلام للكتب الجماعية
        $collectiveLettersQuery = AppreciationLetter::issued()->with('criteria')
            ->where('type', 'collective')
            ->where('year', $year);

        if ($checkUsage) {
            // ✅ التحقق من أي استخدام سابق (مطلقاً - بغض النظر عن الغرض)
            $collectiveLettersQuery->with([
                'regularUsages' => fn($q) => $q->where('employee_id', $employee->id)
                    ->where('year', $year),
                'pmUsages' => fn($q) => $q->where('employee_id', $employee->id)
                    ->where('year', $year)
            ]);
        }

        $collectiveLetters = $collectiveLettersQuery->get();

        foreach ($collectiveLetters as $letter) {
            if ($letter->appliesToEmployee($employee)
                && !EmployeeLeave::dateInPeriods($letter->letter_date, $noCreditPeriods)) {
                $isUsed = false;

                if ($checkUsage) {
                    if ($letter->letter_category === 'prime_minister') {
                        $isUsed = $letter->pmUsages->isNotEmpty();
                    } else {
                        $isUsed = $letter->regularUsages->isNotEmpty();
                    }
                }

                if (!$isUsed) {
                    if (in_array($letter->id, $effectivePm)) {
                        $pmLettersCount++;
                    } else {
                        $regularCollectiveCount++;
                    }
                }
            }
        }

        // حساب الأشهر
        $regularTotalCount = $regularIndividualCount + $regularCollectiveCount;

        // تطبيق القواعد الجديدة
        if ($pmLettersCount >= 2) {
            // إذا وجد كتابان أو أكثر من رئيس الوزراء: 12 شهر فقط (بدون كتب اعتيادية)
            return 12;
        } elseif ($pmLettersCount == 1) {
            // إذا وجد كتاب واحد من رئيس الوزراء: 6 + (حد أقصى 2 اعتيادية)
            $regularMonths = min($regularTotalCount, 2);
            return 6 + $regularMonths;
        } else {
            // إذا لم يوجد كتاب رئيس وزراء: الحد الأقصى 3 كتب اعتيادية
            return min($regularTotalCount, 3);
        }
    }

    /**
     * ✅ عدد كتب الشكر من رئيس الوزراء للموظف في سنة محددة (غير المستخدمة)
     */
    private function getPmLettersCount(
        Employee $employee,
        int $year,
        string $purpose = 'allowance',
        bool $checkUsage = true
    ): int {
        // كتب فردية من رئيس الوزراء
        $pmIndividualQuery = AppreciationLetter::issued()->where('type', 'individual')
            ->where('letter_category', 'prime_minister')
            ->where('year', $year)
            ->whereHas('employees', function ($q) use ($employee) {
                $q->where('employee_id', $employee->id);
            });

        $pmIndividualLetters = $pmIndividualQuery->get();

        // كتب جماعية من رئيس الوزراء
        $pmCollectiveLetters = AppreciationLetter::issued()->with('criteria')
            ->where('type', 'collective')
            ->where('letter_category', 'prime_minister')
            ->where('year', $year)
            ->get()
            ->filter(function ($letter) use ($employee) {
                return $letter->appliesToEmployee($employee);
            });

        $allPmLetters = $pmIndividualLetters->merge($pmCollectiveLetters);

        if (!$checkUsage) {
            return $allPmLetters->count();
        }

        // تصفية الكتب غير المستخدمة (مطلقاً - بغض النظر عن الغرض)
        $unusedCount = 0;
        foreach ($allPmLetters as $letter) {
            // ✅ التحقق من أي استخدام سابق (بدون تحديد الغرض)
            if (!AppreciationLetterUsage::isLetterUsed($letter->id, $employee->id, null, $year)) {
                $unusedCount++;
            }
        }

        return $unusedCount;
    }

    /**
     * ✅ عدد كتب الشكر الاعتيادية الفردية للموظف في سنة محددة (غير المستخدمة)
     */
    private function getRegularIndividualLettersCount(
        Employee $employee,
        int $year,
        string $purpose = 'allowance',
        bool $checkUsage = true
    ): int {
        $query = AppreciationLetter::issued()->where('type', 'individual')
            ->where('letter_category', 'regular')
            ->where('year', $year)
            ->whereHas('employees', function ($q) use ($employee) {
                $q->where('employee_id', $employee->id);
            });

        $letters = $query->get();

        if (!$checkUsage) {
            return $letters->count();
        }

        // تصفية الكتب غير المستخدمة (مطلقاً - بغض النظر عن الغرض)
        $unusedCount = 0;
        foreach ($letters as $letter) {
            if (!AppreciationLetterUsage::isLetterUsed($letter->id, $employee->id, null, $year)) {
                $unusedCount++;
            }
        }

        return $unusedCount;
    }

    /**
     * ✅ عدد كتب الشكر الاعتيادية الجماعية التي تنطبق على الموظف في سنة محددة (غير المستخدمة)
     */
    private function getRegularCollectiveLettersCount(
        Employee $employee,
        int $year,
        string $purpose = 'allowance',
        bool $checkUsage = true
    ): int {
        $collectiveLetters = AppreciationLetter::issued()->with('criteria')
            ->where('type', 'collective')
            ->where('letter_category', 'regular')
            ->where('year', $year)
            ->get();

        $count = 0;

        foreach ($collectiveLetters as $letter) {
            if ($letter->appliesToEmployee($employee)) {
                // التحقق من عدم الاستخدام السابق (مطلقاً - بغض النظر عن الغرض)
                if (!$checkUsage || !AppreciationLetterUsage::isLetterUsed($letter->id, $employee->id, null, $year)) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * ✅ الحصول على كل كتب الشكر للموظف مع حالة الاستخدام (محسّن - مع Eager Loading)
     *
     * @param Employee $employee
     * @param Carbon|null $fromDate تاريخ البداية (يبحث عن كتب تاريخها >= هذا التاريخ)
     * @param string|null $purpose
     * @return array
     */
    public function getEmployeeAppreciationLetters(
        Employee $employee,
        ?Carbon $fromDate = null,
        ?string $purpose = null
    ): array {
        $letters = [];

        // كتاب صادر خلال إجازة لا تمنح قدم: يظهر بس ما ينصرف لعلاوة أو ترفيع
        $noCreditPeriods = EmployeeLeave::noAppreciationCreditPeriods([$employee->id])[$employee->id] ?? [];

        // كتاب رئيس وزراء بعد أول كتابين بالخدمة = اعتيادي (شهر)
        $effectivePm = AppreciationLetter::effectivePmLetterIds([$employee])[$employee->id] ?? [];

        // ⚡ تحسين: Eager Loading لاستخدامات الكتب لتجنب N+1 Query
        // ✅ استخدام علاقة usages الموحدة بدلاً من regularUsages/pmUsages
        $usagesQuery = function ($query) use ($employee) {
            $query->where('employee_id', $employee->id);
            // ✅ لا نفلتر بـ purpose لأن الكتاب المستخدم لأي غرض يُعتبر مستخدماً
        };

        // كتب الشكر الفردية مع Eager Loading
        // للعرض: يرجع المسودات أيضاً (مع status)، والفلترة على الصادر بس عند اختيار كتب للاستخدام
        $individualQuery = AppreciationLetter::where('type', 'individual')
            ->whereHas('employees', function ($query) use ($employee) {
                $query->where('employee_id', $employee->id);
            })
            ->with([
                'usages' => $usagesQuery, // ✅ استخدام العلاقة الموحدة
            ]);

        // ✅ البحث حسب تاريخ الكتاب بدلاً من السنة
        if ($fromDate) {
            $individualQuery->whereDate('letter_date', '>=', $fromDate);
        }

        $individualLetters = $individualQuery->get();

        // ⚡ معالجة الكتب الفردية مع البيانات المحملة مسبقاً
        foreach ($individualLetters as $letter) {
            $letters[] = [
                'id' => $letter->id,
                'title' => $letter->title,
                'letter_number' => $letter->letter_number,
                'letter_date' => $letter->letter_date,
                'year' => $letter->year,
                'type' => 'فردي',
                'status' => $letter->status,
                'category' => $letter->letter_category === 'prime_minister' ? 'رئيس وزراء' : 'اعتيادي',
                'credit_months' => $letter->creditMonthsFor($employee, $effectivePm),
                'pm_over_limit' => $letter->letter_category === 'prime_minister' && !in_array($letter->id, $effectivePm),
                'usage' => $this->getLetterUsageInfoFromLoaded($letter, $purpose),
                'no_credit_leave' => EmployeeLeave::dateInPeriods($letter->letter_date, $noCreditPeriods),
            ];
        }

        // كتب الشكر الجماعية مع Eager Loading
        $collectiveQuery = AppreciationLetter::with([
                'criteria',
                'usages' => $usagesQuery, // ✅ استخدام العلاقة الموحدة
            ])
            ->where('type', 'collective');

        // ✅ البحث حسب تاريخ الكتاب بدلاً من السنة
        if ($fromDate) {
            $collectiveQuery->whereDate('letter_date', '>=', $fromDate);
        }

        $collectiveLetters = $collectiveQuery->get();

        // ⚡ معالجة الكتب الجماعية - تصفية في الذاكرة
        foreach ($collectiveLetters as $letter) {
            if ($letter->appliesToEmployee($employee)) {
                $letters[] = [
                    'id' => $letter->id,
                    'title' => $letter->title,
                    'letter_number' => $letter->letter_number,
                    'letter_date' => $letter->letter_date,
                    'year' => $letter->year,
                    'type' => 'جماعي',
                    'status' => $letter->status,
                    'category' => $letter->letter_category === 'prime_minister' ? 'رئيس وزراء' : 'اعتيادي',
                    'credit_months' => $letter->creditMonthsFor($employee, $effectivePm),
                    'pm_over_limit' => $letter->letter_category === 'prime_minister' && !in_array($letter->id, $effectivePm),
                    'usage' => $this->getLetterUsageInfoFromLoaded($letter, $purpose),
                    'no_credit_leave' => EmployeeLeave::dateInPeriods($letter->letter_date, $noCreditPeriods),
                ];
            }
        }

        return $letters;
    }

    /**
     * ⚡ الحصول على معلومات استخدام كتاب من البيانات المحملة مسبقاً (محسّن)
     * ✅ محدّث: استخدام العلاقة الموحدة usages بدلاً من regularUsages/pmUsages
     */
    private function getLetterUsageInfoFromLoaded(AppreciationLetter $letter, ?string $purpose): array
    {
        // ✅ استخدام العلاقة الموحدة usages
        $usageRecords = $letter->usages ?? collect();

        return [
            'is_used' => $usageRecords->isNotEmpty(),
            'used_for_allowance' => $usageRecords->where('used_for', 'allowance')->isNotEmpty(),
            'used_for_promotion' => $usageRecords->where('used_for', 'promotion')->isNotEmpty(),
            'usage_details' => $usageRecords->map(function ($usage) {
                return [
                    'used_for' => $usage->used_for === 'allowance' ? 'علاوة' : ($usage->used_for === 'promotion' ? 'ترفيع' : 'إلغاء عقوبة'),
                    'used_date' => $usage->used_date->format('Y-m-d'),
                    'order_number' => $usage->administrativeOrder?->order_number ?? null,
                ];
            })->toArray(),
        ];
    }

    /**
     * الحصول على معلومات استخدام كتاب شكر (الدالة القديمة - للتوافق)
     */
    private function getLetterUsageInfo(int $letterId, int $employeeId, ?string $purpose, int $year, string $category): array
    {
        // ✅ استخدام الجدول الموحد لجميع أنواع الكتب
        $usages = AppreciationLetterUsage::with('administrativeOrder')
            ->where('appreciation_letter_id', $letterId)
            ->where('employee_id', $employeeId)
            ->where('year', $year);

        if ($purpose) {
            $usages->where('used_for', $purpose);
        }

        $usageRecords = $usages->get();

        return [
            'is_used' => $usageRecords->isNotEmpty(),
            'used_for_allowance' => $usageRecords->where('used_for', 'allowance')->isNotEmpty(),
            'used_for_promotion' => $usageRecords->where('used_for', 'promotion')->isNotEmpty(),
            'usage_details' => $usageRecords->map(function ($usage) {
                return [
                    'used_for' => $usage->used_for === 'allowance' ? 'علاوة' : 'ترفيع',
                    'used_date' => $usage->used_date->format('Y-m-d'),
                    'order_number' => $usage->administrativeOrder?->order_number,
                ];
            })->toArray(),
        ];
    }

    /**
     * ✅ تسجيل استخدام كتب الشكر للموظف في أمر إداري (مع دعم كتب رئيس الوزراء)
     *
     * @param Employee $employee الموظف
     * @param Carbon $fromDate تاريخ البداية (يبحث عن كتب تاريخها >= هذا التاريخ)
     * @param string $purpose الغرض (allowance/promotion)
     * @param int|null $orderId معرف الأمر الإداري
     * @param int|null $usedAtGrade الدرجة عند الاستخدام (اختياري - يستخدم الحالية إذا لم يُحدد)
     * @param int|null $usedAtStage المرحلة عند الاستخدام (اختياري - يستخدم الحالية إذا لم يُحدد)
     */
    public function recordLetterUsageForOrder(
        Employee $employee,
        Carbon $fromDate,
        string $purpose,
        ?int $orderId = null,
        ?int $usedAtGrade = null,
        ?int $usedAtStage = null
    ): array {
        $recorded = [];

        // ✅ استخدام الدرجة والمرحلة الحالية إذا لم تُحدد
        $gradeAtUsage = $usedAtGrade ?? $employee->job_grade_id;
        $stageAtUsage = $usedAtStage ?? $employee->career_stage_id;

        // ✅ استخراج السنة من التاريخ لتسجيلها في جدول الاستخدامات
        $year = $fromDate->year;

        // 1. كتب رئيس الوزراء أولاً
        $pmLetters = array_values($this->getAvailablePmLettersForEmployee($employee, $fromDate, $purpose));
        $pmCount = count($pmLetters);

        if ($pmCount >= 2) {
            // ✅ إذا وجد كتابان أو أكثر: تسجيل كتابين فقط (12 شهر) بدون كتب اعتيادية
            for ($i = 0; $i < 2; $i++) {
                AppreciationLetterUsage::recordUsage(
                    $pmLetters[$i]['id'],
                    $employee->id,
                    $purpose,
                    $year,
                    $orderId,
                    6,
                    $gradeAtUsage,
                    $stageAtUsage
                );
                $recorded[] = $pmLetters[$i];
            }
            // لا يتم إضافة كتب اعتيادية
            return $recorded;
        } elseif ($pmCount == 1) {
            // ✅ إذا وجد كتاب واحد: تسجيله + حد أقصى 2 كتب اعتيادية
            AppreciationLetterUsage::recordUsage(
                $pmLetters[0]['id'],
                $employee->id,
                $purpose,
                $year,
                $orderId,
                6,
                $gradeAtUsage,
                $stageAtUsage
            );
            $recorded[] = $pmLetters[0];
            $maxRegularLetters = 2;
        } else {
            // ✅ إذا لم يوجد كتاب رئيس وزراء: حد أقصى 3 كتب اعتيادية
            $maxRegularLetters = 3;
        }

        // 2. الكتب الاعتيادية
        $regularLetters = $this->getAvailableRegularLettersForEmployee($employee, $fromDate, $purpose);
        $count = 0;
        foreach ($regularLetters as $letter) {
            if ($count >= $maxRegularLetters) break;

            AppreciationLetterUsage::recordUsage(
                $letter['id'],
                $employee->id,
                $purpose,
                $year,
                $orderId,
                1,
                $gradeAtUsage,
                $stageAtUsage
            );

            $recorded[] = $letter;
            $count++;
        }

        return $recorded;
    }

    /**
     * ✅ الحصول على كتب الشكر من رئيس الوزراء القابلة للاستخدام
     *
     * @param Employee $employee
     * @param Carbon $fromDate تاريخ البداية (يبحث عن كتب تاريخها >= هذا التاريخ)
     * @param string $purpose
     * @return array
     */
    public function getAvailablePmLettersForEmployee(
        Employee $employee,
        Carbon $fromDate,
        string $purpose = 'allowance'
    ): array {
        // ✅ تمرير null للـ purpose لجلب كل الاستخدامات (بغض النظر عن الغرض)
        $allLetters = $this->getEmployeeAppreciationLetters($employee, $fromDate, null);

        // ✅ التحقق من أي استخدام سابق (مطلقاً - بغض النظر عن الغرض)
        return array_filter($allLetters, function ($letter) {
            if ($letter['credit_months'] !== 6 || $letter['status'] !== 'issued' || $letter['no_credit_leave']) {
                return false;
            }

            return !$letter['usage']['is_used'];
        });
    }

    /**
     * ✅ الحصول على كتب الشكر الاعتيادية القابلة للاستخدام
     *
     * @param Employee $employee
     * @param Carbon $fromDate تاريخ البداية (يبحث عن كتب تاريخها >= هذا التاريخ)
     * @param string $purpose
     * @return array
     */
    public function getAvailableRegularLettersForEmployee(
        Employee $employee,
        Carbon $fromDate,
        string $purpose = 'allowance'
    ): array {
        // ✅ تمرير null للـ purpose لجلب كل الاستخدامات (بغض النظر عن الغرض)
        $allLetters = $this->getEmployeeAppreciationLetters($employee, $fromDate, null);

        // ✅ التحقق من أي استخدام سابق (مطلقاً - بغض النظر عن الغرض)
        return array_filter($allLetters, function ($letter) {
            // يشمل كتب رئيس الوزراء الزايدة عن الحد (تنحسب شهر)
            if ($letter['credit_months'] !== 1 || $letter['status'] !== 'issued' || $letter['no_credit_leave']) {
                return false;
            }

            return !$letter['usage']['is_used'];
        });
    }

    /**
     * إضافة كتاب شكر فردي
     */
    public function createIndividualLetter(array $data, array $employeeIds): AppreciationLetter
    {
        $letter = AppreciationLetter::create([
            'title' => $data['title'],
            'letter_number' => $data['letter_number'] ?? null, // ✅ nullable - يُضاف عند الإصدار
            'letter_date' => $data['letter_date'] ?? null, // ✅ nullable - يُضاف عند الإصدار
            'year' => $data['year'],
            'type' => 'individual',
            'status' => 'draft', // ✅ الحالة الافتراضية: مسودة
            'letter_category' => $data['letter_category'] ?? 'regular',
            'notes' => $data['notes'] ?? null,
        ]);

        $letter->employees()->attach($employeeIds);

        return $letter;
    }

    /**
     * إضافة كتاب شكر جماعي
     */
    public function createCollectiveLetter(array $data, array $criteria): AppreciationLetter
    {
        $letter = AppreciationLetter::create([
            'title' => $data['title'],
            'letter_number' => $data['letter_number'] ?? null, // ✅ nullable - يُضاف عند الإصدار
            'letter_date' => $data['letter_date'] ?? null, // ✅ nullable - يُضاف عند الإصدار
            'year' => $data['year'],
            'type' => 'collective',
            'status' => 'draft', // ✅ الحالة الافتراضية: مسودة
            'letter_category' => $data['letter_category'] ?? 'regular',
            'notes' => $data['notes'] ?? null,
        ]);

        foreach ($criteria as $criterion) {
            $letter->criteria()->create([
                'criterion_type' => $criterion['type'],
                'criterion_value' => $criterion['value'] ?? null,
            ]);
        }

        return $letter;
    }

    /**
     * حساب مجموع القدم للموظف منذ التعيين (بدون تكرار)
     */
    public function getTotalAdvancementMonths(Employee $employee, string $purpose = 'allowance'): int
    {
        // ✅ استخدام appointment_date (الحقل الصحيح) بدلاً من hiring_date
        // ✅ مع fallback لـ career_stage_date أو job_grade_date إذا لم يكن موجوداً
        $startDate = $employee->appointment_date
            ?? $employee->career_stage_date
            ?? $employee->job_grade_date;

        if (!$startDate) {
            return 0;
        }

        $hiringDate = Carbon::parse($startDate);
        return $this->calculateAdvancementMonths($employee, $hiringDate, $purpose, true);
    }

    /**
     * ✅ الحصول على كتب الشكر القابلة للاستخدام (الدالة الأصلية للتوافق)
     *
     * @param Employee $employee
     * @param Carbon $fromDate تاريخ البداية (يبحث عن كتب تاريخها >= هذا التاريخ)
     * @param string $purpose
     * @return array
     */
    public function getAvailableLettersForEmployee(
        Employee $employee,
        Carbon $fromDate,
        string $purpose = 'allowance'
    ): array {
        // دمج كتب رئيس الوزراء والكتب الاعتيادية
        $pmLetters = $this->getAvailablePmLettersForEmployee($employee, $fromDate, $purpose);
        $regularLetters = $this->getAvailableRegularLettersForEmployee($employee, $fromDate, $purpose);

        return array_merge($pmLetters, $regularLetters);
    }



    /**
     * ⚡⚡⚡ حساب عدد كتب الشكر غير المستخدمة لمجموعة موظفين (Batch - محسّن للأداء)
     *
     * ✅ محدّث: يحسب الكتب التي تاريخها >= تاريخ دخول المرحلة (career_stage_date)
     *
     * @param \Illuminate\Support\Collection $employees مجموعة الموظفين
     * @param string $purpose 'allowance' or 'promotion'
     * @return array [employee_id => count]
     */
    public function getUnusedLettersCountBatch($employees, string $purpose = 'allowance'): array
    {
        $employeeIds = $employees->pluck('id')->toArray();
        $result = array_fill_keys($employeeIds, 0);

        if (empty($employeeIds)) {
            return $result;
        }

        // ✅ تحديد أقدم تاريخ دخول مرحلة
        $minDate = $employees->min(function ($emp) {
            $date = $emp->career_stage_date ?? $emp->job_grade_date ?? $emp->appointment_date;
            return $date ? Carbon::parse($date)->format('Y-m-d') : now()->format('Y-m-d');
        });

        // ⚡ جلب كل الكتب الفردية التي تاريخها >= أقدم تاريخ
        $individualLetters = AppreciationLetter::issued()->where('type', 'individual')
            ->whereDate('letter_date', '>=', $minDate)
            ->whereHas('employees', fn($q) => $q->whereIn('employee_id', $employeeIds))
            ->with([
                'employees' => fn($q) => $q->whereIn('employee_id', $employeeIds),
                'regularUsages' => fn($q) => $q->whereIn('employee_id', $employeeIds),
                'pmUsages' => fn($q) => $q->whereIn('employee_id', $employeeIds),
            ])
            ->get();

        // ⚡ جلب كل الكتب الجماعية التي تاريخها >= أقدم تاريخ
        $collectiveLetters = AppreciationLetter::issued()->where('type', 'collective')
            ->whereDate('letter_date', '>=', $minDate)
            ->with([
                'criteria',
                'regularUsages' => fn($q) => $q->whereIn('employee_id', $employeeIds),
                'pmUsages' => fn($q) => $q->whereIn('employee_id', $employeeIds),
            ])
            ->get();

        $noCreditPeriods = EmployeeLeave::noAppreciationCreditPeriods($employeeIds);

        // تجميع الاستخدامات للوصول السريع (بدون فلترة بالسنة)
        $regularUsagesMap = [];
        $pmUsagesMap = [];

        foreach ($individualLetters as $letter) {
            foreach ($letter->regularUsages as $usage) {
                $regularUsagesMap[$letter->id][$usage->employee_id] = true;
            }
            foreach ($letter->pmUsages as $usage) {
                $pmUsagesMap[$letter->id][$usage->employee_id] = true;
            }
        }

        foreach ($collectiveLetters as $letter) {
            foreach ($letter->regularUsages as $usage) {
                $regularUsagesMap[$letter->id][$usage->employee_id] = true;
            }
            foreach ($letter->pmUsages as $usage) {
                $pmUsagesMap[$letter->id][$usage->employee_id] = true;
            }
        }

        // ⚡ معالجة كل موظف
        foreach ($employees as $employee) {
            // ✅ استخدام career_stage_date كتاريخ بداية
            $startDate = $employee->career_stage_date ?? $employee->job_grade_date ?? $employee->appointment_date;
            if (!$startDate) {
                continue;
            }

            $empStartDate = Carbon::parse($startDate);
            $empNoCreditPeriods = $noCreditPeriods[$employee->id] ?? [];
            $count = 0;

            // الكتب الفردية
            foreach ($individualLetters as $letter) {
                // ✅ التحقق من تاريخ الكتاب >= تاريخ دخول المرحلة
                if (!$letter->letter_date || Carbon::parse($letter->letter_date)->lt($empStartDate)) {
                    continue;
                }

                // صادر خلال إجازة لا تمنح قدم
                if (EmployeeLeave::dateInPeriods($letter->letter_date, $empNoCreditPeriods)) {
                    continue;
                }

                // التحقق من أن الموظف مرتبط بالكتاب
                $isLinked = $letter->employees->contains('id', $employee->id);
                if (!$isLinked) continue;

                // التحقق من الاستخدام (بدون فلترة بالسنة)
                $isUsed = false;
                if ($letter->letter_category === 'prime_minister') {
                    $isUsed = isset($pmUsagesMap[$letter->id][$employee->id]);
                } else {
                    $isUsed = isset($regularUsagesMap[$letter->id][$employee->id]);
                }

                if (!$isUsed) {
                    $count++;
                }
            }

            // الكتب الجماعية
            foreach ($collectiveLetters as $letter) {
                // ✅ التحقق من تاريخ الكتاب >= تاريخ دخول المرحلة
                if (!$letter->letter_date || Carbon::parse($letter->letter_date)->lt($empStartDate)) {
                    continue;
                }

                // صادر خلال إجازة لا تمنح قدم
                if (EmployeeLeave::dateInPeriods($letter->letter_date, $empNoCreditPeriods)) {
                    continue;
                }

                // التحقق من انطباق المعايير
                if (!$letter->appliesToEmployee($employee)) continue;

                // التحقق من الاستخدام (بدون فلترة بالسنة)
                $isUsed = false;
                if ($letter->letter_category === 'prime_minister') {
                    $isUsed = isset($pmUsagesMap[$letter->id][$employee->id]);
                } else {
                    $isUsed = isset($regularUsagesMap[$letter->id][$employee->id]);
                }

                if (!$isUsed) {
                    $count++;
                }
            }

            $result[$employee->id] = $count;
        }

        return $result;
    }
}
