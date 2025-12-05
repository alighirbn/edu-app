<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('تفاصيل العقوبة') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">

            {{-- معلومات العقوبة --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold">معلومات العقوبة</h3>

                        {{-- شارة الحالة --}}
                        @if ($penalty->isActive())
                            <span class="px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                                نافذة
                            </span>
                        @elseif($penalty->isCancelled())
                            <span class="px-3 py-1 rounded-full text-sm font-medium bg-gray-100 text-gray-800">
                                ملغاة
                            </span>
                        @elseif($penalty->isExpired())
                            <span class="px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                استنفدت أثرها
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-600">الموظف</p>
                            <p class="font-semibold">{{ $penalty->employee->full_name }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">الرقم الوظيفي</p>
                            <p class="font-semibold">{{ $penalty->employee->job_number }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">نوع العقوبة</p>
                            <p class="font-semibold">{{ $penalty->penaltyType->penalty_name }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">تاريخ العقوبة</p>
                            <p class="font-semibold">{{ $penalty->penalty_date->format('Y-m-d') }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">رقم الأمر</p>
                            <p class="font-semibold">{{ $penalty->penalty_order_number }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">تأخير الترفيع/العلاوة</p>
                            <p class="font-semibold text-red-600">{{ $penalty->calculated_delay_months }} شهر</p>
                        </div>

                        @if ($penalty->salary_cut_days)
                            <div>
                                <p class="text-sm text-gray-600">أيام قطع الراتب</p>
                                <p class="font-semibold">{{ $penalty->salary_cut_days }} يوم</p>
                            </div>
                        @endif

                        @if ($penalty->salary_reduction_percentage)
                            <div>
                                <p class="text-sm text-gray-600">نسبة إنقاص الراتب</p>
                                <p class="font-semibold">{{ $penalty->salary_reduction_percentage }}%</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">مدة إنقاص الراتب</p>
                                <p class="font-semibold">{{ $penalty->salary_reduction_months }} شهر</p>
                            </div>
                        @endif
                    </div>

                    @if ($penalty->penalty_reason)
                        <div class="mt-4 p-4 bg-gray-50 rounded">
                            <p class="text-sm text-gray-600 mb-1">سبب العقوبة</p>
                            <p class="text-gray-900">{{ $penalty->penalty_reason }}</p>
                        </div>
                    @endif

                    @if ($penalty->notes)
                        <div class="mt-4 p-4 bg-gray-50 rounded">
                            <p class="text-sm text-gray-600 mb-1">ملاحظات</p>
                            <p class="text-gray-900">{{ $penalty->notes }}</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- معلومات الإلغاء (إن وجدت) --}}
            @if ($penalty->isCancelled())
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">معلومات الإلغاء</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">رقم أمر الإلغاء</p>
                                <p class="font-semibold">{{ $penalty->cancellation_order_number }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">تاريخ الإلغاء</p>
                                <p class="font-semibold">{{ $penalty->cancellation_date?->format('Y-m-d') }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">سبب الإلغاء</p>
                                <p class="font-semibold">
                                    @switch($penalty->cancellation_reason)
                                        @case('administrative')
                                            إداري
                                        @break

                                        @case('appreciation')
                                            بموجب كتاب شكر (المادة 21)
                                        @break

                                        @case('judicial')
                                            قضائي
                                        @break

                                        @default
                                            أخرى
                                    @endswitch
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- إمكانية الإلغاء بالشكر --}}
            @if ($penalty->isActive() && $canBeCancelledByAppreciation)
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-6">
                    <div class="flex items-start gap-3">
                        <svg class="w-6 h-6 text-blue-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="flex-1">
                            <h4 class="font-semibold text-blue-900 mb-2">يمكن إلغاء هذه العقوبة بموجب كتاب شكر</h4>
                            <p class="text-blue-800 text-sm mb-3">
                                حسب المادة 21 ثانياً من قانون انضباط موظفي الدولة، يمكن إلغاء عقوبة
                                "{{ $penalty->penaltyType->penalty_name }}"
                                باستخدام <strong>{{ $appreciationsRequired }}</strong>
                                {{ $appreciationsRequired == 1 ? 'كتاب شكر' : 'كتاب شكر' }}.
                            </p>
                            <p class="text-xs text-blue-700">
                                📌 ملاحظة: يجب أن تكون كتب الشكر صادرة بعد تاريخ العقوبة
                                ({{ $penalty->penalty_date->format('Y-m-d') }})
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            {{-- الإجراءات --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between gap-4">
                        <a href="{{ route('hr.penalties.index') }}"
                            class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                            {{ __('رجوع للقائمة') }}
                        </a>

                        @if ($penalty->isActive())
                            <div class="flex gap-3">
                                {{-- زر الإلغاء العادي --}}
                                <a href="{{ route('hr.penalties.cancel-form', $penalty->id) }}"
                                    class="inline-flex items-center px-4 py-2 bg-orange-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-orange-700 transition">
                                    {{ __('إلغاء العقوبة') }}
                                </a>

                                {{-- زر الإلغاء بالشكر --}}
                                @if ($canBeCancelledByAppreciation)
                                    <a href="{{ route('hr.penalties.cancel-by-appreciation-form', $penalty->id) }}"
                                        class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 transition">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        {{ __('إلغاء بالشكر (المادة 21)') }}
                                    </a>
                                @endif

                                {{-- زر الحذف --}}
                                <form method="POST" action="{{ route('hr.penalties.destroy', $penalty->id) }}"
                                    onsubmit="return confirm('هل أنت متأكد من حذف هذه العقوبة؟')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 transition">
                                        {{ __('حذف') }}
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
