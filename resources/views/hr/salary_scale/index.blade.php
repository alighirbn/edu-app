<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            السلم الوظيفي - سلم رواتب موظفي الدولة 2025
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">

            {{-- بانر علوي --}}
            <div class="bg-gradient-to-r from-indigo-50 to-purple-50 border-l-4 border-indigo-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z">
                        </path>
                    </svg>
                    سلم الرواتب والدرجات الوظيفية
                </h3>
                <p class="text-sm text-gray-700 mb-3">
                    يعرض هذا الجدول سلم رواتب موظفي الدولة العراقية لعام 2025، موزعاً على الدرجات الوظيفية (1-10)
                    والمراحل الوظيفية لكل درجة. الراتب بالدينار العراقي.
                </p>
                <div class="flex flex-wrap gap-2 text-xs">
                    <span class="px-3 py-1 rounded-full bg-indigo-100 text-indigo-800 font-semibold">10 درجات وظيفية</span>
                    <span class="px-3 py-1 rounded-full bg-purple-100 text-purple-800 font-semibold">مراحل متعددة لكل درجة</span>
                    <span class="px-3 py-1 rounded-full bg-green-100 text-green-800 font-semibold">الرواتب بالدينار</span>
                </div>
            </div>

            {{-- جدول السلم الوظيفي --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2 text-gray-800">
                        جدول سلم الرواتب التفصيلي
                    </h3>

                    <div class="overflow-x-auto">
                        <table class="min-w-full border-collapse border border-gray-300 text-sm">
                            <thead>
                                <tr class="bg-gradient-to-r from-indigo-600 to-purple-600 text-white">
                                    <th class="border border-gray-300 px-3 py-3 text-center sticky right-0 bg-indigo-700 z-10">
                                        الدرجة
                                    </th>
                                    @for ($stage = 1; $stage <= 11; $stage++)
                                        <th class="border border-gray-300 px-3 py-2 text-center min-w-[90px]">
                                            {{ $stage }}
                                        </th>
                                    @endfor
                                    <th class="border border-gray-300 px-3 py-2 text-center bg-purple-700 min-w-[80px]">
                                        العلاوة
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @for ($grade = 1; $grade <= 10; $grade++)
                                    @php
                                        $rule = $gradeRules[$grade] ?? null;
                                        $rowColor = $grade % 2 == 0 ? 'bg-gray-50' : 'bg-white';
                                        $gradeColor = $grade <= 2 ? 'bg-yellow-100 text-yellow-800' :
                                                      ($grade <= 5 ? 'bg-blue-100 text-blue-800' :
                                                      'bg-green-100 text-green-800');
                                        $requiredYears = $rule ? $rule->required_service_years : 0;
                                    @endphp
                                    <tr class="{{ $rowColor }} hover:bg-indigo-50 transition">
                                        <td class="border border-gray-300 px-3 py-3 text-center font-bold sticky right-0 {{ $gradeColor }} z-10">
                                            <div class="text-lg">{{ $grade }}</div>
                                        </td>
                                        @for ($stage = 1; $stage <= 11; $stage++)
                                            @php
                                                $salary = $salaryMatrix[$grade][$stage] ?? null;
                                                // تلوين المراحل حسب سنوات الترفيع
                                                $isPromotionStage = $stage <= $requiredYears;
                                                $cellBg = $salary
                                                    ? ($isPromotionStage ? 'bg-orange-50' : '')
                                                    : 'bg-gray-100';
                                                $textColor = $isPromotionStage ? 'text-orange-700 font-semibold' : 'text-gray-800';
                                            @endphp
                                            <td class="border border-gray-300 px-2 py-2 text-center {{ $cellBg }}">
                                                @if ($salary)
                                                    <span class="font-medium {{ $textColor }}">
                                                        {{ number_format($salary) }}
                                                    </span>
                                                @else
                                                    <span class="text-gray-300">-</span>
                                                @endif
                                            </td>
                                        @endfor
                                        <td class="border border-gray-300 px-2 py-2 text-center bg-purple-50">
                                            @if ($rule)
                                                <span class="font-semibold text-purple-700">
                                                    {{ number_format($rule->allowance_amount) }}
                                                </span>
                                            @else
                                                <span class="text-gray-300">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>

                    {{-- مفتاح الألوان --}}
                    <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                        <h4 class="font-semibold text-gray-700 mb-3">دليل الألوان:</h4>
                        <div class="flex flex-wrap gap-4 text-sm">
                            <div class="flex items-center">
                                <span class="w-4 h-4 rounded bg-yellow-100 border border-yellow-300 ml-2"></span>
                                <span>الدرجات العليا (1-2)</span>
                            </div>
                            <div class="flex items-center">
                                <span class="w-4 h-4 rounded bg-blue-100 border border-blue-300 ml-2"></span>
                                <span>الدرجات الوسطى (3-5)</span>
                            </div>
                            <div class="flex items-center">
                                <span class="w-4 h-4 rounded bg-green-100 border border-green-300 ml-2"></span>
                                <span>الدرجات الابتدائية (6-10)</span>
                            </div>
                            <div class="flex items-center">
                                <span class="w-4 h-4 rounded bg-orange-50 border border-orange-300 ml-2"></span>
                                <span>سنوات الترفيع المطلوبة</span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            {{-- معلومات إضافية --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                {{-- قواعد الترفيع --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2 text-gray-800">
                            قواعد الترفيع
                        </h3>
                        <ul class="space-y-2 text-sm text-gray-700">
                            <li class="flex items-start">
                                <svg class="w-5 h-5 text-green-500 ml-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                <span>الدرجات 6-10: تتطلب 4 سنوات خدمة و3 علاوات للترفيع</span>
                            </li>
                            <li class="flex items-start">
                                <svg class="w-5 h-5 text-green-500 ml-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                <span>الدرجات 2-5: تتطلب 5 سنوات خدمة و4 علاوات للترفيع</span>
                            </li>
                            <li class="flex items-start">
                                <svg class="w-5 h-5 text-yellow-500 ml-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                </svg>
                                <span>الدرجة الأولى: لا يوجد ترفيع بعدها (أعلى درجة)</span>
                            </li>
                        </ul>
                    </div>
                </div>

                {{-- ملاحظات عامة --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2 text-gray-800">
                            ملاحظات عامة
                        </h3>
                        <ul class="space-y-2 text-sm text-gray-700">
                            <li class="flex items-start">
                                <svg class="w-5 h-5 text-blue-500 ml-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                </svg>
                                <span>العلاوة السنوية تُمنح في 1/1 من كل عام</span>
                            </li>
                            <li class="flex items-start">
                                <svg class="w-5 h-5 text-blue-500 ml-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                </svg>
                                <span>الرواتب المعروضة هي الراتب الاسمي فقط</span>
                            </li>
                            <li class="flex items-start">
                                <svg class="w-5 h-5 text-blue-500 ml-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                </svg>
                                <span>كل درجة تحتوي على 11 مرحلة وظيفية</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
