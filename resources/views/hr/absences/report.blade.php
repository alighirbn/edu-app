<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            تقرير تأثير الغيابات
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

            {{-- معلومات الفترة --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                        📅 فترة التقرير
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="text-center p-4 bg-blue-50 rounded">
                            <div class="text-sm text-gray-600 mb-1">من تاريخ</div>
                            <div class="text-lg font-bold text-blue-600">{{ $report['period_start'] }}</div>
                        </div>
                        <div class="text-center p-4 bg-green-50 rounded">
                            <div class="text-sm text-gray-600 mb-1">إلى تاريخ</div>
                            <div class="text-lg font-bold text-green-600">{{ $report['period_end'] }}</div>
                        </div>
                        <div class="text-center p-4 bg-purple-50 rounded">
                            <div class="text-sm text-gray-600 mb-1">عدد الغيابات المؤثرة</div>
                            <div class="text-lg font-bold text-purple-600">{{ $report['absences_count'] }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- الملخص التنفيذي --}}
            <div class="bg-gradient-to-r from-red-50 to-orange-50 border-l-4 border-red-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    التأثير الإجمالي على العلاوة والترفيع
                </h3>
                <div class="mt-3">
                    <p class="text-2xl font-bold text-red-700">
                        {{ $report['total_excluded_months'] }} شهر
                    </p>
                    <p class="text-sm text-gray-700 mt-2">
                        سيتم تأجيل تاريخ الاستحقاق للعلاوة والترفيع بمقدار <strong>{{ $report['total_excluded_months'] }}</strong> شهر بسبب الغيابات في هذه الفترة.
                    </p>
                </div>
            </div>

            {{-- تفاصيل الغيابات --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                        📋 تفاصيل الغيابات المؤثرة
                    </h3>

                    @if(count($report['absences']) > 0)
                        <div class="space-y-4">
                            @foreach($report['absences'] as $absence)
                                <div class="p-5 border-2 rounded-lg {{ $absence['status'] == 'cancelled' ? 'bg-gray-50 border-gray-300' : 'border-blue-200' }}">
                                    <div class="flex justify-between items-start mb-3">
                                        <div>
                                            <span class="font-bold text-lg">{{ $absence['absence_order_number'] }}</span>
                                            @if($absence['status'] == 'active')
                                                <span class="mr-2 px-2 py-1 rounded-full bg-blue-100 text-blue-800 text-xs font-semibold">نشط</span>
                                            @elseif($absence['status'] == 'completed')
                                                <span class="mr-2 px-2 py-1 rounded-full bg-green-100 text-green-800 text-xs font-semibold">منتهي</span>
                                            @else
                                                <span class="mr-2 px-2 py-1 rounded-full bg-red-100 text-red-800 text-xs font-semibold">ملغي</span>
                                            @endif
                                        </div>
                                        <div class="text-left">
                                            <div class="text-2xl font-bold text-red-600">{{ $absence['excluded_months'] }}</div>
                                            <div class="text-xs text-gray-600">شهر مستثنى</div>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                                        <div class="space-y-2">
                                            <div class="flex items-start">
                                                <strong class="text-gray-700 w-32">فترة الغياب:</strong>
                                                <span class="text-gray-600">
                                                    من {{ $absence['start_date'] }} إلى {{ $absence['end_date'] }}
                                                </span>
                                            </div>
                                            <div class="flex items-start">
                                                <strong class="text-gray-700 w-32">إجمالي الأيام:</strong>
                                                <span class="text-gray-600">{{ $absence['total_days'] }} يوم</span>
                                            </div>
                                            <div class="flex items-start">
                                                <strong class="text-gray-700 w-32">أيام مستثناة:</strong>
                                                <span class="text-gray-600">{{ $absence['excluded_dates_count'] }} يوم (جمعة، سبت، عطلات)</span>
                                            </div>
                                        </div>

                                        <div class="space-y-2 bg-yellow-50 p-3 rounded">
                                            <div class="flex items-start">
                                                <strong class="text-gray-700 w-32">فترة التداخل:</strong>
                                                <span class="text-gray-600">
                                                    من {{ $absence['overlap_start'] }} إلى {{ $absence['overlap_end'] }}
                                                </span>
                                            </div>
                                            <div class="flex items-start">
                                                <strong class="text-gray-700 w-32">أيام التداخل:</strong>
                                                <span class="text-gray-600 font-bold">{{ $absence['overlap_days'] }} يوم</span>
                                            </div>
                                            <div class="flex items-start">
                                                <strong class="text-gray-700 w-32">التأثير:</strong>
                                                <span class="text-red-600 font-bold">{{ $absence['excluded_months'] }} شهر تأخير</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-3 pt-3 border-t">
                                        <a href="{{ route('hr.absences.show', $absence['absence_id']) }}"
                                            class="text-blue-600 hover:text-blue-800 text-sm font-semibold">
                                            عرض تفاصيل الغياب الكاملة →
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- الملخص النهائي --}}
                        <div class="mt-6 p-5 bg-gradient-to-r from-purple-50 to-pink-50 border-2 border-purple-300 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="font-bold text-lg text-purple-800">الملخص النهائي</h4>
                                    <p class="text-sm text-gray-700 mt-1">
                                        تم احتساب <strong>{{ $report['absences_count'] }}</strong> غياب في الفترة من {{ $report['period_start'] }} إلى {{ $report['period_end'] }}
                                    </p>
                                </div>
                                <div class="text-center">
                                    <div class="text-3xl font-bold text-purple-700">{{ $report['total_excluded_months'] }}</div>
                                    <div class="text-sm text-gray-600">إجمالي الأشهر المؤثرة</div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="text-center py-8">
                            <svg class="w-16 h-16 mx-auto text-gray-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <p class="text-gray-500 text-lg">لا توجد غيابات مؤثرة في هذه الفترة</p>
                            <p class="text-gray-400 text-sm mt-2">الموظف لم يسجل أي غيابات خلال الفترة المحددة</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- أزرار التنقل --}}
            <div class="mt-6 flex gap-3">
                <a href="{{ route('hr.absences.employee', $employee->id) }}"
                    class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition">
                    عرض جميع غيابات الموظف
                </a>
                <a href="{{ route('hr.absences.index') }}"
                    class="px-6 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition">
                    عودة للقائمة الرئيسية
                </a>
            </div>

        </div>
    </div>
</x-app-layout>
