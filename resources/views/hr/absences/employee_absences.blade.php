<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            غيابات الموظف: {{ $employee->full_name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- معلومات الموظف --}}
            <div class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2">
                    👤 {{ $employee->full_name }}
                </h3>
                <p class="text-sm text-gray-700">
                    <strong>الرقم الوظيفي:</strong> {{ $employee->job_number }}
                </p>
            </div>

            {{-- الإحصائيات --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                        📊 إحصائيات الغيابات
                    </h3>

                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                        <div class="text-center p-4 bg-blue-50 rounded">
                            <div class="text-2xl font-bold text-blue-600">{{ $statistics['total_absences'] }}</div>
                            <div class="text-xs text-gray-600">إجمالي الغيابات</div>
                        </div>
                        <div class="text-center p-4 bg-green-50 rounded">
                            <div class="text-2xl font-bold text-green-600">{{ $statistics['active_absences'] }}</div>
                            <div class="text-xs text-gray-600">نشط</div>
                        </div>
                        <div class="text-center p-4 bg-yellow-50 rounded">
                            <div class="text-2xl font-bold text-yellow-600">{{ $statistics['completed_absences'] }}</div>
                            <div class="text-xs text-gray-600">منتهي</div>
                        </div>
                        <div class="text-center p-4 bg-red-50 rounded">
                            <div class="text-2xl font-bold text-red-600">{{ $statistics['cancelled_absences'] }}</div>
                            <div class="text-xs text-gray-600">ملغي</div>
                        </div>
                        <div class="text-center p-4 bg-purple-50 rounded">
                            <div class="text-2xl font-bold text-purple-600">{{ $statistics['total_excluded_days'] }}</div>
                            <div class="text-xs text-gray-600">إجمالي الأيام</div>
                        </div>
                        <div class="text-center p-4 bg-indigo-50 rounded">
                            <div class="text-2xl font-bold text-indigo-600">{{ number_format($statistics['total_excluded_months'], 2) }}</div>
                            <div class="text-xs text-gray-600">إجمالي الأشهر</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- قائمة الغيابات --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                        📋 سجل الغيابات
                    </h3>

                    @if($absences->count() > 0)
                        <div class="space-y-4">
                            @foreach($absences as $absence)
                                <div class="p-4 border rounded-lg {{ $absence->isCancelled() ? 'bg-gray-50' : '' }}">
                                    <div class="flex justify-between items-start">
                                        <div class="flex-1">
                                            <div class="flex items-center gap-2 mb-2">
                                                <span class="font-semibold">{{ $absence->absence_order_number }}</span>
                                                @if($absence->status == 'active')
                                                    <span class="px-2 py-1 rounded-full bg-blue-100 text-blue-800 text-xs">نشط</span>
                                                @elseif($absence->status == 'completed')
                                                    <span class="px-2 py-1 rounded-full bg-green-100 text-green-800 text-xs">منتهي</span>
                                                @else
                                                    <span class="px-2 py-1 rounded-full bg-red-100 text-red-800 text-xs">ملغي</span>
                                                @endif
                                            </div>

                                            <div class="text-sm text-gray-600 space-y-1">
                                                <p><strong>الفترة:</strong> من {{ $absence->start_date->format('Y-m-d') }} إلى {{ $absence->end_date->format('Y-m-d') }}</p>
                                                <p><strong>الأيام:</strong> {{ $absence->total_days }} يوم ({{ number_format($absence->excluded_months, 2) }} شهر)</p>
                                                @if($absence->notes)
                                                    <p><strong>ملاحظات:</strong> {{ $absence->notes }}</p>
                                                @endif
                                            </div>
                                        </div>

                                        <div>
                                            <a href="{{ route('hr.absences.show', $absence->id) }}"
                                                class="text-blue-600 hover:text-blue-800 text-sm">
                                                عرض التفاصيل
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-center text-gray-500 py-8">لا توجد غيابات مسجلة لهذا الموظف</p>
                    @endif
                </div>
            </div>

            {{-- زر العودة --}}
            <div class="mt-6">
                <a href="{{ route('hr.absences.index') }}"
                    class="px-6 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition">
                    عودة للقائمة الرئيسية
                </a>
            </div>

        </div>
    </div>
</x-app-layout>
