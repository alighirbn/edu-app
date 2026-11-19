<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('كتب شكر الموظف') }} - {{ $employee->full_name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            <!-- معلومات الموظف -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <h3 class="text-sm font-medium text-gray-500">{{ __('رقم الوظيفة') }}</h3>
                            <p class="mt-1 text-lg text-gray-900">{{ $employee->job_number }}</p>
                        </div>
                        <div>
                            <h3 class="text-sm font-medium text-gray-500">{{ __('المسمى الوظيفي') }}</h3>
                            <p class="mt-1 text-lg text-gray-900">{{ $employee->get_job_title?->job_title }}</p>
                        </div>
                        <div>
                            <h3 class="text-sm font-medium text-gray-500">{{ __('الدرجة') }}</h3>
                            <p class="mt-1 text-lg text-gray-900">{{ $employee->get_job_grade?->job_grade }}</p>
                        </div>
                        <div>
                            <h3 class="text-sm font-medium text-gray-500">{{ __('المرحلة') }}</h3>
                            <p class="mt-1 text-lg text-gray-900">{{ $employee->get_career_stage?->career_stage }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- فلتر السنة -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <form method="GET" class="flex gap-4 items-end">
                        <div class="flex-1">
                            <x-input-label for="year" :value="__('السنة')" />
                            <x-text-input id="year" name="year" type="number" class="block mt-1 w-full" 
                                          :value="$year" min="2020" :max="now()->year" />
                        </div>
                        <div>
                            <x-primary-button>{{ __('بحث') }}</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- إحصائية سريعة -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="text-gray-500 text-sm mb-2">{{ __('عدد كتب الشكر في ' . $year) }}</div>
                        <div class="text-3xl font-bold text-blue-600">{{ count($letters) }}</div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="text-gray-500 text-sm mb-2">{{ __('أشهر القدم الفعالة') }}</div>
                        <div class="text-3xl font-bold text-green-600">{{ $effectiveMonths }}</div>
                        <div class="text-xs text-gray-500 mt-1">{{ __('(الحد الأقصى 3 أشهر/سنة)') }}</div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="text-gray-500 text-sm mb-2">{{ __('إجمالي القدم') }}</div>
                        <div class="text-3xl font-bold text-purple-600">{{ $employee->total_appreciation_months ?? 0 }}</div>
                        <div class="text-xs text-gray-500 mt-1">{{ __('شهر') }}</div>
                    </div>
                </div>
            </div>

            <!-- قائمة كتب الشكر -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4">{{ __('كتب الشكر لسنة') }} {{ $year }}</h3>
                    
                    @if(count($letters) > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">#</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">عنوان الكتاب</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">رقم الكتاب</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">التاريخ</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">النوع</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الحالة</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    {{-- getEmployeeAppreciationLetters يرجع مصفوفات (مو موديلات) --}}
                                    @foreach($letters as $letter)
                                        @php($lateStatus = $lateStatuses[$letter['id']] ?? null)
                                        <tr class="hover:bg-gray-50 {{ $lateStatus && $lateStatus['status'] === 'applicable' ? 'bg-amber-50' : '' }}">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $letter['id'] }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-900">{{ $letter['title'] }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $letter['letter_number'] }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ optional($letter['letter_date'])->format('Y-m-d') ?? $letter['letter_date'] }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $letter['type'] === 'فردي' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800' }}">
                                                    {{ $letter['type'] }}
                                                </span>
                                                <span class="text-xs text-gray-500">{{ $letter['category'] }}</span>
                                                @if(!empty($letter['pm_over_limit']))
                                                    <span class="block text-xs text-amber-700" title="كتب رئيس الوزراء المؤثرة كتابين فقط طيلة الخدمة">زايد عن الحد - يُحسب شهر</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 text-sm">
                                                @if(($letter['status'] ?? null) !== 'issued')
                                                    <span class="text-gray-500">مسودة</span>
                                                @elseif(!empty($letter['usage']['is_used']))
                                                    <span class="text-gray-500">مستعمل</span>
                                                @elseif(!empty($letter['no_credit_leave']))
                                                    <span class="text-amber-700">صادر خلال إجازة لا تمنح قدم (يلغي العقوبات فقط)</span>
                                                @elseif($lateStatus && $lateStatus['status'] === 'applicable')
                                                    <span class="text-amber-800">يعود لحدث منفّذ</span>
                                                @elseif($lateStatus && $lateStatus['status'] === 'over_cap')
                                                    <span class="text-gray-500" title="{{ $lateStatus['message'] }}">متأخر - الحدث واصل السقف</span>
                                                @else
                                                    <span class="text-green-700">ينحسب للاستحقاق القادم</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2 space-x-reverse">
                                                <a href="{{ route('hr.appreciation-letters.show', $letter['id']) }}"
                                                   class="text-blue-600 hover:text-blue-900">عرض</a>
                                                @if($lateStatus && $lateStatus['status'] === 'applicable')
                                                    @can('hr-appreciation-apply-late')
                                                        <a href="{{ route('hr.appreciation-letters.late.form', [$letter['id'], $employee->id]) }}"
                                                           class="text-amber-700 hover:text-amber-900 font-semibold">تطبيق على حدث سابق</a>
                                                    @endcan
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-8">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            <p class="mt-2 text-sm text-gray-500">لا توجد كتب شكر لهذا الموظف في هذه السنة</p>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
