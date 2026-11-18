<?php

namespace App\Http\Requests\Financial;

use App\Models\Basic\Employee\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * البيانات المالية للموظف اللي يعدّلها المحاسب.
 * الدرجة والمرحلة والعنوان الوظيفي والشهادة مو منها: هذي ملك الموارد البشرية (أوامر/تصحيح/احتساب شهادة).
 */
class FinancialEmployeeRequest extends FormRequest
{
    public const LOOKUP_FIELDS = [
        'employee_status_id', 'contract_type_id', 'employment_type_id', 'assignment_type_id',
        'scientific_title_stage_id', 'danager_provision_id', 'university_service_id', 'marital_status_id',
        'children_count_id', 'electric_shock_id', 'security_guard_id', 'night_watchman_id',
        'driver_allowance_id', 'agricultural_risk_id',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $employeeId = Employee::where('url_address', $this->route('url_address'))->value('id');

        $rules = [
            'job_number' => ['required', 'digits:9', Rule::unique(Employee::class, 'job_number')->ignore($employeeId)],
            'card_id' => ['nullable', 'max:100'],
            'bank_name_id' => ['nullable', 'exists:bank_name,id'],
            'bank_account' => ['nullable', 'max:100'],
            'iban_code' => ['nullable', 'max:100'],
            'user_id_update' => ['nullable', 'integer'],
        ];

        foreach (self::LOOKUP_FIELDS as $field) {
            $rules[$field] = ['required', 'integer'];
        }

        return $rules;
    }

    protected function prepareForValidation()
    {
        $this->merge(['user_id_update' => auth()->id()]);
    }
}
