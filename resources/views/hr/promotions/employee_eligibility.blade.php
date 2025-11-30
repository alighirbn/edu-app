<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            تفاصيل استحقاق - {{ $employee->full_name }}
        </h2>
    </x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
                    {{ session('error') }}
                </div>
            @endif

            <!-- آخر العمليات المنفذة -->
            @if ($allowanceHistory->count() > 0 || $promotionHistory->count() > 0)
                <div
                    class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                    <h3 class="text-lg font-semibold mb-4 flex items-center">
                        <svg class="w-6 h-6 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        آخر العمليات المنفذة
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- آخر علاوة -->
                        @if ($allowanceHistory->count() > 0)
                            <div class="bg-white p-4 rounded-lg shadow-sm">
                                <div class="flex items-center justify-between mb-2">
                                    <h4 class="font-semibold text-blue-700">📈 آخر علاوة</h4>
                                    <span
                                        class="text-xs text-gray-500">{{ $allowanceHistory->first()->allowance_date }}</span>
                                </div>
                                <div class="space-y-1 text-sm">
                                    <p><span class="text-gray-600">من المرحلة:</span> <span
                                            class="font-bold">{{ $allowanceHistory->first()->from_career_stage }}</span>
                                    </p>
                                    <p><span class="text-gray-600">إلى المرحلة:</span> <span
                                            class="font-bold text-green-600">{{ $allowanceHistory->first()->to_career_stage }}</span>
                                    </p>
                                    <p><span class="text-gray-600">الراتب السابق:</span> <span
                                            class="font-medium">{{ number_format($allowanceHistory->first()->old_salary) }}</span>
                                    </p>
                                    <p><span class="text-gray-600">الراتب الجديد:</span> <span
                                            class="font-bold text-green-600">{{ number_format($allowanceHistory->first()->new_salary) }}</span>
                                    </p>
                                </div>
                            </div>
                        @endif

                        <!-- آخر ترفيع -->
                        @if ($promotionHistory->count() > 0)
                            <div class="bg-white p-4 rounded-lg shadow-sm">
                                <div class="flex items-center justify-between mb-2">
                                    <h4 class="font-semibold text-green-700">⬆️ آخر ترفيع</h4>
                                    <span
                                        class="text-xs text-gray-500">{{ $promotionHistory->first()->promotion_date }}</span>
                                </div>
                                <div class="space-y-1 text-sm">
                                    <p><span class="text-gray-600">من الدرجة:</span> <span
                                            class="font-bold">{{ $promotionHistory->first()->from_job_grade }}</span>
                                    </p>
                                    <p><span class="text-gray-600">إلى الدرجة:</span> <span
                                            class="font-bold text-green-600">{{ $promotionHistory->first()->to_job_grade }}</span>
                                    </p>
                                    <p><span class="text-gray-600">الراتب السابق:</span> <span
                                            class="font-medium">{{ number_format($promotionHistory->first()->old_salary) }}</span>
                                    </p>
                                    <p><span class="text-gray-600">الراتب الجديد:</span> <span
                                            class="font-bold text-green-600">{{ number_format($promotionHistory->first()->new_salary) }}</span>
                                    </p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <!-- معلومات الموظف -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">📋 معلومات الموظف الأساسية</h3>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">رقم الوظيفة:</span>
                                <span class="font-bold text-blue-600">{{ $employee->job_number }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">المسمى الوظيفي:</span>
                                <span class="font-medium">{{ $employee->get_job_title?->job_title }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">الدرجة الحالية:</span>
                                <span
                                    class="font-bold text-lg text-green-600">{{ $employee->get_job_grade?->job_grade }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">المرحلة الحالية:</span>
                                <span
                                    class="font-bold text-lg text-green-600">{{ $employee->get_career_stage?->career_stage }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">الشهادة:</span>
                                <span
                                    class="font-medium">{{ $employee->get_academic_achievement?->name ?? 'غير محدد' }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">تاريخ التعيين:</span>
                                <span class="font-medium">{{ $employee->hiring_date ?? 'غير محدد' }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">تاريخ بداية الدرجة:</span>
                                <span
                                    class="font-medium">{{ $employee->job_grade_date ?? ($employee->hiring_date ?? 'غير محدد') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- حالة الاستحقاق -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">🎯 حالة الاستحقاق</h3>
                        <div class="space-y-4">
                            <!-- العلاوة -->
                            <div
                                class="p-4 {{ $eligibility['eligible_for_allowance'] ? 'bg-green-50 border-l-4 border-green-500' : 'bg-gray-50 border-l-4 border-gray-300' }} rounded">
                                <div class="flex items-center justify-between mb-2">
                                    <p class="text-sm font-semibold text-gray-700">📈 العلاوة السنوية</p>
                                    @if ($eligibility['eligible_for_allowance'])
                                        <span
                                            class="px-3 py-1 bg-green-500 text-white text-xs font-bold rounded-full">مستحق
                                            الآن</span>
                                    @else
                                        <span
                                            class="px-3 py-1 bg-gray-400 text-white text-xs font-bold rounded-full">غير
                                            مستحق</span>
                                    @endif
                                </div>
                                @if ($eligibility['eligible_for_allowance'])
                                    <p class="text-green-700 font-bold text-lg mb-1">✓ يمكن منح العلاوة الآن</p>
                                    <p class="text-xs text-gray-600">تاريخ الاستحقاق:
                                        {{ $employee->next_allowance_date }}</p>
                                    <p class="text-xs text-gray-600 mt-1">سينتقل من المرحلة
                                        {{ $employee->career_stage_id }} إلى المرحلة
                                        {{ $employee->career_stage_id + 1 }}</p>
                                @else
                                    <p class="text-gray-600 font-medium">غير مستحق حالياً</p>
                                    @if (isset($eligibility['allowance_details']['next_allowance_date']))
                                        <p class="text-xs text-gray-500 mt-1">تاريخ الاستحقاق القادم:
                                            {{ $eligibility['allowance_details']['next_allowance_date'] }}</p>
                                    @endif
                                    @if (isset($eligibility['allowance_details']['months_remaining']))
                                        <p class="text-xs text-gray-500">المتبقي:
                                            {{ $eligibility['allowance_details']['months_remaining'] }} شهر</p>
                                    @endif
                                @endif
                            </div>

                            <!-- الترفيع -->
                            <div
                                class="p-4 {{ $eligibility['eligible_for_promotion'] ? 'bg-green-50 border-l-4 border-green-500' : 'bg-gray-50 border-l-4 border-gray-300' }} rounded">
                                <div class="flex items-center justify-between mb-2">
                                    <p class="text-sm font-semibold text-gray-700">⬆️ الترفيع</p>
                                    @if ($eligibility['eligible_for_promotion'])
                                        <span
                                            class="px-3 py-1 bg-green-500 text-white text-xs font-bold rounded-full">مستحق
                                            الآن</span>
                                    @else
                                        <span
                                            class="px-3 py-1 bg-gray-400 text-white text-xs font-bold rounded-full">غير
                                            مستحق</span>
                                    @endif
                                </div>
                                @if ($eligibility['eligible_for_promotion'])
                                    <p class="text-green-700 font-bold text-lg mb-1">✓ يمكن الترفيع الآن</p>
                                    <p class="text-xs text-gray-600">تاريخ الاستحقاق:
                                        {{ $employee->next_promotion_date }}</p>
                                    <p class="text-xs text-gray-600 mt-1">سينتقل من الدرجة
                                        {{ $employee->job_grade_id }} إلى الدرجة {{ $employee->job_grade_id - 1 }}</p>
                                @else
                                    <p class="text-gray-600 font-medium">غير مستحق حالياً</p>
                                    @if (isset($eligibility['promotion_details']['next_promotion_date']))
                                        <p class="text-xs text-gray-500 mt-1">تاريخ الاستحقاق القادم:
                                            {{ $eligibility['promotion_details']['next_promotion_date'] }}</p>
                                    @endif
                                    @if (isset($eligibility['promotion_details']['months_remaining']))
                                        <p class="text-xs text-gray-500">المتبقي:
                                            {{ $eligibility['promotion_details']['months_remaining'] }} شهر</p>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- تفاصيل حساب العلاوة -->
            @if (isset($eligibility['allowance_details']))
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">تفاصيل حساب العلاوة</h3>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">المدة الأساسية</p>
                                <p class="text-xl font-bold">{{ $eligibility['allowance_details']['base_months'] }} شهر
                                </p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">القدم (كتب شكر)</p>
                                <p class="text-xl font-bold text-green-600">
                                    -{{ $eligibility['allowance_details']['advancement_months'] }} شهر</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">التأخير (عقوبات)</p>
                                <p class="text-xl font-bold text-red-600">
                                    +{{ $eligibility['allowance_details']['delay_months'] }} شهر</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">المجموع المطلوب</p>
                                <p class="text-xl font-bold">
                                    {{ $eligibility['allowance_details']['total_required_months'] }} شهر</p>
                            </div>
                        </div>
                        <div class="mt-4 pt-4 border-t border-gray-200">
                            <p class="text-sm text-gray-600">
                                الصيغة: {{ $eligibility['allowance_details']['calculation_formula'] }}
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            <!-- تفاصيل حساب الترفيع -->
            @if (isset($eligibility['promotion_details']) && !isset($eligibility['promotion_details']['error']))
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">تفاصيل حساب الترفيع</h3>
                        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">المدة المطلوبة</p>
                                <p class="text-xl font-bold">
                                    {{ $eligibility['promotion_details']['required_base_months'] }} شهر</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">القدم (كتب شكر)</p>
                                <p class="text-xl font-bold text-green-600">
                                    -{{ $eligibility['promotion_details']['appreciation_credit_months'] }} شهر</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">القدم الأكاديمي</p>
                                <p class="text-xl font-bold text-green-600">
                                    -{{ $eligibility['promotion_details']['academic_credit_months'] }} شهر</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">التأخير (عقوبات)</p>
                                <p class="text-xl font-bold text-red-600">
                                    +{{ $eligibility['promotion_details']['penalty_delay_months'] }} شهر</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">الإجمالي</p>
                                <p class="text-xl font-bold">
                                    {{ $eligibility['promotion_details']['total_required_months'] }} شهر</p>
                            </div>
                        </div>
                        <div class="mt-4 pt-4 border-t border-gray-200">
                            <p class="text-sm text-gray-600">
                                الصيغة: {{ $eligibility['promotion_details']['calculation_formula'] }}
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            <!-- سجل العلاوات -->
            @if ($allowanceHistory->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">سجل العلاوات</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            التاريخ</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">من
                                            مرحلة</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            إلى مرحلة</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            الراتب الجديد</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($allowanceHistory->take(5) as $record)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                {{ $record->allowance_date }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                {{ $record->from_career_stage }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                {{ $record->to_career_stage }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                {{ number_format($record->new_salary) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            <!-- سجل الترفيعات -->
            @if ($promotionHistory->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">سجل الترفيعات</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            التاريخ</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">من
                                            درجة</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            إلى درجة</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            الراتب الجديد</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($promotionHistory->take(5) as $record)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                {{ $record->promotion_date }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                {{ $record->from_job_grade }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                {{ $record->to_job_grade }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                {{ number_format($record->new_salary) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            <!-- أزرار الإجراءات -->
            <div class="bg-white p-6 rounded-lg shadow mb-6">
                <h3 class="text-lg font-semibold mb-4">⚡ الإجراءات المتاحة</h3>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    @if ($eligibility['eligible_for_allowance'])
                        <a href="{{ route('hr.promotions.allowance.form', $employee->id) }}"
                            class="flex flex-col items-center justify-center p-6 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition transform hover:scale-105 shadow-lg">
                            <svg class="w-12 h-12 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                            </svg>
                            <span class="font-bold text-lg">تنفيذ علاوة</span>
                            <span class="text-xs mt-1 opacity-90">مستحق الآن</span>
                        </a>
                    @else
                        <div
                            class="flex flex-col items-center justify-center p-6 bg-gray-300 text-gray-600 rounded-lg cursor-not-allowed opacity-60">
                            <svg class="w-12 h-12 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                            </svg>
                            <span class="font-bold text-lg">تنفيذ علاوة</span>
                            <span class="text-xs mt-1">غير مستحق</span>
                        </div>
                    @endif

                    @if ($eligibility['eligible_for_promotion'])
                        <a href="{{ route('hr.promotions.promotion.form', $employee->id) }}"
                            class="flex flex-col items-center justify-center p-6 bg-green-600 text-white rounded-lg hover:bg-green-700 transition transform hover:scale-105 shadow-lg">
                            <svg class="w-12 h-12 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 10l7-7m0 0l7 7m-7-7v18"></path>
                            </svg>
                            <span class="font-bold text-lg">تنفيذ ترفيع</span>
                            <span class="text-xs mt-1 opacity-90">مستحق الآن</span>
                        </a>
                    @else
                        <div
                            class="flex flex-col items-center justify-center p-6 bg-gray-300 text-gray-600 rounded-lg cursor-not-allowed opacity-60">
                            <svg class="w-12 h-12 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 10l7-7m0 0l7 7m-7-7v18"></path>
                            </svg>
                            <span class="font-bold text-lg">تنفيذ ترفيع</span>
                            <span class="text-xs mt-1">غير مستحق</span>
                        </div>
                    @endif

                    <a href="{{ route('hr.promotions.recalculate.form', $employee->id) }}"
                        class="flex flex-col items-center justify-center p-6 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700 transition transform hover:scale-105 shadow-lg">
                        <svg class="w-12 h-12 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                            </path>
                        </svg>
                        <span class="font-bold text-lg">إعادة الحساب</span>
                        <span class="text-xs mt-1 opacity-90">تحديث التواريخ</span>
                    </a>

                    <a href="{{ route('hr.promotions.dashboard') }}"
                        class="flex flex-col items-center justify-center p-6 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition transform hover:scale-105 shadow-lg">
                        <svg class="w-12 h-12 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6">
                            </path>
                        </svg>
                        <span class="font-bold text-lg">لوحة التحكم</span>
                        <span class="text-xs mt-1 opacity-90">العودة</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
