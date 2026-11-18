@php
    $editing = (bool) $payroll;
    $overridden = $editing ? ($payroll->overridden_fields ?? []) : [];
    if ($editing && $payroll->overridden_fields === null) {
        // رواتب قديمة قبل حفظ التجاوزات: أي حقل يختلف عن المتوقع نعتبره متجاوز
        $overridden = collect($expected)->filter(fn ($v, $f) => (int) $payroll->{$f} !== (int) $v)->keys()->all();
    }
    $overridden = old() ? (array) old('override', []) : $overridden;

    // قيمة حقل: old ← الراتب الحالي ← (لكتب التنفيذ) آخر القيم ← افتراضي
    $value = function (string $field, $default = 0) use ($payroll, $last) {
        if (old($field) !== null) {
            return old($field);
        }
        if ($payroll) {
            return $payroll->{$field};
        }
        if ($last && str_starts_with($field, 'implementation_mail_')) {
            return $last->{$field};
        }
        return $default;
    };

    $inputClass = 'mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500';
    $readonlyClass = 'bg-gray-100';
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $editing ? 'تعديل راتب' : 'حساب راتب' }} — {{ $employee->full_name }}
            <span class="text-base text-gray-500">(الشهر {{ $month->label }})</span>
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('financial.partials.flash')

            <div class="mb-6 flex flex-wrap gap-3">
                <a href="{{ route('payroll.employees_list') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                    رجوع لقائمة الموظفين
                </a>
            </div>

            @include('financial.payroll.partials.employee_card')

            <form method="POST" id="payroll-form"
                action="{{ $editing ? route('payroll.update', $payroll->url_address) : route('payroll.store', $employee->url_address) }}">
                @csrf
                @if ($editing)
                    @method('PATCH')
                @endif

                {{-- الراتب الاسمي والأيام --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">الراتب الاسمي</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">الراتب الاسمي (من السلّم الراتبي)</label>
                                <input type="text" readonly value="{{ number_format($nominal) }}" class="{{ $inputClass }} {{ $readonlyClass }}">
                                <input type="hidden" id="nominal" value="{{ $nominal }}">
                            </div>
                            <div>
                                <label for="payroll_days" class="block text-sm font-medium text-gray-700">{{ __('word.payroll_days') }}</label>
                                <input type="number" name="payroll_days" id="payroll_days" min="0" max="31" value="{{ $value('payroll_days', 30) }}" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label for="payroll_missing_days" class="block text-sm font-medium text-gray-700">{{ __('word.payroll_missing_days') }}</label>
                                <input type="number" name="payroll_missing_days" id="payroll_missing_days" min="0" max="31" value="{{ $value('payroll_missing_days', 0) }}" class="{{ $inputClass }}">
                                <p class="mt-1 text-xs text-gray-500">للتوثيق فقط؛ لا يُحتسب تناسب الأيام آلياً.</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- المخصصات --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-1 border-b pb-2">{{ __('word.allowances') }}</h3>
                        <p class="text-xs text-gray-500 mb-4">الحقول الرمادية محسوبة من بيانات الموظف. أشّر "تعديل يدوي" لتجاوز القيمة.</p>
                        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
                            @foreach (array_keys(\App\Models\Financial\Payroll::DYNAMIC_ALLOWANCES) as $field)
                                @include('financial.payroll.partials.dynamic_field', ['field' => $field, 'kind' => 'allowance'])
                            @endforeach
                            @foreach (\App\Models\Financial\Payroll::MANUAL_ALLOWANCES as $field)
                                <div>
                                    <label for="{{ $field }}" class="block text-sm font-medium text-gray-700">{{ __('word.' . $field) }}</label>
                                    <input type="number" step="1" min="0" name="{{ $field }}" id="{{ $field }}" value="{{ $value($field) }}"
                                        class="{{ $inputClass }} js-amount" data-kind="allowance">
                                    @if (in_array($field, ['Debit_increases_1_allowance_amount', 'Debit_increases_2_allowance_amount']))
                                        @php $noteField = str_replace('_amount', '_note', $field); @endphp
                                        <input type="text" name="{{ $noteField }}" value="{{ $value($noteField, '') }}" maxlength="100"
                                            placeholder="ملاحظة" class="{{ $inputClass }} text-xs">
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- الاستقطاعات --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ __('word.deduction') }}</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
                            @foreach (array_keys(\App\Models\Financial\Payroll::DYNAMIC_DEDUCTIONS) as $field)
                                @include('financial.payroll.partials.dynamic_field', ['field' => $field, 'kind' => 'deduction'])
                            @endforeach
                            @foreach (\App\Models\Financial\Payroll::MANUAL_DEDUCTIONS as $field)
                                <div>
                                    <label for="{{ $field }}" class="block text-sm font-medium text-gray-700">{{ __('word.' . $field) }}</label>
                                    <input type="number" step="1" min="0" name="{{ $field }}" id="{{ $field }}" value="{{ $value($field) }}"
                                        class="{{ $inputClass }} js-amount" data-kind="deduction">
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- كتب التنفيذ --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-1 border-b pb-2">{{ __('word.implementation') }}</h3>
                        <p class="text-xs text-gray-500 mb-4">رقم الكتاب ومبلغ الاستقطاع. القيم تُنقل تلقائياً من آخر راتب.</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            @for ($i = 1; $i <= \App\Models\Financial\Payroll::MAIL_COUNT; $i++)
                                <div class="border rounded-md p-3">
                                    <label class="block text-xs font-medium text-gray-500">{{ __('word.implementation_mail_' . $i . '_id') }}</label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <input type="text" name="implementation_mail_{{ $i }}_id" maxlength="100" placeholder="رقم الكتاب"
                                            value="{{ $value('implementation_mail_' . $i . '_id', '') }}" class="{{ $inputClass }}">
                                        <input type="number" step="1" min="0" name="implementation_mail_{{ $i }}_amount" placeholder="المبلغ"
                                            value="{{ $value('implementation_mail_' . $i . '_amount') }}" class="{{ $inputClass }} js-amount" data-kind="mail">
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>
                </div>

                {{-- الخلاصة والحفظ --}}
                <div class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow sticky bottom-0">
                    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 items-center">
                        <div>
                            <div class="text-xs text-gray-500">الاسمي</div>
                            <div class="text-lg font-bold">{{ number_format($nominal) }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">المخصصات</div>
                            <div class="text-lg font-bold text-green-700" id="sum-allowance">0</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">الاستقطاعات + كتب التنفيذ</div>
                            <div class="text-lg font-bold text-red-700" id="sum-deduction">0</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">الصافي</div>
                            <div class="text-2xl font-bold text-blue-700" id="sum-net">0</div>
                        </div>
                        <div class="text-left">
                            <button type="submit"
                                class="inline-flex items-center px-6 py-3 bg-blue-600 border border-transparent rounded-md font-semibold text-sm text-white hover:bg-blue-700 transition">
                                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                                حفظ الراتب
                            </button>
                        </div>
                    </div>
                    <p class="mt-2 text-xs text-gray-500">الحساب النهائي يتم على الخادم بنفس المعادلة؛ هذه معاينة.</p>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function() {
            const form = document.getElementById('payroll-form');
            const nominal = parseInt(document.getElementById('nominal').value, 10) || 0;
            const fmt = new Intl.NumberFormat('en-US');

            function recalc() {
                const sums = { allowance: 0, deduction: 0, mail: 0 };
                form.querySelectorAll('.js-amount').forEach(function(input) {
                    sums[input.dataset.kind] += Math.round(parseFloat(input.value) || 0);
                });
                const deductions = sums.deduction + sums.mail;
                document.getElementById('sum-allowance').textContent = fmt.format(sums.allowance);
                document.getElementById('sum-deduction').textContent = fmt.format(deductions);
                document.getElementById('sum-net').textContent = fmt.format(nominal + sums.allowance - deductions);
            }

            form.querySelectorAll('.js-override').forEach(function(checkbox) {
                checkbox.addEventListener('change', function() {
                    const input = document.getElementById(checkbox.dataset.input);
                    input.readOnly = !checkbox.checked;
                    input.classList.toggle('bg-gray-100', !checkbox.checked);
                    input.classList.toggle('bg-yellow-50', checkbox.checked);
                    if (!checkbox.checked) {
                        input.value = input.dataset.expected;
                    } else {
                        input.focus();
                        input.select();
                    }
                    recalc();
                });
            });

            form.addEventListener('input', recalc);
            recalc();
        })();
    </script>
</x-app-layout>
