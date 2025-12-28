<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            السلم الوظيفي - سلم رواتب موظفي الدولة 2025
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">
 <div class="flex gap-2 p-6 mb-6 ">
                <x-hr-dashboard-button class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition" />

            </div>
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

            {{-- قواعد الحد الأعلى للترفيع حسب الشهادة --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mt-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2 text-gray-800 flex items-center">
                        <svg class="w-6 h-6 ml-2 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        الحد الأعلى للترفيع حسب الشهادة والوصف الوظيفي
                    </h3>

                    <div class="overflow-x-auto">
                        <table class="min-w-full border-collapse border border-gray-300 text-sm">
                            <thead>
                                <tr class="bg-gradient-to-r from-emerald-600 to-teal-600 text-white">
                                    <th class="border border-gray-300 px-4 py-3 text-center">الشهادة</th>
                                    <th class="border border-gray-300 px-4 py-3 text-center">مطابقة الوصف الوظيفي</th>
                                    <th class="border border-gray-300 px-4 py-3 text-center">الحد الأعلى للترفيع</th>
                                    <th class="border border-gray-300 px-4 py-3 text-center">آلية العلاوات بعد الحد الأعلى</th>
                                </tr>
                            </thead>
                            <tbody>
                                {{-- الماجستير والدكتوراه --}}
                                <tr class="bg-yellow-50 hover:bg-yellow-100 transition">
                                    <td class="border border-gray-300 px-4 py-3 font-semibold text-yellow-800">
                                        <span class="inline-flex items-center">
                                            <svg class="w-5 h-5 ml-1" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M10.394 2.08a1 1 0 00-.788 0l-7 3a1 1 0 000 1.84L5.25 8.051a.999.999 0 01.356-.257l4-1.714a1 1 0 11.788 1.838L7.667 9.088l1.94.831a1 1 0 00.787 0l7-3a1 1 0 000-1.838l-7-3zM3.31 9.397L5 10.12v4.102a8.969 8.969 0 00-1.05-.174 1 1 0 01-.89-.89 11.115 11.115 0 01.25-3.762zM9.3 16.573A9.026 9.026 0 007 14.935v-3.957l1.818.78a3 3 0 002.364 0l5.508-2.361a11.026 11.026 0 01.25 3.762 1 1 0 01-.89.89 8.968 8.968 0 00-5.35 2.524 1 1 0 01-1.4 0zM6 18a1 1 0 001-1v-2.065a8.935 8.935 0 00-2-.712V17a1 1 0 001 1z"/>
                                            </svg>
                                            ماجستير / دكتوراه
                                        </span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-3 text-center text-gray-500">-</td>
                                    <td class="border border-gray-300 px-4 py-3 text-center">
                                        <span class="px-3 py-1 rounded-full bg-green-100 text-green-800 font-semibold">القاعدة العامة</span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-3 text-center text-gray-600">القاعدة العامة</td>
                                </tr>

                                {{-- البكالوريوس والدبلوم العالي - مطابق --}}
                                <tr class="bg-blue-50 hover:bg-blue-100 transition">
                                    <td class="border border-gray-300 px-4 py-3 font-semibold text-blue-800" rowspan="2">
                                        <span class="inline-flex items-center">
                                            <svg class="w-5 h-5 ml-1" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M10.394 2.08a1 1 0 00-.788 0l-7 3a1 1 0 000 1.84L5.25 8.051a.999.999 0 01.356-.257l4-1.714a1 1 0 11.788 1.838L7.667 9.088l1.94.831a1 1 0 00.787 0l7-3a1 1 0 000-1.838l-7-3z"/>
                                            </svg>
                                            بكالوريوس / دبلوم عالي
                                        </span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-3 text-center">
                                        <span class="px-2 py-1 rounded bg-green-100 text-green-700 text-xs font-medium">مطابق</span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-3 text-center">
                                        <span class="px-3 py-1 rounded-full bg-green-100 text-green-800 font-semibold">القاعدة العامة</span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-3 text-center text-gray-600">القاعدة العامة</td>
                                </tr>
                                {{-- البكالوريوس والدبلوم العالي - غير مطابق --}}
                                <tr class="bg-blue-50 hover:bg-blue-100 transition">
                                    <td class="border border-gray-300 px-4 py-3 text-center">
                                        <span class="px-2 py-1 rounded bg-red-100 text-red-700 text-xs font-medium">غير مطابق</span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-3 text-center">
                                        <span class="px-3 py-1 rounded-full bg-orange-100 text-orange-800 font-semibold">الدرجة الرابعة</span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-3 text-xs text-gray-600">
                                        م11 ← علاوة د3 ← م11 ← علاوة د2 ← م11 ← علاوة د1 (بلا نهاية)
                                    </td>
                                </tr>

                                {{-- الدبلوم - مطابق --}}
                                <tr class="bg-purple-50 hover:bg-purple-100 transition">
                                    <td class="border border-gray-300 px-4 py-3 font-semibold text-purple-800" rowspan="2">
                                        <span class="inline-flex items-center">
                                            <svg class="w-5 h-5 ml-1" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h8a2 2 0 012 2v12a1 1 0 110 2h-3a1 1 0 01-1-1v-2a1 1 0 00-1-1H9a1 1 0 00-1 1v2a1 1 0 01-1 1H4a1 1 0 110-2V4zm3 1h2v2H7V5zm2 4H7v2h2V9zm2-4h2v2h-2V5zm2 4h-2v2h2V9z" clip-rule="evenodd"/>
                                            </svg>
                                            دبلوم
                                        </span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-3 text-center">
                                        <span class="px-2 py-1 rounded bg-green-100 text-green-700 text-xs font-medium">مطابق</span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-3 text-center">
                                        <div class="space-y-1">
                                            <div><span class="px-2 py-0.5 rounded bg-orange-100 text-orange-800 text-xs font-medium">د4</span> <span class="text-xs text-gray-500">(افتراضي)</span></div>
                                            <div><span class="px-2 py-0.5 rounded bg-yellow-100 text-yellow-800 text-xs font-medium">د3</span> <span class="text-xs text-gray-500">(خبرة 20-24 سنة)</span></div>
                                            <div><span class="px-2 py-0.5 rounded bg-green-100 text-green-800 text-xs font-medium">د2</span> <span class="text-xs text-gray-500">(خبرة 25+ سنة)</span></div>
                                        </div>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-3 text-xs text-gray-600">
                                        م11 ← علاوة الدرجة التالية ← ... ← م11 د1 (لا يتخطاها)
                                    </td>
                                </tr>
                                {{-- الدبلوم - غير مطابق --}}
                                <tr class="bg-purple-50 hover:bg-purple-100 transition">
                                    <td class="border border-gray-300 px-4 py-3 text-center">
                                        <span class="px-2 py-1 rounded bg-red-100 text-red-700 text-xs font-medium">غير مطابق</span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-3 text-center">
                                        <span class="px-3 py-1 rounded-full bg-orange-100 text-orange-800 font-semibold">الدرجة الرابعة</span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-3 text-xs text-gray-600">
                                        م11 ← علاوة د3 ← م11 ← علاوة د2 ← م11 ← علاوة د1 م11 (لا يتخطاها)
                                    </td>
                                </tr>

                                {{-- الإعدادية --}}
                                <tr class="bg-teal-50 hover:bg-teal-100 transition">
                                    <td class="border border-gray-300 px-4 py-3 font-semibold text-teal-800">
                                        <span class="inline-flex items-center">
                                            <svg class="w-5 h-5 ml-1" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M9 4.804A7.968 7.968 0 005.5 4c-1.255 0-2.443.29-3.5.804v10A7.969 7.969 0 015.5 14c1.669 0 3.218.51 4.5 1.385A7.962 7.962 0 0114.5 14c1.255 0 2.443.29 3.5.804v-10A7.968 7.968 0 0014.5 4c-1.255 0-2.443.29-3.5.804V12a1 1 0 11-2 0V4.804z"/>
                                            </svg>
                                            الإعدادية
                                        </span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-3 text-center text-gray-500">-</td>
                                    <td class="border border-gray-300 px-4 py-3 text-center">
                                        <span class="px-3 py-1 rounded-full bg-yellow-100 text-yellow-800 font-semibold">الدرجة الثالثة</span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-3 text-xs text-gray-600">
                                        م11 د3 ← علاوة د2 ← م11 د2 (لا يتخطاها)
                                    </td>
                                </tr>

                                {{-- المتوسطة فما دون --}}
                                <tr class="bg-gray-100 hover:bg-gray-200 transition">
                                    <td class="border border-gray-300 px-4 py-3 font-semibold text-gray-800">
                                        <span class="inline-flex items-center">
                                            <svg class="w-5 h-5 ml-1" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M9 4.804A7.968 7.968 0 005.5 4c-1.255 0-2.443.29-3.5.804v10A7.969 7.969 0 015.5 14c1.669 0 3.218.51 4.5 1.385A7.962 7.962 0 0114.5 14c1.255 0 2.443.29 3.5.804v-10A7.968 7.968 0 0014.5 4c-1.255 0-2.443.29-3.5.804V12a1 1 0 11-2 0V4.804z"/>
                                            </svg>
                                            المتوسطة فما دون
                                        </span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-3 text-center text-gray-500">-</td>
                                    <td class="border border-gray-300 px-4 py-3 text-center">
                                        <span class="px-3 py-1 rounded-full bg-orange-100 text-orange-800 font-semibold">الدرجة الرابعة</span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-3 text-xs text-gray-600">
                                        م11 د4 ← علاوة د3 ← م11 د3 (لا يتخطاها)
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- ملاحظة توضيحية --}}
                    <div class="mt-4 p-4 bg-amber-50 border border-amber-200 rounded-lg">
                        <h4 class="font-semibold text-amber-800 mb-2 flex items-center">
                            <svg class="w-5 h-5 ml-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                            </svg>
                            آلية العلاوات بعد الوصول للحد الأعلى:
                        </h4>
                        <ul class="text-sm text-amber-700 space-y-1 list-disc list-inside mr-4">
                            <li>يستمر الموظف بأخذ العلاوات حتى يصل للمرحلة 11 من درجته</li>
                            <li>ثم يأخذ مقدار علاوة الدرجة التالية (الأعلى) حتى المرحلة 11</li>
                            <li>يستمر بهذه الآلية حسب الحد المسموح لكل شهادة</li>
                            <li><strong>العلاوات تبقى وفق القاعدة العامة إلا إذا وصل للحد الأعلى</strong></li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- معلومات إضافية --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                {{-- قواعد الترفيع --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2 text-gray-800">
                            قواعد الترفيع (القاعدة العامة)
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
