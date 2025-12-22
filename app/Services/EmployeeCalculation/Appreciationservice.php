<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\HR\AppreciationLetter;
use App\Models\HR\AppreciationLetterUsage;
use App\Models\HR\PmAppreciationUsage;
use Carbon\Carbon;

class AppreciationService
{
    /**
     * ✅ حساب القدم بالأشهر من كتب الشكر منذ تاريخ معين (مع دعم كتب رئيس الوزراء)
     *
     * القواعد:
     * - كتاب شكر اعتيادي = 1 شهر
     * - كتاب شكر من رئيس الوزراء = 6 أشهر
     * - الحد الأقصى: 3 كتب اعتيادية = 3 أشهر
     * - إذا كان هناك كتاب رئيس وزراء + 2 اعتيادي = 8 أشهر (6+2)
     * - لا يمكن احتساب كتابين من رئيس الوزراء في نفس السنة
     *
     * @param Employee $employee
     * @param Carbon $fromDate تاريخ البداية (آخر علاوة/ترفيع أو بداية الدرجة)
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
        $totalMonths = 0;

        // الحصول على السنوات من التاريخ المحدد حتى الآن
        $startYear = $fromDate->year;
        $endYear = now()->year;

        for ($year = $startYear; $year <= $endYear; $year++) {
            $monthsInYear = $this->calculateAdvancementMonthsForYear(
                $employee,
                $year,
                $purpose,
                $checkUsage
            );
            $totalMonths += $monthsInYear;
        }

        return $totalMonths;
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

        // استعلام واحد لكل الكتب الفردية
        $individualLettersQuery = AppreciationLetter::where('type', 'individual')
            ->where('year', $year)
            ->whereHas('employees', fn($q) => $q->where('employee_id', $employee->id));

        if ($checkUsage) {
            $individualLettersQuery->with([
                'regularUsages' => fn($q) => $q->where('employee_id', $employee->id)
                    ->where('year', $year)
                    ->where('used_for', $purpose),
                'pmUsages' => fn($q) => $q->where('employee_id', $employee->id)
                    ->where('year', $year)
                    ->where('used_for', $purpose)
            ]);
        }

        $individualLetters = $individualLettersQuery->get();

        foreach ($individualLetters as $letter) {
            $isUsed = false;

            if ($checkUsage) {
                if ($letter->letter_category === 'prime_minister') {
                    $isUsed = $letter->pmUsages->isNotEmpty();
                } else {
                    $isUsed = $letter->regularUsages->isNotEmpty();
                }
            }

            if (!$isUsed) {
                if ($letter->letter_category === 'prime_minister') {
                    $pmLettersCount++;
                } else {
                    $regularIndividualCount++;
                }
            }
        }

        // استعلام للكتب الجماعية
        $collectiveLettersQuery = AppreciationLetter::with('criteria')
            ->where('type', 'collective')
            ->where('year', $year);

        if ($checkUsage) {
            $collectiveLettersQuery->with([
                'regularUsages' => fn($q) => $q->where('employee_id', $employee->id)
                    ->where('year', $year)
                    ->where('used_for', $purpose),
                'pmUsages' => fn($q) => $q->where('employee_id', $employee->id)
                    ->where('year', $year)
                    ->where('used_for', $purpose)
            ]);
        }

        $collectiveLetters = $collectiveLettersQuery->get();

        foreach ($collectiveLetters as $letter) {
            if ($letter->appliesToEmployee($employee)) {
                $isUsed = false;

                if ($checkUsage) {
                    if ($letter->letter_category === 'prime_minister') {
                        $isUsed = $letter->pmUsages->isNotEmpty();
                    } else {
                        $isUsed = $letter->regularUsages->isNotEmpty();
                    }
                }

                if (!$isUsed) {
                    if ($letter->letter_category === 'prime_minister') {
                        $pmLettersCount++;
                    } else {
                        $regularCollectiveCount++;
                    }
                }
            }
        }

        // حساب الأشهر
        $pmMonths = min($pmLettersCount, 1) * 6; // كتاب واحد فقط من رئيس الوزراء في السنة

        // مجموع الكتب الاعتيادية
        $regularTotalCount = $regularIndividualCount + $regularCollectiveCount;

        // حساب الأشهر من الكتب الاعتيادية
        if ($pmLettersCount > 0) {
            // إذا كان هناك كتاب رئيس وزراء، يمكن إضافة كتابين اعتياديين فقط
            $regularMonths = min($regularTotalCount, 2);
        } else {
            // إذا لم يكن هناك كتاب رئيس وزراء، الحد الأقصى 3 كتب اعتيادية
            $regularMonths = min($regularTotalCount, 3);
        }

        // المجموع النهائي
        return $pmMonths + $regularMonths;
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
        $pmIndividualQuery = AppreciationLetter::where('type', 'individual')
            ->where('letter_category', 'prime_minister')
            ->where('year', $year)
            ->whereHas('employees', function ($q) use ($employee) {
                $q->where('employee_id', $employee->id);
            });

        $pmIndividualLetters = $pmIndividualQuery->get();

        // كتب جماعية من رئيس الوزراء
        $pmCollectiveLetters = AppreciationLetter::with('criteria')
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

        // تصفية الكتب غير المستخدمة
        $unusedCount = 0;
        foreach ($allPmLetters as $letter) {
            if (!PmAppreciationUsage::isLetterUsed($letter->id, $employee->id, $purpose, $year)) {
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
        $query = AppreciationLetter::where('type', 'individual')
            ->where('letter_category', 'regular')
            ->where('year', $year)
            ->whereHas('employees', function ($q) use ($employee) {
                $q->where('employee_id', $employee->id);
            });

        $letters = $query->get();

        if (!$checkUsage) {
            return $letters->count();
        }

        // تصفية الكتب غير المستخدمة
        $unusedCount = 0;
        foreach ($letters as $letter) {
            if (!AppreciationLetterUsage::isLetterUsed($letter->id, $employee->id, $purpose, $year)) {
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
        $collectiveLetters = AppreciationLetter::with('criteria')
            ->where('type', 'collective')
            ->where('letter_category', 'regular')
            ->where('year', $year)
            ->get();

        $count = 0;

        foreach ($collectiveLetters as $letter) {
            if ($letter->appliesToEmployee($employee)) {
                // التحقق من عدم الاستخدام السابق
                if (!$checkUsage || !AppreciationLetterUsage::isLetterUsed($letter->id, $employee->id, $purpose, $year)) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * ✅ الحصول على كل كتب الشكر للموظف مع حالة الاستخدام (محسّن - مع Eager Loading)
     */
    public function getEmployeeAppreciationLetters(
        Employee $employee,
        ?int $year = null,
        ?string $purpose = null
    ): array {
        $letters = [];

        // ⚡ تحسين: Eager Loading لاستخدامات الكتب لتجنب N+1 Query
        $usagesQuery = function ($query) use ($employee, $purpose, $year) {
            $query->where('employee_id', $employee->id);
            if ($year) {
                $query->where('year', $year);
            }
            if ($purpose) {
                $query->where('used_for', $purpose);
            }
        };

        // كتب الشكر الفردية مع Eager Loading
        $individualQuery = AppreciationLetter::where('type', 'individual')
            ->whereHas('employees', function ($query) use ($employee) {
                $query->where('employee_id', $employee->id);
            })
            ->with([
                'regularUsages' => $usagesQuery,
                'pmUsages' => $usagesQuery,
            ]);

        if ($year) {
            $individualQuery->where('year', $year);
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
                'category' => $letter->letter_category === 'prime_minister' ? 'رئيس وزراء' : 'اعتيادي',
                'credit_months' => $letter->letter_category === 'prime_minister' ? 6 : 1,
                'usage' => $this->getLetterUsageInfoFromLoaded($letter, $purpose),
            ];
        }

        // كتب الشكر الجماعية مع Eager Loading
        $collectiveQuery = AppreciationLetter::with([
                'criteria',
                'regularUsages' => $usagesQuery,
                'pmUsages' => $usagesQuery,
            ])
            ->where('type', 'collective');

        if ($year) {
            $collectiveQuery->where('year', $year);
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
                    'category' => $letter->letter_category === 'prime_minister' ? 'رئيس وزراء' : 'اعتيادي',
                    'credit_months' => $letter->letter_category === 'prime_minister' ? 6 : 1,
                    'usage' => $this->getLetterUsageInfoFromLoaded($letter, $purpose),
                ];
            }
        }

        return $letters;
    }

    /**
     * ⚡ الحصول على معلومات استخدام كتاب من البيانات المحملة مسبقاً (محسّن)
     */
    private function getLetterUsageInfoFromLoaded(AppreciationLetter $letter, ?string $purpose): array
    {
        // ⚡ استخدام البيانات المحملة مسبقاً بدلاً من استعلام جديد
        if ($letter->letter_category === 'prime_minister') {
            $usageRecords = $letter->pmUsages ?? collect();
        } else {
            $usageRecords = $letter->regularUsages ?? collect();
        }

        return [
            'is_used' => $usageRecords->isNotEmpty(),
            'used_for_allowance' => $usageRecords->where('used_for', 'allowance')->isNotEmpty(),
            'used_for_promotion' => $usageRecords->where('used_for', 'promotion')->isNotEmpty(),
            'usage_details' => $usageRecords->map(function ($usage) {
                return [
                    'used_for' => $usage->used_for === 'allowance' ? 'علاوة' : 'ترفيع',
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
        if ($category === 'prime_minister') {
            // استخدام جدول منفصل لكتب رئيس الوزراء
            $usages = PmAppreciationUsage::with('administrativeOrder')
                ->where('appreciation_letter_id', $letterId)
                ->where('employee_id', $employeeId)
                ->where('year', $year);
        } else {
            // الكتب الاعتيادية
            $usages = AppreciationLetterUsage::with('administrativeOrder')
                ->where('appreciation_letter_id', $letterId)
                ->where('employee_id', $employeeId)
                ->where('year', $year);
        }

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
     */
    public function recordLetterUsageForOrder(
        Employee $employee,
        int $year,
        string $purpose,
        ?int $orderId = null
    ): array {
        $recorded = [];

        // 1. كتب رئيس الوزراء أولاً (كتاب واحد فقط)
        $pmLetters = $this->getAvailablePmLettersForEmployee($employee, $year, $purpose);
        if (!empty($pmLetters)) {
            $pmLetter = $pmLetters[0]; // أخذ أول كتاب متاح

            PmAppreciationUsage::recordUsage(
                $pmLetter['id'],
                $employee->id,
                $purpose,
                $year,
                $orderId
            );

            $recorded[] = $pmLetter;
            $maxRegularLetters = 2; // يمكن إضافة كتابين اعتياديين فقط
        } else {
            $maxRegularLetters = 3; // يمكن إضافة 3 كتب اعتيادية
        }

        // 2. الكتب الاعتيادية
        $regularLetters = $this->getAvailableRegularLettersForEmployee($employee, $year, $purpose);
        $count = 0;
        foreach ($regularLetters as $letter) {
            if ($count >= $maxRegularLetters) break;

            AppreciationLetterUsage::recordUsage(
                $letter['id'],
                $employee->id,
                $purpose,
                $year,
                $orderId,
                1
            );

            $recorded[] = $letter;
            $count++;
        }

        return $recorded;
    }

    /**
     * ✅ الحصول على كتب الشكر من رئيس الوزراء القابلة للاستخدام
     */
    public function getAvailablePmLettersForEmployee(
        Employee $employee,
        int $year,
        string $purpose = 'allowance'
    ): array {
        $allLetters = $this->getEmployeeAppreciationLetters($employee, $year, $purpose);

        return array_filter($allLetters, function ($letter) use ($purpose) {
            if ($letter['category'] !== 'رئيس وزراء') {
                return false;
            }

            if ($purpose === 'allowance') {
                return !$letter['usage']['used_for_allowance'];
            } else {
                return !$letter['usage']['used_for_promotion'];
            }
        });
    }

    /**
     * ✅ الحصول على كتب الشكر الاعتيادية القابلة للاستخدام
     */
    public function getAvailableRegularLettersForEmployee(
        Employee $employee,
        int $year,
        string $purpose = 'allowance'
    ): array {
        $allLetters = $this->getEmployeeAppreciationLetters($employee, $year, $purpose);

        return array_filter($allLetters, function ($letter) use ($purpose) {
            if ($letter['category'] !== 'اعتيادي') {
                return false;
            }

            if ($purpose === 'allowance') {
                return !$letter['usage']['used_for_allowance'];
            } else {
                return !$letter['usage']['used_for_promotion'];
            }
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
     */
    public function getAvailableLettersForEmployee(
        Employee $employee,
        int $year,
        string $purpose = 'allowance'
    ): array {
        // دمج كتب رئيس الوزراء والكتب الاعتيادية
        $pmLetters = $this->getAvailablePmLettersForEmployee($employee, $year, $purpose);
        $regularLetters = $this->getAvailableRegularLettersForEmployee($employee, $year, $purpose);

        return array_merge($pmLetters, $regularLetters);
    }



    /**
     * ⚡⚡⚡ حساب عدد كتب الشكر غير المستخدمة لمجموعة موظفين (Batch - محسّن للأداء)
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

        // تحديد نطاق السنوات
        $minYear = $employees->min(function ($emp) {
            $date = $emp->appointment_date ?? $emp->career_stage_date ?? $emp->job_grade_date;
            return $date ? Carbon::parse($date)->year : now()->year;
        });
        $maxYear = now()->year;

        // ⚡ جلب كل الكتب الفردية دفعة واحدة
        $individualLetters = AppreciationLetter::where('type', 'individual')
            ->whereBetween('year', [$minYear, $maxYear])
            ->whereHas('employees', fn($q) => $q->whereIn('employee_id', $employeeIds))
            ->with([
                'employees' => fn($q) => $q->whereIn('employee_id', $employeeIds),
                'regularUsages' => fn($q) => $q->whereIn('employee_id', $employeeIds)->where('used_for', $purpose),
                'pmUsages' => fn($q) => $q->whereIn('employee_id', $employeeIds)->where('used_for', $purpose),
            ])
            ->get();

        // ⚡ جلب كل الكتب الجماعية دفعة واحدة
        $collectiveLetters = AppreciationLetter::where('type', 'collective')
            ->whereBetween('year', [$minYear, $maxYear])
            ->with([
                'criteria',
                'regularUsages' => fn($q) => $q->whereIn('employee_id', $employeeIds)->where('used_for', $purpose),
                'pmUsages' => fn($q) => $q->whereIn('employee_id', $employeeIds)->where('used_for', $purpose),
            ])
            ->get();

        // تجميع الاستخدامات للوصول السريع
        $regularUsagesMap = [];
        $pmUsagesMap = [];

        foreach ($individualLetters as $letter) {
            foreach ($letter->regularUsages as $usage) {
                $regularUsagesMap[$letter->id][$usage->employee_id][$usage->year] = true;
            }
            foreach ($letter->pmUsages as $usage) {
                $pmUsagesMap[$letter->id][$usage->employee_id][$usage->year] = true;
            }
        }

        foreach ($collectiveLetters as $letter) {
            foreach ($letter->regularUsages as $usage) {
                $regularUsagesMap[$letter->id][$usage->employee_id][$usage->year] = true;
            }
            foreach ($letter->pmUsages as $usage) {
                $pmUsagesMap[$letter->id][$usage->employee_id][$usage->year] = true;
            }
        }

        // ⚡ معالجة كل موظف
        foreach ($employees as $employee) {
            $startDate = $employee->appointment_date ?? $employee->career_stage_date ?? $employee->job_grade_date;
            if (!$startDate) {
                continue;
            }

            $empStartYear = Carbon::parse($startDate)->year;
            $count = 0;

            // الكتب الفردية
            foreach ($individualLetters as $letter) {
                if ($letter->year < $empStartYear) continue;

                // التحقق من أن الموظف مرتبط بالكتاب
                $isLinked = $letter->employees->contains('id', $employee->id);
                if (!$isLinked) continue;

                // التحقق من الاستخدام
                $isUsed = false;
                if ($letter->letter_category === 'prime_minister') {
                    $isUsed = isset($pmUsagesMap[$letter->id][$employee->id][$letter->year]);
                } else {
                    $isUsed = isset($regularUsagesMap[$letter->id][$employee->id][$letter->year]);
                }

                if (!$isUsed) {
                    $count++;
                }
            }

            // الكتب الجماعية
            foreach ($collectiveLetters as $letter) {
                if ($letter->year < $empStartYear) continue;

                // التحقق من انطباق المعايير
                if (!$letter->appliesToEmployee($employee)) continue;

                // التحقق من الاستخدام
                $isUsed = false;
                if ($letter->letter_category === 'prime_minister') {
                    $isUsed = isset($pmUsagesMap[$letter->id][$employee->id][$letter->year]);
                } else {
                    $isUsed = isset($regularUsagesMap[$letter->id][$employee->id][$letter->year]);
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
