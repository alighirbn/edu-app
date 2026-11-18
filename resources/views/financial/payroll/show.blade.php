@php
    $P = \App\Models\Financial\Payroll::class;
    $employee = $payroll->get_employee;
    $overridden = $payroll->overridden_fields ?? [];
    $amountGrid = function (array $fields) use ($payroll, $overridden) {
        return collect($fields)->map(fn ($f) => [
            'label' => __('word.' . $f),
            'value' => (int) $payroll->{$f},
            'manual' => in_array($f, $overridden, true),
        ]);
    };
    $mails = collect(range(1, $P::MAIL_COUNT))
        ->map(fn ($i) => ['id' => $payroll->{"implementation_mail_{$i}_id"}, 'amount' => (int) $payroll->{"implementation_mail_{$i}_amount"}, 'label' => __("word.implementation_mail_{$i}_id")])
        ->filter(fn ($m) => $m['amount'] !== 0 || filled($m['id']));
    $open = $isCurrent && optional($payroll->get_financial_month)->isActive();
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            راتب {{ $employee->full_name }}
            <span class="text-base text-gray-500">— الشهر {{ $payroll->get_financial_month->label ?? $payroll->payroll_year . '/' . $payroll->payroll_month }}</span>
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('financial.partials.flash')

            <div class="mb-6 flex flex-wrap gap-3">
                <a href="{{ url()->previous() === url()->current() ? route('payroll.index') : url()->previous() }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                    رجوع
                </a>
                @if ($open)
                    @can('payroll-update')
                        <a href="{{ route('payroll.edit', $payroll->url_address) }}"
                            class="inline-flex items-center px-4 py-2 bg-yellow-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-yellow-600 transition">
                            تعديل
                        </a>
                    @endcan
                    @can('payroll-delete')
                        <form method="POST" action="{{ route('payroll.destroy', $payroll->url_address) }}" onsubmit="return confirm('حذف راتب هذا الشهر للموظف؟');">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 transition">
                                حذف
                            </button>
                        </form>
                    @endcan
                @endif
            </div>

            {{-- الخلاصة --}}
            <div class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                    <div>
                        <div class="text-xs text-gray-500">الموظف</div>
                        <div class="font-semibold">{{ $employee->full_name }}</div>
                        <div class="text-xs text-gray-500">{{ $employee->job_number }} · {{ $payroll->get_facility->name ?? '' }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">الاسمي</div>
                        <div class="text-lg font-bold">{{ number_format($payroll->nominal_salary_amount) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">الراتب الكلي (الاسمي + المخصصات)</div>
                        <div class="text-lg font-bold text-green-700">{{ number_format($payroll->gross_amount) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">الاستقطاعات + كتب التنفيذ</div>
                        <div class="text-lg font-bold text-red-700">{{ number_format($payroll->deductions_total) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">الصافي</div>
                        <div class="text-2xl font-bold text-blue-700">{{ number_format($payroll->total_salary_amount) }}</div>
                    </div>
                </div>
                <div class="mt-3 text-xs text-gray-500">
                    الأيام: {{ $payroll->payroll_days }} · الغياب: {{ $payroll->payroll_missing_days }}
                    @if ($employee->get_job_grade)
                        · الدرجة/المرحلة: {{ $employee->get_job_grade->job_grade }} / {{ $employee->get_career_stage->career_stage ?? '' }} (الحالية)
                    @endif
                </div>
            </div>

            @foreach ([['المخصصات', $P::allowanceFields(), 'text-green-700'], ['الاستقطاعات', $P::deductionFields(), 'text-red-700']] as [$title, $fields, $color])
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ $title }}</h3>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                            @foreach ($amountGrid($fields) as $item)
                                <div class="{{ $item['value'] === 0 ? 'opacity-50' : '' }}">
                                    <div class="text-xs text-gray-500">
                                        {{ $item['label'] }}
                                        @if ($item['manual'])
                                            <span class="text-yellow-600">(يدوي)</span>
                                        @endif
                                    </div>
                                    <div class="font-medium {{ $item['value'] ? $color : 'text-gray-900' }}">{{ number_format($item['value']) }}</div>
                                </div>
                            @endforeach
                        </div>
                        @if ($title === 'المخصصات' && ($payroll->Debit_increases_1_allowance_note || $payroll->Debit_increases_2_allowance_note))
                            <div class="mt-4 text-xs text-gray-600">
                                {{ $payroll->Debit_increases_1_allowance_note }} {{ $payroll->Debit_increases_2_allowance_note ? '· ' . $payroll->Debit_increases_2_allowance_note : '' }}
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ __('word.implementation') }}</h3>
                    @if ($mails->isEmpty())
                        <p class="text-sm text-gray-500">لا توجد استقطاعات بكتب تنفيذ.</p>
                    @else
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الخانة</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">رقم الكتاب</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المبلغ</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($mails as $mail)
                                    <tr>
                                        <td class="px-6 py-3 text-sm text-gray-500">{{ $mail['label'] }}</td>
                                        <td class="px-6 py-3 text-sm text-gray-900">{{ $mail['id'] }}</td>
                                        <td class="px-6 py-3 text-sm text-red-700">{{ number_format($mail['amount']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>

            <div class="text-xs text-gray-500 flex flex-wrap gap-6">
                @if ($payroll->get_user_create)
                    <span>أُضيف بواسطة {{ $payroll->get_user_create->name }} — {{ $payroll->created_at }}</span>
                @endif
                @if ($payroll->get_user_update)
                    <span>آخر تعديل {{ $payroll->get_user_update->name }} — {{ $payroll->updated_at }}</span>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
