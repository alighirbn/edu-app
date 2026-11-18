<?php

namespace App\Services\Financial;

use App\Models\Basic\Employee\Employee;
use App\Models\Financial\Payroll;
use App\Models\Financial\Salary_Scale;
use DomainException;

/**
 * حساب الراتب على السيرفر. هذا المرجع الوحيد للمعادلة؛ الـ JS بالفورم بس يعرض نفس النتيجة.
 *
 * الصافي (total_salary_amount) = الاسمي + المخصصات − الاستقطاعات − كتب التنفيذ.
 * الحقل المحسوب (dynamic) قيمته من جدول البحث، إلا إذا المحاسب تجاوزه (override) فتنأخذ القيمة المدخلة.
 */
class PayrollCalculator
{
    /** العلاقات اللي يحتاجها الحساب. */
    public const EMPLOYEE_RELATIONS = [
        'get_contract_type',
        'get_payroll_facility.get_main_section_id',
        'get_facility.get_main_section_id', // بديل جهة الراتب (payroll_facility)
        'get_academic_achievement',
        'get_assignment_type',
        'get_danager_provision',
        'get_electric_shock',
        'get_university_service',
        'get_scientific_title_stage',
        'get_marital_status',
        'get_children_count',
        'get_night_watchman',
        'get_security_guard',
        'get_driver_allowance',
        'get_agricultural_risk',
    ];

    /** IDs اللي تتخزن بـ payroll_last_values للمقارنة بالشهر الجاي. */
    public const LAST_VALUE_IDS = [
        'children_count_id', 'marital_status_id', 'driver_allowance_id', 'agricultural_risk_id',
        'electric_shock_id', 'university_service_id', 'danager_provision_id', 'night_watchman_id',
        'security_guard_id', 'contract_type_id', 'assignment_type_id', 'job_grade_id', 'career_stage_id',
        'academic_achievement_id', 'scientific_title_stage_id', 'main_section_id',
    ];

    public static function dynamicFields(): array
    {
        return Payroll::DYNAMIC_ALLOWANCES + Payroll::DYNAMIC_DEDUCTIONS;
    }

    /** الراتب الاسمي من السلّم حسب درجة ومرحلة الموظف الحالية. */
    public function nominalSalary(Employee $employee): int
    {
        $salary = Salary_Scale::where('job_grade_id', $employee->job_grade_id)
            ->where('career_stage_id', $employee->career_stage_id)
            ->value('salary');

        if ($salary === null) {
            throw new DomainException('لا يوجد راتب اسمي في السلّم الراتبي لدرجة ومرحلة هذا الموظف. صحّح الدرجة/المرحلة من الموارد البشرية أولاً.');
        }

        return (int) $salary;
    }

    /** القيمة المتوقعة لكل حقل محسوب. */
    public function expectedAmounts(Employee $employee, int $nominal): array
    {
        $employee->loadMissing(self::EMPLOYEE_RELATIONS);

        $amounts = [];
        foreach (self::dynamicFields() as $field => $def) {
            $source = data_get($employee, $def['relation']);
            $value = (float) ($source->{$def['amount']} ?? 0);
            $type = (int) ($source->{$def['type']} ?? 0);

            $amounts[$field] = (int) round($type === Payroll::AMOUNT_TYPE_PERCENT ? $value * $nominal : $value);
        }

        return $amounts;
    }

    /**
     * يرجع خصائص الـ Payroll الجاهزة للحفظ (بدون الربط بالموظف/الشهر).
     *
     * @param  array  $input      القيم المدخلة (يدوية + المتجاوزة + كتب التنفيذ + الأيام + الملاحظات)
     * @param  array  $overrides  أسماء الحقول المحسوبة اللي تجاوزها المحاسب
     */
    public function calculate(Employee $employee, array $input, array $overrides): array
    {
        $nominal = $this->nominalSalary($employee);
        $expected = $this->expectedAmounts($employee, $nominal);
        $overrides = array_values(array_intersect(array_keys($expected), $overrides));

        $attributes = [
            'nominal_salary_amount' => $nominal,
            'payroll_days' => (int) ($input['payroll_days'] ?? 30),
            'payroll_missing_days' => (int) ($input['payroll_missing_days'] ?? 0),
            'overridden_fields' => $overrides,
            'Debit_increases_1_allowance_note' => $input['Debit_increases_1_allowance_note'] ?? null,
            'Debit_increases_2_allowance_note' => $input['Debit_increases_2_allowance_note'] ?? null,
        ];

        foreach ($expected as $field => $amount) {
            $attributes[$field] = in_array($field, $overrides, true) ? $this->money($input[$field] ?? 0) : $amount;
        }

        foreach (array_merge(Payroll::MANUAL_ALLOWANCES, Payroll::MANUAL_DEDUCTIONS, Payroll::mailAmountFields()) as $field) {
            $attributes[$field] = $this->money($input[$field] ?? 0);
        }

        foreach (Payroll::mailIdFields() as $field) {
            $attributes[$field] = filled($input[$field] ?? null) ? trim($input[$field]) : null;
        }

        $attributes['total_salary_amount'] = $this->net($attributes);

        return $attributes;
    }

    /** الصافي من خصائص راتب. */
    public function net(array $attributes): int
    {
        $sum = fn (array $fields) => array_sum(array_map(fn ($f) => (int) ($attributes[$f] ?? 0), $fields));

        return (int) ($attributes['nominal_salary_amount'] ?? 0)
            + $sum(Payroll::allowanceFields())
            - $sum(Payroll::deductionFields())
            - $sum(Payroll::mailAmountFields());
    }

    /** IDs آخر القيم: ID الموظف الحالي، أو "غير محدد" إذا أي حقل مرتبط به متجاوز. */
    public function lastValueIds(Employee $employee, array $overrides): array
    {
        $ids = [];
        foreach (self::LAST_VALUE_IDS as $column) {
            $ids[$column] = $this->employeeIdValue($employee, $column);
        }

        foreach (self::dynamicFields() as $field => $def) {
            if (in_array($field, $overrides, true)) {
                $ids[$def['id']] = Payroll::UNSPECIFIED_ID;
            }
        }

        return $ids;
    }

    /**
     * المتغيرات بين آخر راتب ووضع الموظف الحالي (عمود الملاحظات بقائمة الموظفين).
     * يحتاج get_payroll_last_values و get_last_payroll و get_payroll_facility و get_facility محمّلة.
     */
    public function changeNotes(Employee $employee): array
    {
        $last = $employee->get_payroll_last_values;
        $payroll = $employee->get_last_payroll;
        if (!$last || !$payroll) {
            return [];
        }

        $labels = [
            'children_count_id' => 'word.children_count_id',
            'main_section_id' => 'word.note_main_section_id',
            'marital_status_id' => 'word.marital_status_id',
            'driver_allowance_id' => 'word.driver_allowance_id',
            'agricultural_risk_id' => 'word.agricultural_risk_id',
            'electric_shock_id' => 'word.electric_shock_id',
            'university_service_id' => 'word.University_service_id',
            'danager_provision_id' => 'word.danager_provision_id',
            'night_watchman_id' => 'word.night_watchman_id',
            'security_guard_id' => 'word.security_guard_id',
            'contract_type_id' => 'word.note_contract_type_id',
            'assignment_type_id' => 'word.assignment_type_id',
            'job_grade_id' => 'word.note_job_grade_id',
            'career_stage_id' => 'word.note_career_stage_id',
            'academic_achievement_id' => 'word.academic_achievement_id',
            'scientific_title_stage_id' => 'word.scientific_title_stage_id',
        ];

        $notes = [];
        foreach ($labels as $column => $label) {
            if ((int) $last->{$column} !== (int) $this->employeeIdValue($employee, $column)) {
                $notes[] = __($label);
            }
        }

        $manual = array_sum(array_map(fn ($f) => (int) $payroll->{$f}, Payroll::MANUAL_ALLOWANCES));
        if ($manual !== 0) {
            $notes[] = __('word.note_allowance');
        }

        $mails = array_sum(array_map(fn ($f) => (int) $payroll->{$f}, Payroll::mailAmountFields()));
        if ($mails !== 0) {
            $notes[] = __('word.implementation');
        }

        return $notes;
    }

    private function employeeIdValue(Employee $employee, string $column): ?int
    {
        $value = $column === 'main_section_id'
            ? data_get($employee, 'payroll_facility.main_section_id')
            : $employee->{$column};

        return $value === null ? null : (int) $value;
    }

    private function money($value): int
    {
        return (int) round((float) $value);
    }
}
