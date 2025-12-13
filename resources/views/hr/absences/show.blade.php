<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            تفاصيل الغياب
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            {{-- رسائل --}}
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

            {{-- معلومات الغياب --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4 border-b pb-2">
                        <h3 class="text-lg font-semibold">
                            📋 بيانات الغياب
                        </h3>
                        @if($absence->status == 'active')
                            <span class="px-3 py-1 rounded-full bg-blue-100 text-blue-800 text-sm font-semibold">نشط</span>
                        @elseif($absence->status == 'completed')
                            <span class="px-3 py-1 rounded-full bg-green-100 text-green-800 text-sm font-semibold">منتهي</span>
                        @else
                            <span class="px-3 py-1 rounded-full bg-red-100 text-red-800 text-sm font-semibold">ملغي</span>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-500">الموظف</label>
                            <p class="mt-1 text-lg font-semibold">{{ $absence->employee->full_name }}</p>
                            <p class="text-sm text-gray-500">{{ $absence->employee->job_number }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-500">فترة الغياب</label>
                            <p class="mt-1">
                                من <span class="font-semibold">{{ $absence->start_date->format('Y-m-d') }}</span><br>
                                إلى <span class="font-semibold">{{ $absence->end_date->format('Y-m-d') }}</span>
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-500">عدد الأيام</label>
                            <p class="mt-1">
                                <span class="text-2xl font-bold text-blue-600">{{ $absence->total_days }}</span> يوم
                                <span class="text-sm text-gray-500">({{ number_format($absence->excluded_months, 2) }} شهر)</span>
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-500">رقم الأمر</label>
                            <p class="mt-1 font-semibold">{{ $absence->absence_order_number }}</p>
                            <p class="text-sm text-gray-500">{{ $absence->absence_order_date->format('Y-m-d') }}</p>
                        </div>

                        @if($absence->getExcludedDatesArray())
                            <div class="col-span-2">
                                <label class="block text-sm font-medium text-gray-500 mb-2">الأيام المستثناة ({{ count($absence->getExcludedDatesArray()) }} يوم)</label>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($absence->getExcludedDatesArray() as $date)
                                        <span class="px-2 py-1 bg-red-100 text-red-700 rounded text-xs">{{ $date }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if($absence->notes)
                            <div class="col-span-2">
                                <label class="block text-sm font-medium text-gray-500">ملاحظات</label>
                                <p class="mt-1 text-gray-700">{{ $absence->notes }}</p>
                            </div>
                        @endif

                        @if($absence->isCancelled())
                            <div class="col-span-2 p-4 bg-red-50 border border-red-200 rounded">
                                <h4 class="font-semibold text-red-800 mb-2">معلومات الإلغاء</h4>
                                <p><strong>رقم الأمر:</strong> {{ $absence->cancellation_order_number }}</p>
                                <p><strong>تاريخ الأمر:</strong> {{ $absence->cancellation_order_date?->format('Y-m-d') }}</p>
                                @if($absence->cancellation_reason)
                                    <p><strong>السبب:</strong> {{ $absence->cancellation_reason }}</p>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- الإجراءات --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-md font-semibold mb-4">الإجراءات</h3>

                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('hr.absences.index') }}"
                            class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition">
                            عودة للقائمة
                        </a>

                        @if($absence->isActive())
                            <a href="{{ route('hr.absences.complete-form', $absence->id) }}"
                                class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition">
                                إنهاء الغياب
                            </a>

                            <a href="{{ route('hr.absences.cancel-form', $absence->id) }}"
                                class="px-4 py-2 bg-yellow-600 text-white rounded-md hover:bg-yellow-700 transition">
                                إلغاء الغياب
                            </a>

                            <form method="POST" action="{{ route('hr.absences.destroy', $absence->id) }}"
                                onsubmit="return confirm('هل أنت متأكد من حذف هذا الغياب نهائياً؟')"
                                class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition">
                                    حذف نهائياً
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
