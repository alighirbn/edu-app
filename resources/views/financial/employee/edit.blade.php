@php
    $inputClass = 'mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500';
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            البيانات المالية — {{ $employee->full_name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('financial.partials.flash')

            <div class="mb-6 flex flex-wrap gap-3">
                <a href="{{ route('payroll.employees_list') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                    رجوع لقائمة الموظفين
                </a>
            </div>

            {{-- بيانات الموارد البشرية (عرض فقط) --}}
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6 rounded-lg text-sm">
                <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                    <div><div class="text-xs text-gray-500">جهة الراتب</div><div class="font-medium">{{ $employee->payroll_facility->name ?? '—' }}</div></div>
                    <div><div class="text-xs text-gray-500">العنوان الوظيفي</div><div class="font-medium">{{ $employee->get_job_title->job_title ?? '—' }}</div></div>
                    <div><div class="text-xs text-gray-500">الدرجة / المرحلة</div><div class="font-medium">{{ $employee->get_job_grade->job_grade ?? '—' }} / {{ $employee->get_career_stage->career_stage ?? '—' }}</div></div>
                    <div><div class="text-xs text-gray-500">الشهادة</div><div class="font-medium">{{ $employee->get_academic_achievement->academic_achievement ?? '—' }}</div></div>
                    <div class="text-xs text-blue-800 self-center">الدرجة والمرحلة والعنوان والشهادة تُعدَّل من الموارد البشرية فقط.</div>
                </div>
            </div>

            <form method="POST" action="{{ route('payroll.employee_update', $employee->url_address) }}">
                @csrf
                @method('PATCH')

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">التعريف والمصرف</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="job_number" class="block text-sm font-medium text-gray-700">{{ __('word.job_number') }}</label>
                                <input type="text" name="job_number" id="job_number" value="{{ old('job_number', $employee->job_number) }}" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">{{ __('word.full_name') }}</label>
                                <input type="text" readonly value="{{ $employee->full_name }}" class="{{ $inputClass }} bg-gray-100">
                            </div>
                            <div>
                                <label for="card_id" class="block text-sm font-medium text-gray-700">{{ __('word.card_id') }}</label>
                                <input type="text" name="card_id" id="card_id" value="{{ old('card_id', $employee->card_id) }}" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label for="bank_name_id" class="block text-sm font-medium text-gray-700">{{ __('word.bank_name_id') }}</label>
                                <select name="bank_name_id" id="bank_name_id" class="{{ $inputClass }}">
                                    <option value="">—</option>
                                    @foreach ($bank_names as $bank)
                                        <option value="{{ $bank->id }}" @selected(old('bank_name_id', $employee->bank_name_id) == $bank->id)>{{ $bank->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="bank_account" class="block text-sm font-medium text-gray-700">{{ __('word.bank_account_id') }}</label>
                                <input type="text" name="bank_account" id="bank_account" value="{{ old('bank_account', $employee->bank_account) }}" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label for="iban_code" class="block text-sm font-medium text-gray-700">{{ __('word.iban_code_id') }}</label>
                                <input type="text" name="iban_code" id="iban_code" value="{{ old('iban_code', $employee->iban_code) }}" class="{{ $inputClass }}">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">ما يحدد المخصصات والاستقطاعات</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
                            @foreach ($lookups as $field => [$options, $labelColumn])
                                <div>
                                    <label for="{{ $field }}" class="block text-sm font-medium text-gray-700">{{ __('word.' . $field) }}</label>
                                    <select name="{{ $field }}" id="{{ $field }}" class="{{ $inputClass }}">
                                        @foreach ($options as $option)
                                            <option value="{{ $option->id }}" @selected(old($field, $employee->{$field}) == $option->id)>{{ $option->{$labelColumn} }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                        class="inline-flex items-center px-6 py-3 bg-blue-600 border border-transparent rounded-md font-semibold text-sm text-white hover:bg-blue-700 transition">
                        حفظ والانتقال للراتب
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
