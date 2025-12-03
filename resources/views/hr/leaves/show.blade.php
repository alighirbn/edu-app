<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('تفاصيل الإجازة') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            <div class="mb-4">
                <a href="{{ route('hr.leaves.index') }}" class="text-blue-600 hover:text-blue-900">
                    ← العودة للقائمة
                </a>
            </div>

            {{-- معلومات الإجازة --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h3 class="text-sm font-medium text-gray-500">الموظف</h3>
                            <p class="mt-1 text-lg text-gray-900">{{ $leave->employee->full_name }}</p>
                            <p class="text-sm text-gray-500">{{ $leave->employee->job_number }}</p>
                        </div>

                        <div>
                            <h3 class="text-sm font-medium text-gray-500">نوع الإجازة</h3>
                            <p class="mt-1 text-lg text-gray-900">{{ $leave->leaveType->name }}</p>
                            @php
                                $effectLabel = match ($leave->leaveType->affects_service) {
                                    'allowance' => 'تؤثر على العلاوة',
                                    'promotion' => 'تؤثر على الترفيع',
                                    'both' => 'تؤثر على العلاوة والترفيع',
                                    default => null,
                                };
                            @endphp
                            @if ($effectLabel)
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                    {{ $effectLabel }}
                                </span>
                            @endif
                        </div>

                        <div>
                            <h3 class="text-sm font-medium text-gray-500">تاريخ البداية</h3>
                            <p class="mt-1 text-lg text-gray-900">{{ $leave->start_date }}</p>
                        </div>

                        <div>
                            <h3 class="text-sm font-medium text-gray-500">تاريخ النهاية / المباشرة</h3>
                            <p class="mt-1 text-lg text-gray-900">
                                {{ $leave->return_date ?? ($leave->end_date ?? 'لم تنتهِ بعد') }}
                            </p>
                        </div>

                        <div>
                            <h3 class="text-sm font-medium text-gray-500">المدة</h3>
                            <p class="mt-1 text-lg text-gray-900">{{ $leave->getDurationInDays() }} يوم</p>
                        </div>

                        <div>
                            <h3 class="text-sm font-medium text-gray-500">الحالة</h3>
                            <p class="mt-1">
                                @if ($leave->isActive())
                                    <span
                                        class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        فعّالة
                                    </span>
                                @elseif ($leave->isCompleted())
                                    <span
                                        class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                        منتهية
                                    </span>
                                @elseif ($leave->isCancelled())
                                    <span
                                        class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                        ملغاة
                                    </span>
                                @else
                                    <span
                                        class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                        غير معروفة
                                    </span>
                                @endif
                            </p>
                        </div>

                        {{-- أمر الإجازة --}}
                        @if ($leave->leave_order_number || $leave->leave_order_date)
                            <div class="col-span-2">
                                <h3 class="text-sm font-medium text-gray-500">أمر الإجازة</h3>
                                <p class="mt-1 text-gray-900">
                                    @if ($leave->leave_order_number)
                                        رقم الأمر: {{ $leave->leave_order_number }}
                                    @endif
                                    @if ($leave->leave_order_date)
                                        <br>تاريخ الأمر: {{ $leave->leave_order_date }}
                                    @endif
                                </p>
                            </div>
                        @endif

                        {{-- أمر المباشرة --}}
                        @if ($leave->return_order_number || $leave->return_order_date)
                            <div class="col-span-2">
                                <h3 class="text-sm font-medium text-gray-500">أمر المباشرة</h3>
                                <p class="mt-1 text-gray-900">
                                    @if ($leave->return_order_number)
                                        رقم الأمر: {{ $leave->return_order_number }}
                                    @endif
                                    @if ($leave->return_order_date)
                                        <br>تاريخ الأمر: {{ $leave->return_order_date }}
                                    @endif
                                </p>
                            </div>
                        @endif

                        @if ($leave->notes)
                            <div class="col-span-2">
                                <h3 class="text-sm font-medium text-gray-500">ملاحظات</h3>
                                <p class="mt-1 text-gray-900">{{ $leave->notes }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- تأثير الإجازة --}}
            @if (($leave->leaveType->affectsAllowance() || $leave->leaveType->affectsPromotion()) && $leave->isActive())
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-yellow-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"
                                fill="currentColor">
                                <path fill-rule="evenodd"
                                    d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                    clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="mr-3">
                            <p class="text-sm text-yellow-700">
                                <strong>تنبيه:</strong> هذه الإجازة تؤثر على استحقاق العلاوات/الترفيعات، ويتم حساب مدتها
                                ضمن
                                التأجيل حسب القواعد المعتمدة.
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            {{-- الإجراءات --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium mb-4">الإجراءات</h3>

                    <div class="flex gap-4">
                        @if ($leave->isActive())
                            <a href="{{ route('hr.leaves.end-form', $leave->id) }}"
                                class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">
                                <i class="fas fa-check mr-2"></i>
                                إنهاء الإجازة
                            </a>
                        @endif

                        <form method="POST" action="{{ route('hr.leaves.destroy', $leave->id) }}"
                            onsubmit="return confirm('هل أنت متأكد من حذف هذه الإجازة؟ سيتم إعادة حساب تواريخ الاستحقاق للموظف.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">
                                <i class="fas fa-trash mr-2"></i>
                                حذف الإجازة
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
