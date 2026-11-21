<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            المسار الوظيفي: {{ $employee->full_name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="w-full px-4 sm:px-6 lg:px-8">

            {{-- رسائل النجاح/الخطأ --}}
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

            {{-- أزرار التحكم --}}
            <div class="mb-6 flex flex-wrap gap-3">
                <a href="{{ route('hr.career-timeline.index') }}"
                   class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    العودة للقائمة
                </a>
                @can('hr-correction-orders-create')
                    <a href="{{ route('hr.correction-orders.create', ['employee_id' => $employee->id]) }}"
                       class="inline-flex items-center px-4 py-2 bg-teal-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-teal-700 transition">
                        أمر تصويب
                    </a>
                @endcan
            </div>

            <p class="mb-6 text-sm text-gray-500">
                المسار للعرض فقط. تصويب تاريخ علاوة أو ترفيع منفّذ يكون بأمر تصويب،
                وتصحيح الدرجة أو المرحلة أو تاريخ الدرجة من صفحة تصحيح البيانات.
            </p>

            {{-- معلومات الموظف --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">معلومات الموظف</h3>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <span class="block text-sm font-medium text-gray-500">الاسم الكامل</span>
                            <span class="block text-sm text-gray-900">{{ $employee->full_name }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-gray-500">الرقم الوظيفي</span>
                            <span class="block text-sm text-gray-900">{{ $employee->job_number ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-gray-500">الدرجة الحالية</span>
                            <span class="block text-sm text-gray-900">{{ $employee->get_job_grade->name ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-gray-500">المرحلة الحالية</span>
                            <span class="block text-sm text-gray-900">{{ $employee->get_career_stage->name ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-gray-500">تاريخ دخول المرحلة</span>
                            <span class="block text-sm text-gray-900">{{ $employee->career_stage_date ? \Carbon\Carbon::parse($employee->career_stage_date)->format('Y-m-d') : '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-gray-500">الدائرة</span>
                            <span class="block text-sm text-gray-900">{{ $employee->facility->name ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-gray-500">تاريخ التعيين</span>
                            <span class="block text-sm text-gray-900">{{ $employee->appointment_date ? \Carbon\Carbon::parse($employee->appointment_date)->format('Y-m-d') : '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-gray-500">الراتب الاسمي</span>
                            <span class="block text-sm text-gray-900">{{ number_format($employee->nominal_salary ?? 0) }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-gray-500">تاريخ العلاوة القادمة</span>
                            <span class="block text-sm text-gray-900">{{ $employee->next_allowance_date ? \Carbon\Carbon::parse($employee->next_allowance_date)->format('Y-m-d') : '-' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ملخص المسار --}}
            @if(isset($summary) && $summary)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">ملخص المسار الوظيفي</h3>
                        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                            <div class="bg-blue-50 rounded-lg p-4 text-center">
                                <span class="block text-2xl font-bold text-blue-600">{{ $summary['total_events'] ?? 0 }}</span>
                                <span class="block text-sm text-gray-600">إجمالي الأحداث</span>
                            </div>
                            <div class="bg-green-50 rounded-lg p-4 text-center">
                                <span class="block text-2xl font-bold text-green-600">{{ $summary['allowances_count'] ?? 0 }}</span>
                                <span class="block text-sm text-gray-600">علاوات</span>
                            </div>
                            <div class="bg-purple-50 rounded-lg p-4 text-center">
                                <span class="block text-2xl font-bold text-purple-600">{{ $summary['promotions_count'] ?? 0 }}</span>
                                <span class="block text-sm text-gray-600">ترفيعات</span>
                            </div>
                            <div class="bg-yellow-50 rounded-lg p-4 text-center">
                                <span class="block text-2xl font-bold text-yellow-600">{{ $summary['total_appreciation_months'] ?? 0 }}</span>
                                <span class="block text-sm text-gray-600">أشهر كتب الشكر</span>
                            </div>
                            <div class="bg-red-50 rounded-lg p-4 text-center">
                                <span class="block text-2xl font-bold text-red-600">{{ $summary['total_delay_months'] ?? 0 }}</span>
                                <span class="block text-sm text-gray-600">أشهر التأخير</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- المسار الوظيفي --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-6">تفاصيل المسار الوظيفي</h3>

                    @if(isset($timeline) && $timeline->count() > 0)
                        <div class="relative">
                            {{-- خط الزمن --}}
                            <div class="absolute right-4 top-0 bottom-0 w-0.5 bg-gray-200"></div>

                            <div class="space-y-8">
                                @foreach($timeline as $entry)
                                    <div class="relative flex items-start">
                                        {{-- نقطة الزمن --}}
                                        <div class="absolute right-2 w-5 h-5 rounded-full border-4 border-white shadow
                                            @switch($entry->event_type)
                                                @case('appointment') bg-blue-500 @break
                                                @case('allowance') bg-green-500 @break
                                                @case('promotion') bg-purple-500 @break
                                                @case('academic_placement') bg-orange-500 @break
                                                @default bg-gray-500
                                            @endswitch
                                        "></div>

                                        {{-- محتوى الحدث --}}
                                        <div class="mr-10 flex-1 bg-gray-50 rounded-lg p-4 hover:bg-gray-100 transition">
                                            <div class="flex items-center justify-between mb-2">
                                                <div class="flex items-center gap-2">
                                                    <span class="px-2 py-1 text-xs font-semibold rounded-full
                                                        @switch($entry->event_type)
                                                            @case('appointment') bg-blue-100 text-blue-800 @break
                                                            @case('allowance') bg-green-100 text-green-800 @break
                                                            @case('promotion') bg-purple-100 text-purple-800 @break
                                                            @case('academic_placement') bg-orange-100 text-orange-800 @break
                                                            @default bg-gray-100 text-gray-800
                                                        @endswitch
                                                    ">
                                                        {{ $entry->event_type_name }}
                                                    </span>
                                                    <span class="text-sm text-gray-500">#{{ $entry->sequence_number }}</span>
                                                    @if($entry->is_current_stage)
                                                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                                            المرحلة الحالية
                                                        </span>
                                                    @endif
                                                </div>
                                                <span class="text-sm text-gray-500">
                                                    {{ $entry->start_date ? $entry->start_date->format('Y-m-d') : '-' }}
                                                </span>
                                            </div>

                                            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 text-sm">
                                                <div>
                                                    <span class="block text-gray-500">الدرجة</span>
                                                    <span class="block text-gray-900">
                                                        @if($entry->from_job_grade)
                                                            {{ $entry->fromJobGrade->name ?? $entry->from_job_grade }}
                                                            ←
                                                        @endif
                                                        {{ $entry->toJobGrade->name ?? $entry->to_job_grade }}
                                                    </span>
                                                </div>
                                                <div>
                                                    <span class="block text-gray-500">المرحلة</span>
                                                    <span class="block text-gray-900">
                                                        @if($entry->from_career_stage)
                                                            {{ $entry->fromCareerStage->name ?? $entry->from_career_stage }}
                                                            ←
                                                        @endif
                                                        {{ $entry->toCareerStage->name ?? $entry->to_career_stage }}
                                                    </span>
                                                </div>
                                                <div>
                                                    <span class="block text-gray-500">تاريخ دخول المرحلة</span>
                                                    <span class="block text-gray-900">
                                                        {{ $entry->start_date ? $entry->start_date->format('Y-m-d') : '-' }}
                                                    </span>
                                                </div>
                                                <div>
                                                    <span class="block text-gray-500">الراتب</span>
                                                    <span class="block text-gray-900">
                                                        @if($entry->old_salary)
                                                            {{ number_format($entry->old_salary) }}
                                                            ←
                                                        @endif
                                                        {{ number_format($entry->new_salary) }}
                                                        @if($entry->salary_difference > 0)
                                                            <span class="text-green-600">(+{{ number_format($entry->salary_difference) }})</span>
                                                        @endif
                                                    </span>
                                                </div>
                                                <div>
                                                    <span class="block text-gray-500">رقم الأمر</span>
                                                    <span class="block text-gray-900">
                                                        @if($entry->administrative_order_id)
                                                            <a href="{{ route('hr.administrative-orders.show', $entry->administrative_order_id) }}"
                                                               class="text-blue-600 hover:text-blue-800 hover:underline">
                                                                {{ $entry->order_number ?? '-' }}
                                                            </a>
                                                        @else
                                                            {{ $entry->order_number ?? '-' }}
                                                        @endif
                                                    </span>
                                                </div>
                                                <div>
                                                    <span class="block text-gray-500">تاريخ الاستحقاق</span>
                                                    <span class="block text-gray-900">
                                                        {{ $entry->adjusted_eligibility_date ? $entry->adjusted_eligibility_date->format('Y-m-d') : ($entry->original_eligibility_date ? $entry->original_eligibility_date->format('Y-m-d') : '-') }}
                                                        @if($entry->is_advanced)
                                                            <span class="text-green-600 text-xs">(تقديم {{ $entry->appreciation_months_credited }} شهر)</span>
                                                        @elseif($entry->is_delayed)
                                                            <span class="text-red-600 text-xs">(تأخير {{ $entry->total_delay_months }} شهر)</span>
                                                        @endif
                                                    </span>
                                                </div>
                                            </div>

                                            @if($entry->appreciation_months_credited > 0 || $entry->total_delay_months > 0)
                                                <div class="mt-3 pt-3 border-t border-gray-200">
                                                    <div class="flex flex-wrap gap-4 text-sm">
                                                        @if($entry->penalty_delay_months > 0)
                                                            <span class="text-red-600">
                                                                <svg class="w-4 h-4 inline ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                                                </svg>
                                                                تأخير عقوبات: {{ $entry->penalty_delay_months }} شهر
                                                            </span>
                                                        @endif
                                                        @if($entry->leave_delay_months > 0)
                                                            <span class="text-orange-600">
                                                                <svg class="w-4 h-4 inline ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                                </svg>
                                                                تأخير إجازات: {{ $entry->leave_delay_months }} شهر
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endif

                                            @if($entry->appreciation_letters_details && count($entry->appreciation_letters_details) > 0)
                                                <div class="mt-3 pt-3 border-t border-gray-200">
                                                    <div class="text-sm">
                                                        <span class="text-gray-500 block mb-2">
                                                            <svg class="w-4 h-4 inline ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                            </svg>
                                                            كتب الشكر ({{ $entry->appreciation_months_credited }} شهر):
                                                        </span>
                                                        <div class="flex flex-wrap gap-2">
                                                            @foreach($entry->appreciation_letters_details as $letter)
                                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs
                                                                    {{ ($letter['type'] ?? '') === 'prime_minister' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800' }}">
                                                                    {{ $letter['letter_number'] ?? 'بدون رقم' }}
                                                                    @if(!empty($letter['letter_date']))
                                                                        <span class="mr-1 text-gray-500">{{ $letter['letter_date'] }}</span>
                                                                    @endif
                                                                    <span class="mr-1 text-gray-500">({{ $letter['months'] ?? 1 }} ش)</span>
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </div>
                                            @endif

                                            @if($entry->is_corrected)
                                                <div class="mt-2 text-sm text-yellow-600">
                                                    <svg class="w-4 h-4 inline ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                    تم تصويب هذه المرحلة
                                                    @if($entry->correction_notes)
                                                        : {{ $entry->correction_notes }}
                                                    @endif
                                                </div>
                                            @endif

                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="text-center py-12">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">لا يوجد مسار وظيفي</h3>
                            <p class="mt-1 text-sm text-gray-500">سيتم إنشاء المسار الوظيفي تلقائياً عند إصدار أمر إداري للموظف</p>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>

</x-app-layout>
