<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('تفاصيل الإجازة') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">

                    {{-- الحالة والأزرار --}}
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            @if ($leave->isActive())
                                @if (!$leave->hasReleaseOrder())
                                    <span class="px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-sm">
                                        في انتظار الانفكاك
                                    </span>
                                @else
                                    <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm">
                                        منفك - في انتظار المباشرة
                                    </span>
                                @endif
                            @elseif($leave->isCompleted())
                                <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm">
                                    منتهية
                                </span>
                            @else
                                <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm">
                                    ملغاة
                                </span>
                            @endif
                        </div>

                        <div class="flex gap-2">
                            @if ($leave->isActive())
                                @if (!$leave->hasReleaseOrder())
                                    <a href="{{ route('hr.leaves.release-form', $leave->id) }}"
                                        class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                                        إصدار أمر الانفكاك
                                    </a>
                                @else
                                    <a href="{{ route('hr.leaves.end-form', $leave->id) }}"
                                        class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">
                                        تسجيل المباشرة
                                    </a>
                                @endif
                            @endif

                            <a href="{{ route('hr.leaves.index') }}"
                                class="px-4 py-2 bg-gray-300 rounded-md hover:bg-gray-400">
                                رجوع
                            </a>
                        </div>
                    </div>

                    {{-- معلومات الموظف --}}
                    <div class="mb-6">
                        <h3 class="text-lg font-medium mb-3 border-b pb-2">معلومات الموظف</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <span class="text-gray-600">الاسم:</span>
                                <span class="font-medium">{{ $leave->employee->full_name }}</span>
                            </div>
                            <div>
                                <span class="text-gray-600">رقم الوظيفة:</span>
                                <span class="font-medium">{{ $leave->employee->job_number }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- معلومات الإجازة الأساسية --}}
                    <div class="mb-6">
                        <h3 class="text-lg font-medium mb-3 border-b pb-2">معلومات الإجازة</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <span class="text-gray-600">نوع الإجازة:</span>
                                <span class="font-medium">{{ $leave->leaveType->name }}</span>
                            </div>
                            <div>
                                <span class="text-gray-600">التأثير:</span>
                                <span class="font-medium">
                                    @if ($leave->leaveType->affects_service === 'both')
                                        تؤثر على العلاوة والترفيع
                                    @elseif($leave->leaveType->affects_service === 'allowance')
                                        تؤثر على العلاوة فقط
                                    @elseif($leave->leaveType->affects_service === 'promotion')
                                        تؤثر على الترفيع فقط
                                    @else
                                        لا تؤثر على الخدمة
                                    @endif
                                </span>
                            </div>
                            <div>
                                <span class="text-gray-600">تاريخ بداية الإجازة:</span>
                                <span class="font-medium">{{ $leave->start_date->format('Y-m-d') }}</span>
                            </div>
                            <div>
                                <span class="text-gray-600">تاريخ نهاية الإجازة:</span>
                                <span class="font-medium">{{ $leave->end_date?->format('Y-m-d') ?? 'غير محدد' }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- معلومات أمر الإجازة --}}
                    <div class="mb-6">
                        <h3 class="text-lg font-medium mb-3 border-b pb-2">أمر الإجازة</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <span class="text-gray-600">رقم الأمر:</span>
                                <span class="font-medium">{{ $leave->leave_order_number ?? 'غير محدد' }}</span>
                            </div>
                            <div>
                                <span class="text-gray-600">تاريخ الأمر:</span>
                                <span
                                    class="font-medium">{{ $leave->leave_order_date?->format('Y-m-d') ?? 'غير محدد' }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- ✅ معلومات الانفكاك --}}
                    @if ($leave->hasReleaseOrder())
                        <div class="mb-6 bg-blue-50 p-4 rounded-lg">
                            <h3 class="text-lg font-medium mb-3 border-b border-blue-200 pb-2">معلومات الانفكاك</h3>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <span class="text-gray-600">تاريخ الانفكاك:</span>
                                    <span class="font-medium">{{ $leave->release_date->format('Y-m-d') }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-600">رقم أمر الانفكاك:</span>
                                    <span class="font-medium">{{ $leave->release_order_number }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-600">تاريخ أمر الانفكاك:</span>
                                    <span class="font-medium">{{ $leave->release_order_date->format('Y-m-d') }}</span>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="mb-6 bg-yellow-50 p-4 rounded-lg">
                            <p class="text-yellow-800 flex items-center">
                                <svg class="w-5 h-5 ml-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd"></path>
                                </svg>
                                لم يصدر أمر الانفكاك بعد. التأثير الفعلي للإجازة سيبدأ من تاريخ الانفكاك.
                            </p>
                        </div>
                    @endif

                    {{-- معلومات المباشرة --}}
                    @if ($leave->return_date)
                        <div class="mb-6 bg-green-50 p-4 rounded-lg">
                            <h3 class="text-lg font-medium mb-3 border-b border-green-200 pb-2">معلومات المباشرة</h3>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <span class="text-gray-600">تاريخ المباشرة:</span>
                                    <span class="font-medium">{{ $leave->return_date->format('Y-m-d') }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-600">رقم أمر المباشرة:</span>
                                    <span class="font-medium">{{ $leave->return_order_number }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-600">تاريخ أمر المباشرة:</span>
                                    <span class="font-medium">{{ $leave->return_order_date->format('Y-m-d') }}</span>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- ✅ إحصائيات المدة --}}
                    @if ($leave->hasReleaseOrder())
                        <div class="mb-6">
                            <h3 class="text-lg font-medium mb-3 border-b pb-2">إحصائيات المدة</h3>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <span class="text-gray-600">المدة بالأيام:</span>
                                    <span class="font-medium">{{ $leave->getDurationInDays() }} يوم</span>
                                </div>
                                <div>
                                    <span class="text-gray-600">المدة بالأشهر:</span>
                                    <span class="font-medium">{{ $leave->getDurationInMonths() }} شهر</span>
                                </div>
                                @if ($leave->leaveType->affects_service !== 'none')
                                    <div class="col-span-2">
                                        <span class="text-gray-600">الأشهر المستثناة من الخدمة:</span>
                                        <span class="font-medium text-red-600">{{ $leave->getExcludedMonths() }}
                                            شهر</span>
                                    </div>
                                @endif
                            </div>
                            <p class="mt-2 text-sm text-gray-500">
                                * المدة محسوبة من تاريخ الانفكاك إلى
                                {{ $leave->return_date ? 'تاريخ المباشرة' : 'الآن' }}
                            </p>
                        </div>
                    @endif

                    {{-- الملاحظات --}}
                    @if ($leave->notes)
                        <div class="mb-6">
                            <h3 class="text-lg font-medium mb-3 border-b pb-2">الملاحظات</h3>
                            <p class="text-gray-700">{{ $leave->notes }}</p>
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
