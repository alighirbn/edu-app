<?php

namespace App\Http\Requests\Financial;

use App\Models\Financial\Financial_Accountant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FinancialAccountantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $current = $this->route('url_address')
            ? Financial_Accountant::where('url_address', $this->route('url_address'))->value('id')
            : null;

        return [
            'name' => ['required', 'string', 'max:50'],
            'url_address' => ['required'],
            'department_id' => ['required', 'exists:department,id'],
            'user_id' => ['required', 'exists:users,id', Rule::unique('financial_accountant', 'user_id')->ignore($current)],
            'status' => ['required', Rule::in(array_keys(Financial_Accountant::STATUSES))],
            'user_id_create' => ['nullable', 'integer'],
            'user_id_update' => ['nullable', 'integer'],
            'facility' => ['nullable', 'array'],
            'facility.*' => ['integer', 'exists:facilitys,id'],
        ];
    }

    public function messages(): array
    {
        return ['user_id.unique' => 'هذا المستخدم مربوط بمحاسب آخر.'];
    }

    protected function prepareForValidation()
    {
        if ($this->routeIs('financial_accountant.store')) {
            $this->merge(['url_address' => Str::random(60), 'user_id_create' => auth()->id()]);
        } else {
            $this->merge(['url_address' => $this->route('url_address'), 'user_id_update' => auth()->id()]);
        }
    }
}
