<?php

namespace App\Http\Requests\Financial;

use App\Models\Financial\Payroll_Date;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class Payroll_DateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $current = $this->route('url_address')
            ? Payroll_Date::where('url_address', $this->route('url_address'))->value('id')
            : null;

        return [
            'payroll_year' => ['required', 'integer', 'between:2000,2100'],
            'payroll_month' => [
                'required', 'integer', 'between:1,12',
                Rule::unique('payroll_date', 'payroll_month')
                    ->where('payroll_year', $this->input('payroll_year'))
                    ->ignore($current),
            ],
            'status' => ['required', Rule::in(array_keys(Payroll_Date::STATUSES))],
            'url_address' => ['required'],
            'user_id_create' => ['nullable', 'integer'],
            'user_id_update' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return ['payroll_month.unique' => 'هذا الشهر مضاف مسبقاً لنفس السنة.'];
    }

    protected function prepareForValidation()
    {
        if ($this->routeIs('payroll_date.store')) {
            $this->merge(['url_address' => Str::random(60), 'user_id_create' => auth()->id()]);
        } else {
            $this->merge(['url_address' => $this->route('url_address'), 'user_id_update' => auth()->id()]);
        }
    }
}
