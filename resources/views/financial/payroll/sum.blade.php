@php
    $P = \App\Models\Financial\Payroll::class;
    $val = fn ($row, string $field) => (int) ($row->sums->{$field} ?? 0);
    $sumOf = fn ($row, array $fields) => array_sum(array_map(fn ($f) => $val($row, $f), $fields));
    $mailSum = fn ($row) => $sumOf($row, $P::mailAmountFields());

    $allowanceFields = $P::allowanceFields();
    $deductionFields = $P::deductionFields();
    // بالعرض التفصيلي نخفي الأعمدة اللي مجموعها صفر بكل الجهات
    $nonZero = fn (array $fields) => array_values(array_filter($fields, fn ($f) => $rows->sum(fn ($r) => $val($r, $f)) !== 0));

    $totals = [
        'employees' => $rows->sum('employees'),
        'paid' => $rows->sum('paid'),
        'nominal' => $rows->sum(fn ($r) => $val($r, 'nominal_salary_amount')),
        'allowances' => $rows->sum(fn ($r) => $sumOf($r, $allowanceFields)),
        'deductions' => $rows->sum(fn ($r) => $sumOf($r, $deductionFields)),
        'mails' => $rows->sum($mailSum),
        'net' => $rows->sum(fn ($r) => $val($r, 'total_salary_amount')),
    ];
    $totals['gross'] = $totals['nominal'] + $totals['allowances'];
    $pending = max(0, $totals['employees'] - $totals['paid']);
    $progress = $totals['employees'] ? (int) floor($totals['paid'] * 100 / $totals['employees']) : 0;

    $th = 'px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider whitespace-nowrap';
    $td = 'px-4 py-3 text-sm whitespace-nowrap';
    $tabs = ['summary' => 'الخلاصة', 'allowances' => 'تفصيل المخصصات', 'deductions' => 'تفصيل الاستقطاعات'];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            مجاميع الرواتب حسب الجهة
            @if ($month)
                <span class="text-base text-gray-500">— الشهر {{ $month->label }}</span>
            @endif
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('financial.partials.flash')

            {{-- أزرار + اختيار الشهر --}}
            <div class="mb-6 flex flex-wrap gap-3 items-end">
                <x-financial-dashboard-button />

                @if ($month && $totals['paid'])
                    <a href="{{ route('payroll.facility_detail', ['month_id' => $month->id, 'view' => $view]) }}"
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                        <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path>
                        </svg>
                        مفصّل بالموظفين
                    </a>
                    <a href="{{ route('payroll.facility_sum', ['month_id' => $month->id, 'print' => 1]) }}" target="_blank"
                        class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                        <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                        </svg>
                        طباعة الخلاصة التفصيلية
                    </a>
                    <a href="{{ route('payroll.export_csv', ['month_id' => $month->id]) }}"
                        class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 transition">
                        تصدير CSV للمصارف
                    </a>
                @endif

                <form method="GET" class="mr-auto">
                    <input type="hidden" name="view" value="{{ $view }}">
                    <label for="month_id" class="block text-sm font-medium text-gray-700">الشهر المالي</label>
                    <select name="month_id" id="month_id" onchange="this.form.submit()"
                        class="mt-1 block border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        @foreach ($months as $m)
                            <option value="{{ $m->id }}" @selected($month && $month->id === $m->id)>{{ $m->label }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            @if (!$month)
                <div class="bg-white shadow-sm sm:rounded-lg p-12 text-center text-gray-500">لا يوجد شهر مالي.</div>
            @else
                {{-- بطاقات الخلاصة --}}
                <div class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                        <div class="bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-xs text-gray-500">الموظفون</div>
                            <div class="text-2xl font-bold text-gray-900">{{ number_format($totals['employees']) }}</div>
                            <div class="text-xs text-gray-500">{{ number_format($rows->count()) }} جهة</div>
                        </div>
                        <div class="bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-xs text-gray-500">رواتب محسوبة</div>
                            <div class="text-2xl font-bold text-blue-700">{{ number_format($totals['paid']) }}</div>
                            <div class="mt-2 h-2 bg-gray-200 rounded-full overflow-hidden">
                                <div class="h-2 bg-blue-600 rounded-full" style="width: {{ $progress }}%"></div>
                            </div>
                            <div class="text-xs text-gray-500 mt-1">{{ $progress }}%</div>
                        </div>
                        <a href="{{ route('payroll.employees_list', ['status' => 'pending']) }}" class="bg-white rounded-lg p-4 shadow-sm hover:shadow-md transition">
                            <div class="text-xs text-gray-500">لم تُحسب بعد</div>
                            <div class="text-2xl font-bold {{ $pending ? 'text-yellow-600' : 'text-green-700' }}">{{ number_format($pending) }}</div>
                            <div class="text-xs text-blue-600">عرض الموظفين ←</div>
                        </a>
                        <div class="bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-xs text-gray-500">الراتب الكلي</div>
                            <div class="text-xl font-bold text-green-700">{{ number_format($totals['gross']) }}</div>
                            <div class="text-xs text-gray-500">منه مخصصات {{ number_format($totals['allowances']) }}</div>
                        </div>
                        <div class="bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-xs text-gray-500">الاستقطاعات</div>
                            <div class="text-xl font-bold text-red-700">{{ number_format($totals['deductions'] + $totals['mails']) }}</div>
                            <div class="text-xs text-gray-500">منها كتب تنفيذ {{ number_format($totals['mails']) }}</div>
                        </div>
                        <div class="bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-xs text-gray-500">الصافي</div>
                            <div class="text-xl font-bold text-blue-700">{{ number_format($totals['net']) }}</div>
                            @if ($previous && $previousNet !== null)
                                @php $diff = $totals['net'] - $previousNet; @endphp
                                <div class="text-xs {{ $diff >= 0 ? 'text-green-700' : 'text-red-700' }}">
                                    {{ $diff >= 0 ? '+' : '' }}{{ number_format($diff) }} عن {{ $previous->label }}
                                </div>
                            @endif
                            @if ($totals['paid'])
                                <div class="text-xs text-gray-500">المتوسط {{ number_format(intdiv($totals['net'], $totals['paid'])) }}</div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- تبويبات العرض --}}
                <div class="mb-4 flex flex-wrap gap-2">
                    @foreach ($tabs as $key => $label)
                        <a href="{{ request()->fullUrlWithQuery(['view' => $key]) }}"
                            class="px-4 py-2 rounded-md text-sm font-medium {{ $view === $key ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 shadow-sm hover:bg-gray-50' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        @if ($rows->isEmpty())
                            <div class="text-center py-12 text-gray-500">لا توجد جهات أو رواتب لهذا الشهر.</div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="{{ $th }}">الجهة</th>
                                            <th class="{{ $th }}">محسوب / الموظفون</th>
                                            @if ($view === 'summary')
                                                <th class="{{ $th }}">الاسمي</th>
                                                <th class="{{ $th }}">المخصصات</th>
                                                <th class="{{ $th }}">الراتب الكلي</th>
                                                <th class="{{ $th }}">الاستقطاعات</th>
                                                <th class="{{ $th }}">كتب التنفيذ</th>
                                                <th class="{{ $th }}">الصافي</th>
                                                <th class="{{ $th }}">متوسط الصافي</th>
                                            @elseif ($view === 'allowances')
                                                @php $columns = $nonZero($allowanceFields); @endphp
                                                @foreach ($columns as $field)
                                                    <th class="{{ $th }}">{{ __('word.' . $field) }}</th>
                                                @endforeach
                                                <th class="{{ $th }}">مجموع المخصصات</th>
                                            @else
                                                @php $columns = $nonZero($deductionFields); @endphp
                                                @foreach ($columns as $field)
                                                    <th class="{{ $th }}">{{ __('word.' . $field) }}</th>
                                                @endforeach
                                                <th class="{{ $th }}">كتب التنفيذ</th>
                                                <th class="{{ $th }}">مجموع الاستقطاعات</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        @foreach ($rows as $row)
                                            @php
                                                $rowPending = max(0, $row->employees - $row->paid);
                                                $rowAllowances = $sumOf($row, $allowanceFields);
                                                $rowDeductions = $sumOf($row, $deductionFields);
                                            @endphp
                                            <tr class="hover:bg-gray-50 transition">
                                                <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                                    @if ($row->facility)
                                                        @if ($row->paid)
                                                            <a href="{{ route('payroll.facility_detail', ['month_id' => $month->id, 'facility_id' => $row->facility->id, 'view' => $view]) }}"
                                                                class="text-blue-700 hover:text-blue-900" title="مفصّل بالموظفين">
                                                                {{ $row->facility->name }}
                                                            </a>
                                                        @else
                                                            {{ $row->facility->name }}
                                                        @endif
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td class="{{ $td }}">
                                                    <span class="{{ $rowPending ? 'text-yellow-700' : 'text-green-700' }} font-semibold">{{ number_format($row->paid) }}</span>
                                                    <span class="text-gray-500">/ {{ number_format($row->employees) }}</span>
                                                    @if ($rowPending && $row->facility)
                                                        <a href="{{ route('payroll.employees_list', ['facility_id' => $row->facility->id, 'status' => 'pending']) }}"
                                                            class="mr-1 px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                                            {{ $rowPending }} متبقي
                                                        </a>
                                                    @endif
                                                </td>
                                                @if ($view === 'summary')
                                                    <td class="{{ $td }}">{{ number_format($val($row, 'nominal_salary_amount')) }}</td>
                                                    <td class="{{ $td }}">{{ number_format($rowAllowances) }}</td>
                                                    <td class="{{ $td }} text-green-700">{{ number_format($val($row, 'nominal_salary_amount') + $rowAllowances) }}</td>
                                                    <td class="{{ $td }} text-red-700">{{ number_format($rowDeductions) }}</td>
                                                    <td class="{{ $td }} text-red-700">{{ number_format($mailSum($row)) }}</td>
                                                    <td class="{{ $td }} font-semibold text-blue-700">{{ number_format($val($row, 'total_salary_amount')) }}</td>
                                                    <td class="{{ $td }} text-gray-600">{{ $row->paid ? number_format(intdiv($val($row, 'total_salary_amount'), $row->paid)) : '—' }}</td>
                                                @elseif ($view === 'allowances')
                                                    @foreach ($columns as $field)
                                                        <td class="{{ $td }} {{ $val($row, $field) ? '' : 'text-gray-300' }}">{{ number_format($val($row, $field)) }}</td>
                                                    @endforeach
                                                    <td class="{{ $td }} font-semibold text-green-700">{{ number_format($rowAllowances) }}</td>
                                                @else
                                                    @foreach ($columns as $field)
                                                        <td class="{{ $td }} {{ $val($row, $field) ? '' : 'text-gray-300' }}">{{ number_format($val($row, $field)) }}</td>
                                                    @endforeach
                                                    <td class="{{ $td }}">{{ number_format($mailSum($row)) }}</td>
                                                    <td class="{{ $td }} font-semibold text-red-700">{{ number_format($rowDeductions + $mailSum($row)) }}</td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="bg-gray-50 font-semibold text-sm">
                                        <tr>
                                            <td class="px-4 py-3">المجموع</td>
                                            <td class="px-4 py-3 whitespace-nowrap">{{ number_format($totals['paid']) }} / {{ number_format($totals['employees']) }}</td>
                                            @if ($view === 'summary')
                                                <td class="px-4 py-3">{{ number_format($totals['nominal']) }}</td>
                                                <td class="px-4 py-3">{{ number_format($totals['allowances']) }}</td>
                                                <td class="px-4 py-3 text-green-700">{{ number_format($totals['gross']) }}</td>
                                                <td class="px-4 py-3 text-red-700">{{ number_format($totals['deductions']) }}</td>
                                                <td class="px-4 py-3 text-red-700">{{ number_format($totals['mails']) }}</td>
                                                <td class="px-4 py-3 text-blue-700">{{ number_format($totals['net']) }}</td>
                                                <td class="px-4 py-3 text-gray-600">{{ $totals['paid'] ? number_format(intdiv($totals['net'], $totals['paid'])) : '—' }}</td>
                                            @elseif ($view === 'allowances')
                                                @foreach ($columns as $field)
                                                    <td class="px-4 py-3">{{ number_format($rows->sum(fn ($r) => $val($r, $field))) }}</td>
                                                @endforeach
                                                <td class="px-4 py-3 text-green-700">{{ number_format($totals['allowances']) }}</td>
                                            @else
                                                @foreach ($columns as $field)
                                                    <td class="px-4 py-3">{{ number_format($rows->sum(fn ($r) => $val($r, $field))) }}</td>
                                                @endforeach
                                                <td class="px-4 py-3">{{ number_format($totals['mails']) }}</td>
                                                <td class="px-4 py-3 text-red-700">{{ number_format($totals['deductions'] + $totals['mails']) }}</td>
                                            @endif
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            @if ($view !== 'summary' && empty($columns))
                                <p class="mt-4 text-sm text-gray-500">لا توجد مبالغ بهذا التفصيل لهذا الشهر.</p>
                            @elseif ($view !== 'summary')
                                <p class="mt-4 text-xs text-gray-500">الأعمدة اللي مجموعها صفر بكل الجهات مخفية.</p>
                            @endif
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
