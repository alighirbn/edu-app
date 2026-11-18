@php
    $P = \App\Models\Financial\Payroll::class;
    $sumOf = fn ($p, array $fields) => array_sum(array_map(fn ($f) => (int) $p->{$f}, $fields));
    $allowanceFields = $P::allowanceFields();
    $deductionFields = $P::deductionFields();
    $mailFields = $P::mailAmountFields();
    // الأعمدة اللي مجموعها صفر بكل النتائج (مو بس الصفحة) تنخفي
    $nonZero = fn (array $fields) => array_values(array_filter($fields, fn ($f) => (int) $totals->{$f} !== 0));
    $columns = match ($view) {
        'allowances' => $nonZero($allowanceFields),
        'deductions' => $nonZero($deductionFields),
        default => [],
    };

    $th = 'px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider whitespace-nowrap';
    $td = 'px-4 py-3 text-sm whitespace-nowrap';
    $tabs = ['summary' => 'الخلاصة', 'allowances' => 'تفصيل المخصصات', 'deductions' => 'تفصيل الاستقطاعات'];
    $count = (int) $totals->employees_count;
    $totalsAllowances = $sumOf($totals, $allowanceFields);
    $totalsDeductions = $sumOf($totals, $deductionFields);
    $totalsMails = $sumOf($totals, $mailFields);
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            الرواتب مفصّلة بالموظفين — {{ $facility->name ?? 'كل الجهات' }}
            <span class="text-base text-gray-500">(الشهر {{ $month->label }})</span>
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('financial.partials.flash')

            <div class="mb-6 flex flex-wrap gap-3">
                <a href="{{ route('payroll.facility_sum', ['month_id' => $month->id]) }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                    رجوع لمجاميع الجهات
                </a>
                @if ($count)
                    <a href="{{ request()->fullUrlWithQuery(['print' => 1, 'page' => null]) }}" target="_blank"
                        class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                        <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                        </svg>
                        طباعة الكشف المفصّل
                    </a>
                @endif
                @if ($pending)
                    <a href="{{ route('payroll.employees_list', array_filter(['status' => 'pending', 'facility_id' => $facility->id ?? null])) }}"
                        class="inline-flex items-center px-4 py-2 bg-yellow-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-yellow-600 transition">
                        {{ number_format($pending) }} موظف لم يُحسب راتبه
                    </a>
                @endif
            </div>

            {{-- الفلاتر --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                        <input type="hidden" name="view" value="{{ $view }}">
                        <div>
                            <label for="month_id" class="block text-sm font-medium text-gray-700">الشهر المالي</label>
                            <select name="month_id" id="month_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                @foreach ($months as $m)
                                    <option value="{{ $m->id }}" @selected($month->id === $m->id)>{{ $m->label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="facility_id" class="block text-sm font-medium text-gray-700">الجهة</label>
                            <select name="facility_id" id="facility_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="">كل الجهات</option>
                                @foreach ($facilitys as $f)
                                    <option value="{{ $f->id }}" @selected($facility && $facility->id === $f->id)>{{ $f->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label for="search" class="block text-sm font-medium text-gray-700">بحث</label>
                            <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="الاسم أو الرقم الوظيفي"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">عرض</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- خلاصة النتائج --}}
            <div class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                    <div>
                        <div class="text-xs text-gray-500">الرواتب</div>
                        <div class="text-xl font-bold">{{ number_format($count) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">الراتب الكلي</div>
                        <div class="text-xl font-bold text-green-700">{{ number_format((int) $totals->nominal_salary_amount + $totalsAllowances) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">الاستقطاعات + كتب التنفيذ</div>
                        <div class="text-xl font-bold text-red-700">{{ number_format($totalsDeductions + $totalsMails) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">الصافي</div>
                        <div class="text-xl font-bold text-blue-700">{{ number_format((int) $totals->total_salary_amount) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">متوسط الصافي</div>
                        <div class="text-xl font-bold text-gray-700">{{ $count ? number_format(intdiv((int) $totals->total_salary_amount, $count)) : '—' }}</div>
                    </div>
                </div>
            </div>

            <div class="mb-4 flex flex-wrap gap-2">
                @foreach ($tabs as $key => $label)
                    <a href="{{ request()->fullUrlWithQuery(['view' => $key, 'page' => null]) }}"
                        class="px-4 py-2 rounded-md text-sm font-medium {{ $view === $key ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 shadow-sm hover:bg-gray-50' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if ($payrolls->count() === 0)
                        <div class="text-center py-12 text-gray-500">لا توجد رواتب مطابقة.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="{{ $th }}">#</th>
                                        <th class="{{ $th }}">الموظف</th>
                                        @unless ($facility)
                                            <th class="{{ $th }}">الجهة</th>
                                        @endunless
                                        <th class="{{ $th }}">الاسمي</th>
                                        @if ($view === 'summary')
                                            <th class="{{ $th }}">المخصصات</th>
                                            <th class="{{ $th }}">الراتب الكلي</th>
                                            <th class="{{ $th }}">الاستقطاعات</th>
                                            <th class="{{ $th }}">كتب التنفيذ</th>
                                        @else
                                            @foreach ($columns as $field)
                                                <th class="{{ $th }}">{{ __('word.' . $field) }}</th>
                                            @endforeach
                                            @if ($view === 'deductions')
                                                <th class="{{ $th }}">كتب التنفيذ</th>
                                            @endif
                                            <th class="{{ $th }}">{{ $view === 'allowances' ? 'مجموع المخصصات' : 'مجموع الاستقطاعات' }}</th>
                                        @endif
                                        <th class="{{ $th }}">الصافي</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($payrolls as $payroll)
                                        @php
                                            $emp = $payroll->get_employee;
                                            $allow = $sumOf($payroll, $allowanceFields);
                                            $ded = $sumOf($payroll, $deductionFields);
                                            $mails = $sumOf($payroll, $mailFields);
                                            $manual = $payroll->overridden_fields ?? [];
                                        @endphp
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="{{ $td }} text-gray-400">{{ $payrolls->firstItem() + $loop->index }}</td>
                                            <td class="px-4 py-3 text-sm">
                                                <a href="{{ route('payroll.show', $payroll->url_address) }}" class="font-medium text-gray-900 hover:text-blue-700">{{ $emp->full_name ?? '' }}</a>
                                                <div class="text-xs text-gray-500">
                                                    {{ $emp->job_number ?? '' }}
                                                    @if ($emp && $emp->get_job_grade)
                                                        · {{ $emp->get_job_grade->job_grade }}/{{ $emp->get_career_stage->career_stage ?? '' }}
                                                    @endif
                                                    @if ($manual)
                                                        · <span class="text-yellow-600" title="{{ collect($manual)->map(fn ($f) => __('word.' . $f))->implode('، ') }}">{{ count($manual) }} يدوي</span>
                                                    @endif
                                                </div>
                                            </td>
                                            @unless ($facility)
                                                <td class="px-4 py-3 text-sm text-gray-700">{{ $payroll->get_facility->name ?? '' }}</td>
                                            @endunless
                                            <td class="{{ $td }}">{{ number_format($payroll->nominal_salary_amount) }}</td>
                                            @if ($view === 'summary')
                                                <td class="{{ $td }}">{{ number_format($allow) }}</td>
                                                <td class="{{ $td }} text-green-700">{{ number_format($payroll->nominal_salary_amount + $allow) }}</td>
                                                <td class="{{ $td }} text-red-700">{{ number_format($ded) }}</td>
                                                <td class="{{ $td }} {{ $mails ? 'text-red-700' : 'text-gray-300' }}">{{ number_format($mails) }}</td>
                                            @else
                                                @foreach ($columns as $field)
                                                    <td class="{{ $td }} {{ $payroll->{$field} ? '' : 'text-gray-300' }} {{ in_array($field, $manual, true) ? 'bg-yellow-50' : '' }}">
                                                        {{ number_format((int) $payroll->{$field}) }}
                                                    </td>
                                                @endforeach
                                                @if ($view === 'deductions')
                                                    <td class="{{ $td }} {{ $mails ? '' : 'text-gray-300' }}">{{ number_format($mails) }}</td>
                                                @endif
                                                <td class="{{ $td }} font-semibold {{ $view === 'allowances' ? 'text-green-700' : 'text-red-700' }}">
                                                    {{ number_format($view === 'allowances' ? $allow : $ded + $mails) }}
                                                </td>
                                            @endif
                                            <td class="{{ $td }} font-semibold text-blue-700">{{ number_format($payroll->total_salary_amount) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-gray-50 font-semibold text-sm">
                                    <tr>
                                        <td class="px-4 py-3" colspan="{{ $facility ? 2 : 3 }}">مجموع كل النتائج ({{ number_format($count) }})</td>
                                        <td class="px-4 py-3">{{ number_format((int) $totals->nominal_salary_amount) }}</td>
                                        @if ($view === 'summary')
                                            <td class="px-4 py-3">{{ number_format($totalsAllowances) }}</td>
                                            <td class="px-4 py-3 text-green-700">{{ number_format((int) $totals->nominal_salary_amount + $totalsAllowances) }}</td>
                                            <td class="px-4 py-3 text-red-700">{{ number_format($totalsDeductions) }}</td>
                                            <td class="px-4 py-3 text-red-700">{{ number_format($totalsMails) }}</td>
                                        @else
                                            @foreach ($columns as $field)
                                                <td class="px-4 py-3">{{ number_format((int) $totals->{$field}) }}</td>
                                            @endforeach
                                            @if ($view === 'deductions')
                                                <td class="px-4 py-3">{{ number_format($totalsMails) }}</td>
                                            @endif
                                            <td class="px-4 py-3">{{ number_format($view === 'allowances' ? $totalsAllowances : $totalsDeductions + $totalsMails) }}</td>
                                        @endif
                                        <td class="px-4 py-3 text-blue-700">{{ number_format((int) $totals->total_salary_amount) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <div class="mt-4">{{ $payrolls->links() }}</div>
                        @if ($view !== 'summary')
                            <p class="mt-2 text-xs text-gray-500">الأعمدة الصفرية مخفية. الخلية الصفراء = قيمة معدّلة يدوياً.</p>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
