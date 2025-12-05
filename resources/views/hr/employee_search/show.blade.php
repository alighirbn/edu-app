<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $employee->full_name }}
            </h2>
            <div class="flex gap-2">
                <a href="{{ route('hr.employee-details.print', $employee->id) }}" target="_blank"
                    class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <svg class="w-5 h-5 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z">
                        </path>
                    </svg>
                    طباعة
                </a>
                <a href="{{ route('hr.employee-details.index') }}"
                    class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                    عودة للبحث
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- بانر علوي موحّد لملف الموظف --}}
            <div class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 rounded-lg shadow">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    {{-- معلومات سريعة --}}
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-1 flex items-center">
                            <svg class="w-6 h-6 ml-2 text-blue-600" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7"></path>
                            </svg>
                            بطاقة الموظف المختصرة
                        </h3>
                        <p class="text-sm text-gray-700">
                            درجة:
                            <span class="font-semibold text-green-700">
                                {{ $employee->get_job_grade?->job_grade ?? 'غير محدد' }}
                            </span>
                            – مرحلة:
                            <span class="font-semibold text-green-700">
                                {{ $employee->get_career_stage?->career_stage ?? 'غير محدد' }}
                            </span>
                        </p>
                        <p class="text-xs text-gray-600 mt-1">
                            الدائرة:
                            {{ $employee->get_facility?->facility_name ?? 'غير محدد' }}
                            – الرقم الوظيفي:
                            <span class="font-semibold">{{ $employee->job_number }}</span>
                        </p>
                    </div>

                    {{-- حالة الاستحقاق (علاوة + ترفيع) --}}
                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <div
                            class="px-3 py-2 rounded-lg bg-white/70 shadow-sm flex flex-col justify-between min-w-[150px]">
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-semibold text-gray-800 text-xs">العلاوة السنوية</span>
                                @if ($allowanceEligibility)
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-green-500 text-white">مستحق</span>
                                @else
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-400 text-white">غير
                                        مستحق</span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-700">
                                تاريخ الاستحقاق:
                                <span class="font-semibold">
                                    {{ $employee->next_allowance_date ? \Carbon\Carbon::parse($employee->next_allowance_date)->format('Y-m-d') : 'غير محدد' }}
                                </span>
                            </p>
                        </div>

                        <div
                            class="px-3 py-2 rounded-lg bg-white/70 shadow-sm flex flex-col justify-between min-w-[150px]">
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-semibold text-gray-800 text-xs">الترفيع</span>
                                @if ($promotionEligibility)
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-green-500 text-white">مستحق</span>
                                @else
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-400 text-white">غير
                                        مستحق</span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-700">
                                تاريخ الاستحقاق:
                                <span class="font-semibold">
                                    {{ $employee->next_promotion_date ? \Carbon\Carbon::parse($employee->next_promotion_date)->format('Y-m-d') : 'غير محدد' }}
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- معلومات أساسية -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ __('المعلومات الأساسية') }}</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <span class="text-gray-600 text-sm">الرقم الوظيفي:</span>
                            <p class="font-semibold">{{ $employee->job_number }}</p>
                        </div>
                        <div>
                            <span class="text-gray-600 text-sm">المسمى الوظيفي:</span>
                            <p class="font-semibold">{{ $employee->get_job_title?->job_title ?? 'غير محدد' }}</p>
                        </div>
                        <div>
                            <span class="text-gray-600 text-sm">الدائرة/المنشأة:</span>
                            <p class="font-semibold">{{ $employee->get_facility?->facility_name ?? 'غير محدد' }}</p>
                        </div>
                        <div>
                            <span class="text-gray-600 text-sm">الدرجة الحالية:</span>
                            <p class="font-semibold">{{ $employee->get_job_grade?->job_grade ?? 'غير محدد' }}</p>
                        </div>
                        <div>
                            <span class="text-gray-600 text-sm">المرحلة الحالية:</span>
                            <p class="font-semibold">{{ $employee->get_career_stage?->career_stage ?? 'غير محدد' }}</p>
                        </div>
                        <div>
                            <span class="text-gray-600 text-sm">الشهادة الأكاديمية:</span>
                            <p class="font-semibold">
                                {{ $employee->get_academic_achievement?->name ?? 'غير محدد' }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- حالة الاستحقاق -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- استحقاق العلاوة -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold">{{ __('استحقاق العلاوة') }}</h3>
                            @if ($allowanceEligibility)
                                <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">
                                    مستحق
                                </span>
                            @else
                                <span class="px-3 py-1 bg-gray-100 text-gray-800 rounded-full text-sm">
                                    غير مستحق
                                </span>
                            @endif
                        </div>

                        <div class="space-y-3">
                            <div>
                                <span class="text-gray-600 text-sm">تاريخ العلاوة القادمة:</span>
                                <p class="font-semibold">
                                    {{ $employee->next_allowance_date ? \Carbon\Carbon::parse($employee->next_allowance_date)->format('Y-m-d') : 'غير محدد' }}
                                </p>
                            </div>
                            <div>
                                <span class="text-gray-600 text-sm">الأشهر المتبقية:</span>
                                <p class="font-semibold">{{ $allowanceDetails['months_remaining'] ?? 0 }} شهر</p>
                            </div>
                            <div>
                                <span class="text-gray-600 text-sm">مصدر التاريخ:</span>
                                <p class="text-sm text-gray-700">{{ $allowanceDetails['start_date_source'] ?? '-' }}
                                </p>
                            </div>
                        </div>

                        @if ($allowanceEligibility)
                            <div class="mt-4 pt-4 border-t">
                                <a href="{{ route('hr.promotions.allowance.form', $employee->id) }}"
                                    class="block w-full text-center px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                                    تنفيذ العلاوة
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- استحقاق الترفيع -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold">{{ __('استحقاق الترفيع') }}</h3>
                            @if ($promotionEligibility)
                                <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">
                                    مستحق
                                </span>
                            @else
                                <span class="px-3 py-1 bg-gray-100 text-gray-800 rounded-full text-sm">
                                    غير مستحق
                                </span>
                            @endif
                        </div>

                        <div class="space-y-3">
                            <div>
                                <span class="text-gray-600 text-sm">تاريخ الترفيع القادم:</span>
                                <p class="font-semibold">
                                    {{ $employee->next_promotion_date ? \Carbon\Carbon::parse($employee->next_promotion_date)->format('Y-m-d') : 'غير محدد' }}
                                </p>
                            </div>
                            <div>
                                <span class="text-gray-600 text-sm">الأشهر المتبقية:</span>
                                <p class="font-semibold">{{ $promotionDetails['months_remaining'] ?? 0 }} شهر</p>
                            </div>
                            <div>
                                <span class="text-gray-600 text-sm">مصدر التاريخ:</span>
                                <p class="text-sm text-gray-700">
                                    {{ $promotionDetails['grade_start_date_source'] ?? '-' }}
                                </p>
                            </div>
                        </div>

                        @if ($promotionEligibility)
                            <div class="mt-4 pt-4 border-t">
                                <a href="{{ route('hr.promotions.promotion.form', $employee->id) }}"
                                    class="block w-full text-center px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                                    تنفيذ الترفيع
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- تفاصيل الحسابات -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- تفاصيل حساب العلاوة -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ __('تفاصيل حساب العلاوة') }}</h3>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600">المدة الأساسية:</span>
                                <span class="font-semibold">{{ $allowanceDetails['base_months'] ?? 0 }} شهر</span>
                            </div>
                            <div class="flex justify-between text-green-600">
                                <span>القدم (كتب الشكر):</span>
                                <span class="font-semibold">-{{ $allowanceDetails['advancement_months'] ?? 0 }}
                                    شهر</span>
                            </div>
                            <div class="flex justify-between text-red-600">
                                <span>التأخير (عقوبات):</span>
                                <span class="font-semibold">+{{ $allowanceDetails['delay_months'] ?? 0 }} شهر</span>
                            </div>
                            <div class="flex justify-between border-t pt-2 font-bold">
                                <span>الإجمالي:</span>
                                <span>{{ $allowanceDetails['total_required_months'] ?? 0 }} شهر</span>
                            </div>
                            <div class="mt-4 p-3 bg-blue-50 rounded text-xs">
                                <strong>المعادلة:</strong> {{ $allowanceDetails['calculation_formula'] ?? '-' }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- تفاصيل حساب الترفيع -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ __('تفاصيل حساب الترفيع') }}</h3>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600">المدة المطلوبة:</span>
                                <span class="font-semibold">{{ $promotionDetails['required_base_months'] ?? 0 }}
                                    شهر</span>
                            </div>
                            <div class="flex justify-between text-green-600">
                                <span>القدم (كتب الشكر):</span>
                                <span
                                    class="font-semibold">-{{ $promotionDetails['appreciation_credit_months'] ?? 0 }}
                                    شهر</span>
                            </div>
                            <div class="flex justify-between text-green-600">
                                <span>القدم الأكاديمي:</span>
                                <span class="font-semibold">-{{ $promotionDetails['academic_credit_months'] ?? 0 }}
                                    شهر</span>
                            </div>
                            <div class="flex justify-between text-green-600">
                                <span>الفترة المدورة:</span>
                                <span class="font-semibold">-{{ $promotionDetails['carried_service_months'] ?? 0 }}
                                    شهر</span>
                            </div>
                            <div class="flex justify-between text-red-600">
                                <span>التأخير (عقوبات):</span>
                                <span class="font-semibold">+{{ $promotionDetails['penalty_delay_months'] ?? 0 }}
                                    شهر</span>
                            </div>
                            <div class="flex justify-between border-t pt-2 font-bold">
                                <span>الإجمالي:</span>
                                <span>{{ $promotionDetails['total_required_months'] ?? 0 }} شهر</span>
                            </div>
                            <div class="mt-4 p-3 bg-green-50 rounded text-xs">
                                <strong>المعادلة:</strong> {{ $promotionDetails['calculation_formula'] ?? '-' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- إحصائيات كتب الشكر والعقوبات والإجازات -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- كتب الشكر -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ __('كتب الشكر') }}</h3>
                        <div class="grid grid-cols-3 gap-4 mb-4">
                            <div class="text-center p-3 bg-yellow-50 rounded">
                                <div class="text-2xl font-bold text-yellow-600">
                                    {{ $appreciationStats['total_count'] }}
                                </div>
                                <div class="text-xs text-gray-600">إجمالي الكتب</div>
                            </div>
                            <div class="text-center p-3 bg-blue-50 rounded">
                                <div class="text-2xl font-bold text-blue-600">{{ $appreciationStats['this_year'] }}
                                </div>
                                <div class="text-xs text-gray-600">هذا العام</div>
                            </div>
                            <div class="text-center p-3 bg-green-50 rounded">
                                <div class="text-2xl font-bold text-green-600">
                                    {{ $appreciationStats['total_months'] }}
                                </div>
                                <div class="text-xs text-gray-600">أشهر قدم</div>
                            </div>
                        </div>

                        @if (count($appreciationLetters) > 0)
                            <div class="mt-4">
                                <h4 class="font-semibold text-sm mb-2">آخر الكتب:</h4>
                                <div class="space-y-2 max-h-48 overflow-y-auto">
                                    @foreach (array_slice($appreciationLetters, 0, 5) as $letter)
                                        <div class="p-2 bg-gray-50 rounded text-sm">
                                            <div class="flex justify-between">
                                                <span class="font-semibold">{{ $letter['title'] }}</span>
                                                <span class="text-gray-600">{{ $letter['year'] }}</span>
                                            </div>
                                            <div class="text-xs text-gray-500">{{ $letter['letter_number'] }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- العقوبات -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ __('العقوبات') }}</h3>
                        <div class="grid grid-cols-3 gap-4 mb-4">
                            <div class="text-center p-3 bg-red-50 rounded">
                                <div class="text-2xl font-bold text-red-600">{{ $penaltyStats['total_penalties'] }}
                                </div>
                                <div class="text-xs text-gray-600">إجمالي العقوبات</div>
                            </div>
                            <div class="text-center p-3 bg-orange-50 rounded">
                                <div class="text-2xl font-bold text-orange-600">
                                    {{ $penaltyStats['active_penalties'] }}
                                </div>
                                <div class="text-xs text-gray-600">النافذة</div>
                            </div>
                            <div class="text-center p-3 bg-gray-50 rounded">
                                <div class="text-2xl font-bold text-gray-600">
                                    {{ $penaltyStats['total_delay_months'] }}
                                </div>
                                <div class="text-xs text-gray-600">أشهر تأخير</div>
                            </div>
                        </div>

                        @if ($penalties->count() > 0)
                            <div class="mt-4">
                                <h4 class="font-semibold text-sm mb-2">العقوبات النافذة:</h4>
                                <div class="space-y-2 max-h-48 overflow-y-auto">
                                    @foreach ($penalties->take(5) as $penalty)
                                        <div class="p-2 bg-red-50 rounded text-sm">
                                            <div class="flex justify-between">
                                                <span
                                                    class="font-semibold">{{ $penalty->penaltyType?->name ?? 'عقوبة' }}</span>
                                                <span
                                                    class="text-gray-600">{{ \Carbon\Carbon::parse($penalty->penalty_date)->format('Y-m-d') }}</span>
                                            </div>
                                            <div class="text-xs text-gray-600">
                                                تأخير: {{ $penalty->delay_months }} شهر
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- الإجازات -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg md:col-span-2">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ __('الإجازات') }}</h3>

                        <div class="grid grid-cols-3 gap-4 mb-4">
                            <div class="text-center p-3 bg-blue-50 rounded">
                                <div class="text-2xl font-bold text-blue-600">{{ $leaveStats['total_leaves'] }}</div>
                                <div class="text-xs text-gray-600">إجمالي الإجازات</div>
                            </div>
                            <div class="text-center p-3 bg-green-50 rounded">
                                <div class="text-2xl font-bold text-green-600">{{ $leaveStats['annual_leaves'] }}
                                </div>
                                <div class="text-xs text-gray-600">إجازات سنوية</div>
                            </div>
                            <div class="text-center p-3 bg-yellow-50 rounded">
                                <div class="text-2xl font-bold text-yellow-600">{{ $leaveStats['sick_leaves'] }}</div>
                                <div class="text-xs text-gray-600">إجازات مرضية</div>
                            </div>
                        </div>

                        @if ($leaves->count() > 0)
                            <div class="mt-4">
                                <h4 class="font-semibold text-sm mb-2">آخر الإجازات:</h4>
                                <div class="space-y-2 max-h-48 overflow-y-auto">
                                    @foreach ($leaves->take(5) as $leave)
                                        <div class="p-2 bg-gray-50 rounded text-sm">
                                            <div class="flex justify-between">
                                                <span
                                                    class="font-semibold">{{ $leave->leaveType?->name ?? 'إجازة' }}</span>
                                                <span class="text-gray-600">
                                                    {{ optional($leave->start_date)->format('Y-m-d') ?? '—' }}
                                                    -
                                                    {{ optional($leave->end_date)->format('Y-m-d') ?? '—' }}
                                                </span>
                                            </div>
                                            <div class="text-xs text-gray-600">
                                                المدة: {{ $leave->days }} يوم
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

            </div>

            <!-- آخر الحركات (Timeline) -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ __('آخر الحركات') }}</h3>

                    @if ($recentActivities->count() > 0)
                        <div class="space-y-4">
                            @foreach ($recentActivities as $activity)
                                <div class="flex items-start gap-4 p-3 rounded-lg hover:bg-gray-50">
                                    <!-- أيقونة -->
                                    <div
                                        class="flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center bg-{{ $activity['color'] }}-100 text-{{ $activity['color'] }}-600">
                                        @if ($activity['icon'] == 'arrow-up')
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M5 10l7-7m0 0l7 7m-7-7v18"></path>
                                            </svg>
                                        @elseif($activity['icon'] == 'trending-up')
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                            </svg>
                                        @elseif($activity['icon'] == 'star')
                                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z">
                                                </path>
                                            </svg>
                                        @else
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                        @endif
                                    </div>

                                    <!-- المحتوى -->
                                    <div class="flex-1">
                                        <div class="flex items-start justify-between">
                                            <div>
                                                <h4 class="font-semibold text-gray-900">{{ $activity['title'] }}</h4>
                                                <p class="text-sm text-gray-600">{{ $activity['description'] }}</p>
                                            </div>
                                            <span class="text-xs text-gray-500 whitespace-nowrap mr-2">
                                                {{ \Carbon\Carbon::parse($activity['date'])->format('Y-m-d') }}
                                            </span>
                                        </div>
                                        @if (!empty($activity['details']))
                                            <div class="mt-2 text-xs text-gray-500">
                                                @foreach ($activity['details'] as $key => $value)
                                                    <span class="inline-block ml-3">{{ $key }}:
                                                        {{ $value }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-center text-gray-500 py-8">لا توجد حركات مسجلة</p>
                    @endif
                </div>
            </div>

            <!-- إجراءات سريعة -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ __('إجراءات') }}</h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <a href="{{ route('hr.promotions.recalculate.form', $employee->id) }}"
                            class="block p-4 text-center border rounded-lg hover:bg-yellow-50 transition">
                            <svg class="w-8 h-8 mx-auto mb-2 text-yellow-600" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                                </path>
                            </svg>
                            <span class="text-sm font-semibold">إعادة الحساب</span>
                        </a>

                        <a href="{{ route('hr.appreciation-letters.employee', $employee->id) }}"
                            class="block p-4 text-center border rounded-lg hover:bg-yellow-50 transition">
                            <svg class="w-8 h-8 mx-auto mb-2 text-yellow-600" fill="currentColor"
                                viewBox="0 0 24 24">
                                <path
                                    d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z">
                                </path>
                            </svg>
                            <span class="text-sm font-semibold">كتب الشكر</span>
                        </a>

                        <a href="{{ route('hr.penalties.employee', $employee->id) }}"
                            class="block p-4 text-center border rounded-lg hover:bg-red-50 transition">
                            <svg class="w-8 h-8 mx-auto mb-2 text-red-600" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span class="text-sm font-semibold">العقوبات</span>
                        </a>

                        <a href="{{ route('hr.employee-details.print', $employee->id) }}" target="_blank"
                            class="block p-4 text-center border rounded-lg hover:bg-gray-50 transition">
                            <svg class="w-8 h-8 mx-auto mb-2 text-gray-600" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z">
                                </path>
                            </svg>
                            <span class="text-sm font-semibold">طباعة التقرير</span>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
