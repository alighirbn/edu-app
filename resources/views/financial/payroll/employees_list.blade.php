<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            رواتب الموظفين
            @if ($month)
                <span class="text-base text-gray-500">— الشهر {{ $month->label }}</span>
            @endif
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('financial.partials.flash')

            @if (!$month)
                <div class="mb-4 p-4 bg-yellow-100 border border-yellow-400 text-yellow-800 rounded">
                    لا يوجد شهر مالي. أضف الشهر من "الأشهر المالية" أولاً.
                </div>
            @elseif (!$month->isActive())
                <div class="mb-4 p-4 bg-yellow-100 border border-yellow-400 text-yellow-800 rounded">
                    الشهر المالي {{ $month->label }} مغلق؛ لا يمكن إضافة أو تعديل الرواتب.
                </div>
            @endif

            {{-- أزرار الإجراءات --}}
            <div class="mb-6 flex flex-wrap gap-3 items-center">
                <x-financial-dashboard-button />

                @if ($month && $month->isActive())
                    @can('payroll-create')
                        <form method="POST" action="{{ route('payroll.add_all') }}"
                            onsubmit="return confirm('إضافة راتب الشهر لكل موظف عنده راتب سابق ولم يُحسب له هذا الشهر؟ المخصصات المحسوبة والاسمي تُعاد حسب وضع الموظف الحالي.');">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 transition">
                                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"></path>
                                </svg>
                                نسخ راتب الشهر السابق للجميع
                            </button>
                        </form>
                    @endcan
                @endif

                @can('payroll-show')
                    <a href="{{ route('payroll.export_csv') }}"
                        class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 transition">
                        <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        تصدير CSV للمصارف
                    </a>
                    <a href="{{ route('payroll.facility_sum') }}"
                        class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                        مجاميع الجهات
                    </a>
                @endcan

                @if ($month)
                    <span class="mr-auto text-sm text-gray-600">
                        محسوب: <span class="font-semibold text-blue-700">{{ number_format($stats['done']) }}</span>
                        من <span class="font-semibold">{{ number_format($stats['total']) }}</span>
                    </span>
                @endif
            </div>

            {{-- الفلاتر --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                        <div class="md:col-span-2">
                            <label for="search" class="block text-sm font-medium text-gray-700">بحث</label>
                            <input type="text" name="search" id="search" value="{{ request('search') }}"
                                placeholder="الاسم، الرقم الوظيفي، أو حامل البطاقة"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label for="facility_id" class="block text-sm font-medium text-gray-700">الجهة</label>
                            <select name="facility_id" id="facility_id"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="">الكل</option>
                                @foreach ($facilitys as $facility)
                                    <option value="{{ $facility->id }}" @selected(request('facility_id') == $facility->id)>{{ $facility->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700">حالة الراتب</label>
                            <select name="status" id="status"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="">الكل</option>
                                <option value="pending" @selected(request('status') === 'pending')>لم يُحسب</option>
                                <option value="done" @selected(request('status') === 'done')>محسوب</option>
                            </select>
                        </div>
                        <div class="flex items-end gap-2">
                            <select name="per_page" class="block border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                @foreach ([25, 50, 100] as $n)
                                    <option value="{{ $n }}" @selected((int) request('per_page', 25) === $n)>{{ $n }}</option>
                                @endforeach
                            </select>
                            <button type="submit"
                                class="w-full px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 flex items-center justify-center">
                                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                                بحث
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- الجدول --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if ($employees->count() > 0)
                        @php
                            $sortLink = function ($field, $label) use ($sort, $direction) {
                                $next = $sort === $field && $direction === 'asc' ? 'desc' : 'asc';
                                $arrow = $sort === $field ? ($direction === 'asc' ? ' ↑' : ' ↓') : '';
                                $url = request()->fullUrlWithQuery(['sort' => $field, 'direction' => $next, 'page' => null]);
                                return '<a href="' . e($url) . '" class="hover:text-gray-700">' . e($label) . $arrow . '</a>';
                            };
                        @endphp
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">{!! $sortLink('full_name', 'الموظف') !!}</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">{!! $sortLink('bank_account', 'حامل البطاقة') !!}</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">جهة الراتب</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الاسمي / الصافي</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">راتب الشهر</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المتغيرات منذ آخر راتب</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($employees as $employee)
                                        @php
                                            $last = $employee->get_last_payroll;
                                            $hasCurrent = $month && $last && (int) $last->financial_month_id === (int) $month->id;
                                            $open = $month && $month->isActive();
                                        @endphp
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="px-6 py-4 text-sm">
                                                <div class="font-medium text-gray-900">{{ $employee->full_name }}</div>
                                                <div class="text-gray-500">{{ $employee->job_number }}</div>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-700">{{ $employee->bank_account }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-700">{{ $employee->payroll_facility->name ?? '' }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                <div class="text-gray-900">{{ number_format((int) $employee->nominal_salary) }}</div>
                                                <div class="text-gray-500">{{ number_format((int) $employee->total_salary) }}</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                @if ($hasCurrent)
                                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">محسوب</span>
                                                @else
                                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">لم يُحسب</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 text-xs text-red-600">
                                                @foreach ($notes[$employee->id] ?? [] as $note)
                                                    <div>{{ $note }}</div>
                                                @endforeach
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex items-center gap-3">
                                                    @if ($hasCurrent)
                                                        @can('payroll-show')
                                                            <a href="{{ route('payroll.show', $last->url_address) }}" class="text-blue-600 hover:text-blue-900">عرض</a>
                                                        @endcan
                                                        @if ($open)
                                                            @can('payroll-update')
                                                                <a href="{{ route('payroll.edit', $last->url_address) }}" class="text-yellow-600 hover:text-yellow-900">تعديل</a>
                                                            @endcan
                                                        @endif
                                                    @elseif ($open)
                                                        @can('payroll-create')
                                                            <a href="{{ route('payroll.create', $employee->url_address) }}" class="text-green-600 hover:text-green-900">حساب</a>
                                                            @if ($last)
                                                                <form method="POST" action="{{ route('payroll.auto_fill', $last->url_address) }}" class="inline">
                                                                    @csrf
                                                                    <button type="submit" class="text-red-600 hover:text-red-900" title="نفس القيم اليدوية وكتب التنفيذ، والمحسوب حسب الوضع الحالي">
                                                                        من الشهر السابق
                                                                    </button>
                                                                </form>
                                                            @endif
                                                        @endcan
                                                    @endif
                                                    @can('employee-update')
                                                        <a href="{{ route('payroll.employee_edit', $employee->url_address) }}" class="text-gray-600 hover:text-gray-900">البيانات المالية</a>
                                                    @endcan
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4">
                            {{ $employees->links() }}
                        </div>
                    @else
                        <div class="text-center py-12 text-gray-500">لا يوجد موظفون مطابقون.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
