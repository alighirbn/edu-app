<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\HR\AppreciationLetter;
use Carbon\Carbon;

class AppreciationService
{
    /**
     * حساب القدم بالأشهر من كتب الشكر منذ تاريخ معين
     */
    public function calculateAdvancementMonths(Employee $employee, Carbon $fromDate): int
    {
        $totalMonths = 0;
        
        // الحصول على السنوات من التاريخ المحدد حتى الآن
        $startYear = $fromDate->year;
        $endYear = now()->year;

        for ($year = $startYear; $year <= $endYear; $year++) {
            $monthsInYear = $this->calculateAdvancementMonthsForYear($employee, $year);
            $totalMonths += $monthsInYear;
        }

        return $totalMonths;
    }

    /**
     * حساب القدم لسنة واحدة محددة
     */
    public function calculateAdvancementMonthsForYear(Employee $employee, int $year): int
    {
        // عدد كتب الشكر الفردية
        $individualCount = $this->getIndividualLettersCount($employee, $year);

        // عدد كتب الشكر الجماعية التي تنطبق على الموظف
        $collectiveCount = $this->getCollectiveLettersCount($employee, $year);

        // المجموع
        $totalCount = $individualCount + $collectiveCount;

        // الحد الأقصى 3 أشهر في السنة
        return min($totalCount, 3);
    }

    /**
     * عدد كتب الشكر الفردية للموظف في سنة محددة
     */
    private function getIndividualLettersCount(Employee $employee, int $year): int
    {
        return AppreciationLetter::where('type', 'individual')
            ->where('year', $year)
            ->whereHas('employees', function ($query) use ($employee) {
                $query->where('employee_id', $employee->id);
            })
            ->count();
    }

    /**
     * عدد كتب الشكر الجماعية التي تنطبق على الموظف في سنة محددة
     */
    private function getCollectiveLettersCount(Employee $employee, int $year): int
    {
        $collectiveLetters = AppreciationLetter::with('criteria')
            ->where('type', 'collective')
            ->where('year', $year)
            ->get();

        $count = 0;

        foreach ($collectiveLetters as $letter) {
            if ($letter->appliesToEmployee($employee)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * الحصول على كل كتب الشكر للموظف
     */
    public function getEmployeeAppreciationLetters(Employee $employee, ?int $year = null): array
    {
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
            $letters[] = [
                'id' => $letter->id,
                'title' => $letter->title,
                'letter_number' => $letter->letter_number,
                'letter_date' => $letter->letter_date,
                'year' => $letter->year,
                'type' => 'فردي',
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
                $letters[] = [
                    'id' => $letter->id,
                    'title' => $letter->title,
                    'letter_number' => $letter->letter_number,
                    'letter_date' => $letter->letter_date,
                    'year' => $letter->year,
                    'type' => 'جماعي',
                ];
            }
        }

        return $letters;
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
     * حساب مجموع القدم للموظف منذ التعيين
     */
    public function getTotalAdvancementMonths(Employee $employee): int
    {
        if (!$employee->appointment_date) {
            return 0;
        }

        $appointmentDate = Carbon::parse($employee->appointment_date);
        return $this->calculateAdvancementMonths($employee, $appointmentDate);
    }
}
