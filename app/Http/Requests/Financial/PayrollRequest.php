<?php

namespace App\Http\Requests\Financial;

use App\Models\Financial\Payroll;
use App\Services\Financial\PayrollCalculator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * مدخلات فورم الراتب. الموظف والشهر والمحاسب والجهة والاسمي والصافي ما تنأخذ من الفورم؛
 * السيرفر يحددها ويحسبها (Payroll_Services + PayrollCalculator).
 */
class PayrollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $money = ['nullable', 'numeric', 'min:0', 'max:999999999'];

        $rules = [
            'payroll_days' => ['required', 'integer', 'between:0,31'],
            'payroll_missing_days' => ['required', 'integer', 'between:0,31'],
            'override' => ['nullable', 'array'],
            'override.*' => ['string', 'in:' . implode(',', array_keys(PayrollCalculator::dynamicFields()))],
            'Debit_increases_1_allowance_note' => ['nullable', 'string', 'max:100'],
            'Debit_increases_2_allowance_note' => ['nullable', 'string', 'max:100'],
        ];

        $amountFields = array_merge(
            array_keys(PayrollCalculator::dynamicFields()),
            Payroll::MANUAL_ALLOWANCES,
            Payroll::MANUAL_DEDUCTIONS,
            Payroll::mailAmountFields(),
        );
        foreach ($amountFields as $field) {
            $rules[$field] = $money;
        }
        foreach (Payroll::mailIdFields() as $field) {
            $rules[$field] = ['nullable', 'string', 'max:100'];
        }

        return $rules;
    }

    public function overrides(): array
    {
        return array_values((array) $this->validated('override', []));
    }

    public function attributes(): array
    {
        $fields = array_keys($this->rules());

        return array_combine($fields, array_map(fn ($f) => __('word.' . $f), $fields));
    }
}
