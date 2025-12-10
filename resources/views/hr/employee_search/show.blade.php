<x-app-layout>

    {{-- العنوان + أزرار --}}
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800">{{ $employee->full_name }}</h2>

            <div class="flex gap-2">
                <a href="{{ route('hr.employee-details.print', $employee->id) }}"
                    class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">طباعة</a>

                <a href="{{ route('hr.employee-details.index') }}"
                    class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">عودة للبحث</a>
            </div>
        </div>
    </x-slot>

    <div class="py-10" dir="rtl">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Banner --}}
            <div class="bg-gradient-to-r from-blue-50 to-green-50 border-r-4 border-blue-500 p-6 rounded-lg shadow">
                <h3 class="text-lg font-bold text-gray-800 mb-1">ملخص الموظف</h3>
                <p class="text-sm text-gray-600">
                    رقم وظيفي: <span class="font-semibold">{{ $employee->job_number }}</span> •
                    المسمى الوظيفي: <span class="font-semibold">{{ $employee->get_job_title?->job_title }}</span> •
                    الدائرة: <span class="font-semibold">{{ $employee->get_facility?->facility_name }}</span>
                </p>
            </div>

            {{-- معلومات أساسية --}}
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-semibold mb-4 border-b pb-2">المعلومات الأساسية</h3>

                <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                    <div>
                        <span class="text-gray-600">الرقم الوظيفي:</span>
                        <p class="font-semibold">{{ $employee->job_number }}</p>
                    </div>

                    <div>
                        <span class="text-gray-600">الدائرة:</span>
                        <p class="font-semibold">{{ $employee->get_facility?->facility_name }}</p>
                    </div>

                    <div>
                        <span class="text-gray-600">الدرجة الحالية:</span>
                        <p class="font-semibold">{{ $employee->get_job_grade?->job_grade }}</p>
                    </div>

                    <div>
                        <span class="text-gray-600">المرحلة الحالية:</span>
                        <p class="font-semibold">{{ $employee->get_career_stage?->career_stage }}</p>
                    </div>

                    <div>
                        <span class="text-gray-600">الشهادة الأكاديمية:</span>
                        <p class="font-semibold">{{ $employee->get_academic_achievement?->name }}</p>
                    </div>
                </div>
            </div>

            {{-- الاستحقاق --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- العلاوة --}}
                <div class="bg-white shadow rounded-lg p-6">
                    <div class="flex justify-between mb-4">
                        <h3 class="font-semibold">استحقاق العلاوة</h3>
                        <span
                            class="px-3 py-1 rounded text-sm 
                            {{ $allowanceEligibility ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                            {{ $allowanceEligibility ? 'مستحق' : 'غير مستحق' }}
                        </span>
                    </div>

                    <div class="text-sm space-y-2">
                        <p><span class="text-gray-600">تاريخ الاستحقاق:</span>
                            <span class="font-semibold">{{ $employee->next_allowance_date }}</span>
                        </p>

                        <p><span class="text-gray-600">الأشهر المتبقية:</span>
                            <span class="font-semibold">{{ $allowanceDetails['months_remaining'] }}</span>
                        </p>
                    </div>
                </div>

                {{-- الترفيع --}}
                <div class="bg-white shadow rounded-lg p-6">
                    <div class="flex justify-between mb-4">
                        <h3 class="font-semibold">استحقاق الترفيع</h3>
                        <span
                            class="px-3 py-1 rounded text-sm 
                            {{ $promotionEligibility ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                            {{ $promotionEligibility ? 'مستحق' : 'غير مستحق' }}
                        </span>
                    </div>

                    <div class="text-sm space-y-2">
                        <p><span class="text-gray-600">تاريخ الاستحقاق:</span>
                            <span class="font-semibold">{{ $employee->next_promotion_date }}</span>
                        </p>

                        <p><span class="text-gray-600">الأشهر المتبقية:</span>
                            <span class="font-semibold">{{ $promotionDetails['months_remaining'] }}</span>
                        </p>
                    </div>
                </div>

            </div>

            {{-- كتب الشكر + العقوبات --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- كتب الشكر --}}
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4">كتب الشكر</h3>

                    <div class="grid grid-cols-3 gap-4 mb-4 text-center">
                        <div class="p-3 bg-yellow-50 rounded">
                            <div class="text-xl font-bold">{{ $appreciationStats['total_count'] }}</div>
                            <div class="text-xs text-gray-600">إجمالي الكتب</div>
                        </div>

                        <div class="p-3 bg-blue-50 rounded">
                            <div class="text-xl font-bold">{{ $appreciationStats['this_year'] }}</div>
                            <div class="text-xs text-gray-600">هذا العام</div>
                        </div>

                        <div class="p-3 bg-green-50 rounded">
                            <div class="text-xl font-bold">{{ $appreciationStats['total_months'] }}</div>
                            <div class="text-xs text-gray-600">أشهر قدم</div>
                        </div>
                    </div>
                </div>

                {{-- العقوبات --}}
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4">العقوبات</h3>

                    <div class="grid grid-cols-3 gap-4 text-center">
                        <div class="p-3 bg-red-50 rounded">
                            <div class="text-xl font-bold">{{ $penaltyStats['total_penalties'] }}</div>
                            <div class="text-xs text-gray-600">إجمالي العقوبات</div>
                        </div>

                        <div class="p-3 bg-orange-50 rounded">
                            <div class="text-xl font-bold">{{ $penaltyStats['active_penalties'] }}</div>
                            <div class="text-xs text-gray-600">النافذة</div>
                        </div>

                        <div class="p-3 bg-gray-50 rounded">
                            <div class="text-xl font-bold">{{ $penaltyStats['total_delay_months'] }}</div>
                            <div class="text-xs text-gray-600">أشهر تأخير</div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- الإجازات --}}
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-semibold mb-4">الإجازات</h3>

                <div class="grid grid-cols-3 gap-4 text-center">
                    <div class="p-3 bg-blue-50 rounded">
                        <div class="text-xl font-bold">{{ $leaveStats['total_leaves'] }}</div>
                        <div class="text-xs text-gray-600">إجمالي</div>
                    </div>

                    <div class="p-3 bg-green-50 rounded">
                        <div class="text-xl font-bold">{{ $leaveStats['annual_leaves'] }}</div>
                        <div class="text-xs text-gray-600">سنوية</div>
                    </div>

                    <div class="p-3 bg-yellow-50 rounded">
                        <div class="text-xl font-bold">{{ $leaveStats['sick_leaves'] }}</div>
                        <div class="text-xs text-gray-600">مرضية</div>
                    </div>
                </div>

                {{-- آخر 5 إجازات --}}
                @if ($leaves->count() > 0)
                    <div class="mt-4 space-y-2 max-h-48 overflow-y-auto">
                        @foreach ($leaves->take(5) as $leave)
                            <div class="p-2 bg-gray-50 rounded text-sm">
                                <div class="flex justify-between">
                                    <span class="font-semibold">{{ $leave->leaveType?->name }}</span>
                                    <span class="text-gray-500">{{ $leave->start_date }} -
                                        {{ $leave->end_date }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- السجل التاريخي للعلاوات والترفيعات --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- سجل العلاوات --}}
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">سجل العلاوات</h3>

                    @if ($allowanceHistory->count() > 0)
                        <div class="space-y-2 max-h-96 overflow-y-auto">
                            @foreach ($allowanceHistory as $history)
                                <div class="p-3 bg-blue-50 rounded text-sm">
                                    <div class="flex justify-between items-start mb-1">
                                        <span class="font-semibold text-blue-700">
                                            من المرحلة {{ $history->from_career_stage }} → {{ $history->to_career_stage }}
                                        </span>
                                        <span class="text-gray-500 text-xs">
                                            {{ \Carbon\Carbon::parse($history->allowance_date)->format('Y-m-d') }}
                                        </span>
                                    </div>
                                    <div class="text-gray-600 text-xs">
                                        الراتب: {{ number_format($history->old_salary) }} ← {{ number_format($history->new_salary) }} دينار
                                        @if ($history->to_career_stage > 11)
                                            <span class="text-green-600 font-semibold">(مرحلة إضافية)</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-gray-500 text-center py-8">لا يوجد سجل علاوات</p>
                    @endif
                </div>

                {{-- سجل الترفيعات --}}
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">سجل الترفيعات</h3>

                    @if ($promotionHistory->count() > 0)
                        <div class="space-y-2 max-h-96 overflow-y-auto">
                            @foreach ($promotionHistory as $history)
                                <div class="p-3 bg-green-50 rounded text-sm">
                                    <div class="flex justify-between items-start mb-1">
                                        <span class="font-semibold text-green-700">
                                            من الدرجة {{ $history->from_job_grade }} → {{ $history->to_job_grade }}
                                        </span>
                                        <span class="text-gray-500 text-xs">
                                            {{ \Carbon\Carbon::parse($history->promotion_date)->format('Y-m-d') }}
                                        </span>
                                    </div>
                                    <div class="text-gray-600 text-xs">
                                        الراتب: {{ number_format($history->old_salary) }} ← {{ number_format($history->new_salary) }} دينار
                                    </div>
                                    <div class="text-gray-500 text-xs">
                                        المرحلة: {{ $history->from_career_stage }} → {{ $history->to_career_stage }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-gray-500 text-center py-8">لا يوجد سجل ترفيعات</p>
                    @endif
                </div>

            </div>

            {{-- آخر الحركات --}}
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-semibold mb-4">آخر الحركات</h3>

                @if ($recentActivities->count())
                    <div class="space-y-3">
                        @foreach ($recentActivities as $act)
                            <div class="flex justify-between border-b pb-2">
                                <div>
                                    <div class="font-semibold">{{ $act['title'] }}</div>
                                    <div class="text-gray-600 text-sm">{{ $act['description'] }}</div>
                                </div>
                                <span
                                    class="text-gray-500 text-xs">{{ \Carbon\Carbon::parse($act['date'])->format('Y-m-d') }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-gray-500 text-center py-4">لا توجد بيانات</p>
                @endif
            </div>

        </div>
    </div>

</x-app-layout>
