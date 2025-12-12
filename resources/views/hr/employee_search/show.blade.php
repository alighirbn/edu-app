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
                        @if(isset($allowanceDetails['has_missing_data']) && $allowanceDetails['has_missing_data'])
                            <span class="px-3 py-1 rounded text-sm bg-red-100 text-red-700">
                                بيانات ناقصة
                            </span>
                        @else
                            <span
                                class="px-3 py-1 rounded text-sm
                                {{ $allowanceEligibility ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                {{ $allowanceEligibility ? 'مستحق' : 'غير مستحق' }}
                            </span>
                        @endif
                    </div>

                    @if(isset($allowanceDetails['has_missing_data']) && $allowanceDetails['has_missing_data'])
                        {{-- عرض رسالة النقص في البيانات --}}
                        <div class="p-4 bg-red-50 border-r-4 border-red-400 rounded-lg">
                            <p class="text-red-800 font-medium mb-2">
                                ⚠️ لا يمكن حساب استحقاق العلاوة بسبب نقص في البيانات التالية:
                            </p>
                            <ul class="list-disc list-inside text-red-700 text-sm space-y-1">
                                @foreach($allowanceDetails['missing_data'] as $missing)
                                    <li>{{ $missing }}</li>
                                @endforeach
                            </ul>
                            <p class="mt-3 text-red-600 text-xs">
                                الرجاء إكمال البيانات الناقصة لإجراء الحساب بشكل دقيق وصحيح.
                            </p>
                        </div>
                    @else
                        {{-- عرض البيانات العادية --}}
                        <div class="text-sm space-y-2">
                            <p><span class="text-gray-600">تاريخ الاستحقاق:</span>
                                <span class="font-semibold">{{ $allowanceDetails['next_allowance_date'] ?? 'غير محدد' }}</span>
                            </p>

                            <p><span class="text-gray-600">الأشهر المتبقية:</span>
                                <span class="font-semibold">{{ $allowanceDetails['months_remaining'] ?? 'غير محدد' }}</span>
                            </p>

                            {{-- تفاصيل الحساب --}}
                            <details class="mt-3">
                                <summary class="cursor-pointer text-blue-600 hover:text-blue-800 font-medium">
                                    📊 تفاصيل الحساب
                                </summary>
                                <div class="mt-3 p-3 bg-gray-50 rounded text-xs space-y-1">
                                    <p><strong>تاريخ البداية:</strong> {{ $allowanceDetails['start_date'] }}
                                        <span class="text-gray-500">({{ $allowanceDetails['start_date_source'] }})</span>
                                    </p>
                                    <p><strong>الأشهر الأساسية:</strong> {{ $allowanceDetails['base_months'] }} شهر</p>
                                    <p><strong>القدم (كتب الشكر):</strong>
                                        <span class="text-green-600 font-bold">-{{ $allowanceDetails['advancement_months'] }}</span> شهر
                                    </p>
                                    <p><strong>التأخير (عقوبات):</strong>
                                        <span class="text-red-600 font-bold">+{{ $allowanceDetails['delay_months'] }}</span> شهر
                                    </p>
                                    <hr class="my-2">
                                    <p class="font-bold">المعادلة: {{ $allowanceDetails['calculation_formula'] }}</p>
                                    @if($allowanceDetails['leave_excluded_months'] > 0)
                                        <p class="text-orange-600">
                                            <strong>⚠️ إجازات مؤثرة:</strong> +{{ $allowanceDetails['leave_excluded_months'] }} شهر
                                        </p>
                                    @endif
                                </div>
                            </details>
                        </div>
                    @endif
                </div>

                {{-- الترفيع --}}
                <div class="bg-white shadow rounded-lg p-6">
                    <div class="flex justify-between mb-4">
                        <h3 class="font-semibold">استحقاق الترفيع</h3>
                        @if($employee->job_grade_id <= 1)
                            <span class="px-3 py-1 rounded text-sm bg-blue-100 text-blue-700">
                                في أعلى درجة
                            </span>
                        @elseif(isset($promotionDetails['has_missing_data']) && $promotionDetails['has_missing_data'])
                            <span class="px-3 py-1 rounded text-sm bg-red-100 text-red-700">
                                بيانات ناقصة
                            </span>
                        @else
                            <span
                                class="px-3 py-1 rounded text-sm
                                {{ $promotionEligibility ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                {{ $promotionEligibility ? 'مستحق' : 'غير مستحق' }}
                            </span>
                        @endif
                    </div>

                    @if($employee->job_grade_id <= 1)
                        {{-- الموظف في الدرجة الأولى - لا يمكن الترفيع --}}
                        <div class="text-sm p-4 bg-blue-50 rounded-lg border border-blue-200">
                            <p class="text-blue-800 font-medium mb-2">
                                🏆 الموظف في الدرجة الأولى (أعلى درجة وظيفية)
                            </p>
                            <p class="text-blue-700 text-xs">
                                لا يمكن الترفيع إلى درجة أعلى. يمكن الحصول على علاوات سنوية فقط.
                            </p>
                        </div>
                    @elseif(isset($promotionDetails['has_missing_data']) && $promotionDetails['has_missing_data'])
                        {{-- عرض رسالة النقص في البيانات --}}
                        <div class="p-4 bg-red-50 border-r-4 border-red-400 rounded-lg">
                            <p class="text-red-800 font-medium mb-2">
                                ⚠️ لا يمكن حساب استحقاق الترفيع بسبب نقص في البيانات التالية:
                            </p>
                            <ul class="list-disc list-inside text-red-700 text-sm space-y-1">
                                @foreach($promotionDetails['missing_data'] as $missing)
                                    <li>{{ $missing }}</li>
                                @endforeach
                            </ul>
                            <p class="mt-3 text-red-600 text-xs">
                                الرجاء إكمال البيانات الناقصة لإجراء الحساب بشكل دقيق وصحيح.
                            </p>
                        </div>
                    @else
                        {{-- الموظف يمكن ترفيعه --}}
                        <div class="text-sm space-y-2">
                            <p><span class="text-gray-600">تاريخ الاستحقاق:</span>
                                <span class="font-semibold">{{ $promotionDetails['next_promotion_date'] ?? 'غير محدد' }}</span>
                            </p>

                            <p><span class="text-gray-600">الأشهر المتبقية:</span>
                                <span class="font-semibold">{{ $promotionDetails['months_remaining'] ?? 'غير محدد' }}</span>
                            </p>

                            {{-- تفاصيل الحساب --}}
                            @if(isset($promotionDetails['grade_start_date']))
                                <details class="mt-3">
                                    <summary class="cursor-pointer text-blue-600 hover:text-blue-800 font-medium">
                                        📊 تفاصيل الحساب
                                    </summary>
                                    <div class="mt-3 p-3 bg-gray-50 rounded text-xs space-y-1">
                                        <p><strong>تاريخ بداية الدرجة:</strong> {{ $promotionDetails['grade_start_date'] }}
                                            <span class="text-gray-500">({{ $promotionDetails['grade_start_date_source'] }})</span>
                                        </p>
                                        <p><strong>الأشهر المطلوبة:</strong> {{ $promotionDetails['required_base_months'] }} شهر</p>
                                        <p><strong>القدم (كتب شكر):</strong>
                                            <span class="text-green-600 font-bold">-{{ $promotionDetails['appreciation_credit_months'] }}</span> شهر
                                        </p>
                                        <p><strong>القدم (أكاديمي):</strong>
                                            <span class="text-green-600 font-bold">-{{ $promotionDetails['academic_credit_months'] }}</span> شهر
                                        </p>
                                        <p><strong>القدم (محمول):</strong>
                                            <span class="text-green-600 font-bold">-{{ $promotionDetails['carried_service_months'] }}</span> شهر
                                        </p>
                                        <p><strong>التأخير (عقوبات):</strong>
                                            <span class="text-red-600 font-bold">+{{ $promotionDetails['penalty_delay_months'] }}</span> شهر
                                        </p>
                                        <hr class="my-2">
                                        <p class="font-bold">المعادلة: {{ $promotionDetails['calculation_formula'] }}</p>
                                        @if($promotionDetails['leave_excluded_months'] > 0)
                                            <p class="text-orange-600">
                                                <strong>⚠️ إجازات مؤثرة:</strong> +{{ $promotionDetails['leave_excluded_months'] }} شهر
                                            </p>
                                        @endif
                                    </div>
                                </details>
                            @endif
                        </div>
                    @endif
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
                            <div class="text-xl font-bold
                                {{ $appreciationStats['total_months'] > 0 ? 'text-green-600' : 'text-gray-400' }}">
                                {{ $appreciationStats['total_months'] }}
                            </div>
                            <div class="text-xs text-gray-600">أشهر قدم متاحة</div>
                        </div>
                    </div>

                    {{-- توضيح القدم = 0 --}}
                    @if($appreciationStats['total_count'] > 0 && $appreciationStats['total_months'] == 0)
                        <div class="mt-3 p-3 bg-orange-50 border-r-4 border-orange-400 rounded">
                            <p class="text-sm text-orange-800">
                                <strong>⚠️ ملاحظة:</strong> لديك {{ $appreciationStats['total_count'] }} كتب شكر
                                ولكن القدم المتاح = 0. هذا يعني أن كتب الشكر تم استخدامها في علاوات/ترفيعات سابقة.
                            </p>
                            <details class="mt-2">
                                <summary class="cursor-pointer text-orange-700 hover:text-orange-900 text-xs font-medium">
                                    عرض تفاصيل الاستخدام
                                </summary>
                                <div class="mt-2 text-xs text-gray-700 space-y-1">
                                    @foreach($appreciationLetters as $letter)
                                        <div class="p-2 bg-white rounded border">
                                            <strong>{{ $letter['title'] }}</strong> ({{ $letter['year'] }})
                                            @if($letter['usage']['is_used'])
                                                <span class="text-red-600 block text-xs">
                                                    ✓ مستخدم في: {{ $letter['usage']['used_for_allowance'] ? 'علاوة' : '' }}
                                                    {{ $letter['usage']['used_for_promotion'] ? 'ترفيع' : '' }}
                                                </span>
                                            @else
                                                <span class="text-green-600 block text-xs">✓ متاح للاستخدام</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        </div>
                    @endif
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
