<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\HR\AppreciationLetter;
use App\Models\HR\AppreciationLetterUsage;
use Carbon\Carbon;

class AppreciationService
{
    /**
     * ✅ حساب القدم بالأشهر من كتب الشكر منذ تاريخ معين (مع تجنب إعادة الاستخدام)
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
     * ✅ حساب القدم لسنة واحدة محددة (مع تجنب إعادة الاستخدام)
     * 
     * @param Employee $employee
     * @param int $year السنة
     * @param string $purpose 'allowance' or 'promotion'
     * @param bool $checkUsage هل نتحقق من الاستخدام السابق؟
     * @return int عدد الأشهر (max 3)
     */
    public function calculateAdvancementMonthsForYear(
        Employee $employee,
        int $year,
        string $purpose = 'allowance',
        bool $checkUsage = true
    ): int {
        // عدد كتب الشكر الفردية
        $individualCount = $this->getIndividualLettersCount($employee, $year, $purpose, $checkUsage);

        // عدد كتب الشكر الجماعية التي تنطبق على الموظف
        $collectiveCount = $this->getCollectiveLettersCount($employee, $year, $purpose, $checkUsage);

        // المجموع
        $totalCount = $individualCount + $collectiveCount;

        // الحد الأقصى 3 أشهر في السنة
        return min($totalCount, 3);
    }

    /**
     * ✅ عدد كتب الشكر الفردية للموظف في سنة محددة (غير المستخدمة)
     */
    private function getIndividualLettersCount(
        Employee $employee,
        int $year,
        string $purpose = 'allowance',
        bool $checkUsage = true
    ): int {
        $query = AppreciationLetter::where('type', 'individual')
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
     * ✅ عدد كتب الشكر الجماعية التي تنطبق على الموظف في سنة محددة (غير المستخدمة)
     */
    private function getCollectiveLettersCount(
        Employee $employee,
        int $year,
        string $purpose = 'allowance',
        bool $checkUsage = true
    ): int {
        $collectiveLetters = AppreciationLetter::with('criteria')
            ->where('type', 'collective')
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
     * ✅ الحصول على كل كتب الشكر للموظف مع حالة الاستخدام
     */
    public function getEmployeeAppreciationLetters(
        Employee $employee,
        ?int $year = null,
        ?string $purpose = null
    ): array {
        $letters = [];

        // كتب الشكر الفردية
        $individualQuery = AppreciationLetter::where('type', 'individual')
            ->whereHas('employees', function ($query) use ($employee) {
                $query->where('employee_id', $employee->id);
            });

        if ($year) {
            $individualQuery->where('year', $year);
        }

        $individualLetters = $individualQuery->get();

        foreach ($individualLetters as $letter) {
            $usageInfo = $this->getLetterUsageInfo($letter->id, $employee->id, $purpose, $letter->year);

            $letters[] = [
                'id' => $letter->id,
                'title' => $letter->title,
                'letter_number' => $letter->letter_number,
                'letter_date' => $letter->letter_date,
                'year' => $letter->year,
                'type' => 'فردي',
                'usage' => $usageInfo,
            ];
        }

        // كتب الشكر الجماعية
        $collectiveQuery = AppreciationLetter::with('criteria')
            ->where('type', 'collective');

        if ($year) {
            $collectiveQuery->where('year', $year);
        }

        $collectiveLetters = $collectiveQuery->get();

        foreach ($collectiveLetters as $letter) {
            if ($letter->appliesToEmployee($employee)) {
                $usageInfo = $this->getLetterUsageInfo($letter->id, $employee->id, $purpose, $letter->year);

                $letters[] = [
                    'id' => $letter->id,
                    'title' => $letter->title,
                    'letter_number' => $letter->letter_number,
                    'letter_date' => $letter->letter_date,
                    'year' => $letter->year,
                    'type' => 'جماعي',
                    'usage' => $usageInfo,
                ];
            }
        }

        return $letters;
    }

    /**
     * الحصول على معلومات استخدام كتاب شكر
     */
    private function getLetterUsageInfo(int $letterId, int $employeeId, ?string $purpose, int $year): array
    {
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
     * ✅ الحصول على كتب الشكر القابلة للاستخدام (غير المستخدمة)
     */
    public function getAvailableLettersForEmployee(
        Employee $employee,
        int $year,
        string $purpose = 'allowance'
    ): array {
        $allLetters = $this->getEmployeeAppreciationLetters($employee, $year, $purpose);

        return array_filter($allLetters, function ($letter) use ($purpose) {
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
            'letter_number' => $data['letter_number'],
            'letter_date' => $data['letter_date'],
            'year' => $data['year'],
            'type' => 'individual',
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
            'letter_number' => $data['letter_number'],
            'letter_date' => $data['letter_date'],
            'year' => $data['year'],
            'type' => 'collective',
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
        if (!$employee->hiring_date) {
            return 0;
        }

        $hiringDate = Carbon::parse($employee->hiring_date);
        return $this->calculateAdvancementMonths($employee, $hiringDate, $purpose, true);
    }

    /**
     * ✅ تسجيل استخدام كتب الشكر للموظف في أمر إداري
     */
    public function recordLetterUsageForOrder(
        Employee $employee,
        int $year,
        string $purpose,
        ?int $orderId = null
    ): array {
        $availableLetters = $this->getAvailableLettersForEmployee($employee, $year, $purpose);
        $recorded = [];

        $count = 0;
        foreach ($availableLetters as $letter) {
            if ($count >= 3) break; // الحد الأقصى 3 في السنة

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
}
