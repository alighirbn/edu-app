<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            @if ($order->placement_type === 'higher_only')
                تفاصيل أمر لجنة الشهادات العليا
            @else
                تفاصيل أمر لجنة الشهادات الأولية
            @endif
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">

            {{-- العنوان + زر العودة --}}
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-bold text-gray-800 flex items-center">
                    @if ($order->placement_type === 'higher_only')
                        <i class="fas fa-graduation-cap ml-2 text-indigo-600"></i>
                        <span>لجنة الشهادات العليا</span>
                    @else
                        <i class="fas fa-university ml-2 text-purple-600"></i>
                        <span>لجنة الشهادات الأولية</span>
                    @endif
                    @if ($order->administrative_order_number)
                        <span class="text-gray-600 mr-2">- رقم: {{ $order->administrative_order_number }}</span>
                    @endif
                </h2>

                <a href="{{ route('hr.academic-placement.index') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-gray-700 active:bg-gray-800 focus:outline-none focus:ring ring-gray-300 transition">
                    <i class="fas fa-arrow-right ml-2"></i>
                    العودة للقائمة
                </a>
            </div>

            {{-- إشعارات --}}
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

            {{-- بانر علوي --}}
            <div class="bg-gradient-to-r from-{{ $order->placement_type === 'higher_only' ? 'indigo' : 'purple' }}-50 to-blue-50 border-l-4 border-{{ $order->placement_type === 'higher_only' ? 'indigo' : 'purple' }}-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-{{ $order->placement_type === 'higher_only' ? 'indigo' : 'purple' }}-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    معلومات عامة عن الأمر
                </h3>
                <div class="flex flex-wrap items-center gap-3 text-sm text-gray-700">
                    {{-- نوع اللجنة --}}
                    <div class="flex items-center">
                        <span class="text-gray-600 ml-1">نوع اللجنة:</span>
                        @if ($order->placement_type === 'higher_only')
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800">
                                <i class="fas fa-graduation-cap ml-1"></i>
                                الشهادات العليا
                            </span>
                        @else
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">
                                <i class="fas fa-university ml-1"></i>
                                الشهادات الأولية
                            </span>
                        @endif
                    </div>

                    {{-- الحالة --}}
                    <div class="flex items-center">
                        <span class="text-gray-600 ml-1">الحالة:</span>
                        @if ($order->isDraft())
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-200 text-gray-800">
                                مسودة
                            </span>
                        @elseif($order->isExecuted())
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                منفذ
                            </span>
                        @elseif($order->isIssued())
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800">
                                صادر
                            </span>
                        @else
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                قيد الإجراء
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center">
                        <span class="text-gray-600 ml-1">عدد الموظفين:</span>
                        <span class="font-bold text-gray-800">{{ $order->employee_count }}</span>
                    </div>
                </div>
            </div>

            {{-- الصف الأول: معلومات الأمر + مراحل الأمر + الإجراءات --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                {{-- معلومات الأمر --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            📋 معلومات الأمر
                        </h3>

                        <div class="space-y-3 text-sm">
                            {{-- نوع الاحتساب --}}
                            <div class="flex justify-between">
                                <span class="text-gray-600">نوع الاحتساب:</span>
                                <div>
                                    @if ($order->placement_type === 'all')
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">
                                            جميع الشهادات
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800">
                                            شهادات عليا فقط
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- الحالة --}}
                            <div class="flex justify-between">
                                <span class="text-gray-600">الحالة:</span>
                                <div>
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold
                                        @if($order->isDraft()) bg-gray-200 text-gray-800
                                        @elseif($order->isPendingProtocol()) bg-yellow-100 text-yellow-800
                                        @elseif($order->hasProtocol() && !$order->isIssued()) bg-blue-100 text-blue-800
                                        @elseif($order->isIssued()) bg-indigo-100 text-indigo-800
                                        @else bg-green-100 text-green-800
                                        @endif">
                                        @if($order->isDraft()) مسودة
                                        @elseif($order->isPendingProtocol()) بانتظار المحضر
                                        @elseif($order->status == 'protocol') محضر
                                        @elseif($order->status == 'pending_decision') بانتظار القرار
                                        @elseif($order->status == 'decision') قرار
                                        @elseif($order->status == 'pending_order') بانتظار الأمر الإداري
                                        @elseif($order->isIssued()) صادر
                                        @else منفذ
                                        @endif
                                    </span>
                                </div>
                            </div>

                            {{-- تواريخ --}}
                            <div class="flex justify-between">
                                <span class="text-gray-600">تاريخ الإنشاء:</span>
                                <span class="font-medium">{{ $order->created_date->format('Y-m-d') }}</span>
                            </div>

                            @if ($order->administrative_order_number)
                                <div class="flex justify-between">
                                    <span class="text-gray-600">رقم الأمر:</span>
                                    <span class="font-bold text-gray-800">{{ $order->administrative_order_number }}</span>
                                </div>
                            @endif

                            @if ($order->administrative_order_date)
                                <div class="flex justify-between">
                                    <span class="text-gray-600">تاريخ الأمر:</span>
                                    <span class="font-medium">{{ $order->administrative_order_date->format('Y-m-d') }}</span>
                                </div>
                            @endif

                            @if ($order->execution_date)
                                <div class="flex justify-between">
                                    <span class="text-gray-600">تاريخ التنفيذ:</span>
                                    <span class="font-medium">{{ $order->execution_date->format('Y-m-d') }}</span>
                                </div>
                            @endif

                            <div class="flex justify-between">
                                <span class="text-gray-600">عدد الموظفين:</span>
                                <span class="font-bold text-gray-800">{{ $order->employee_count }} موظف</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- مراحل الأمر --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            📊 مراحل الأمر
                        </h3>

                        <div class="space-y-4">
                            {{-- المحضر --}}
                            <div class="flex items-start">
                                <div class="flex-shrink-0 ml-3">
                                    @if($order->protocol_number)
                                        <i class="fas fa-check-circle text-green-500 text-xl"></i>
                                    @else
                                        <i class="fas fa-circle text-gray-300 text-xl"></i>
                                    @endif
                                </div>
                                <div class="flex-grow">
                                    <h4 class="text-sm font-semibold text-gray-800">المحضر</h4>
                                    @if($order->protocol_number)
                                        <p class="text-xs text-gray-600 mt-1">
                                            رقم: {{ $order->protocol_number }}<br>
                                            تاريخ: {{ $order->protocol_date?->format('Y-m-d') }}
                                        </p>
                                    @else
                                        <p class="text-xs text-gray-400 mt-1">لم يتم الإنشاء بعد</p>
                                    @endif
                                </div>
                            </div>

                            {{-- القرار --}}
                            <div class="flex items-start">
                                <div class="flex-shrink-0 ml-3">
                                    @if($order->decision_number)
                                        <i class="fas fa-check-circle text-green-500 text-xl"></i>
                                    @else
                                        <i class="fas fa-circle text-gray-300 text-xl"></i>
                                    @endif
                                </div>
                                <div class="flex-grow">
                                    <h4 class="text-sm font-semibold text-gray-800">القرار</h4>
                                    @if($order->decision_number)
                                        <p class="text-xs text-gray-600 mt-1">
                                            رقم: {{ $order->decision_number }}<br>
                                            تاريخ: {{ $order->decision_date?->format('Y-m-d') }}
                                        </p>
                                    @else
                                        <p class="text-xs text-gray-400 mt-1">لم يتم الإصدار بعد</p>
                                    @endif
                                </div>
                            </div>

                            {{-- الأمر الإداري --}}
                            <div class="flex items-start">
                                <div class="flex-shrink-0 ml-3">
                                    @if($order->administrative_order_number)
                                        <i class="fas fa-check-circle text-green-500 text-xl"></i>
                                    @else
                                        <i class="fas fa-circle text-gray-300 text-xl"></i>
                                    @endif
                                </div>
                                <div class="flex-grow">
                                    <h4 class="text-sm font-semibold text-gray-800">الأمر الإداري</h4>
                                    @if($order->administrative_order_number)
                                        <p class="text-xs text-gray-600 mt-1">
                                            رقم: {{ $order->administrative_order_number }}<br>
                                            تاريخ: {{ $order->administrative_order_date?->format('Y-m-d') }}
                                        </p>
                                    @else
                                        <p class="text-xs text-gray-400 mt-1">لم يتم الإصدار بعد</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- الإجراءات المتاحة --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            ⚡ الإجراءات المتاحة
                        </h3>

                        <div class="grid grid-cols-1 gap-3 text-sm">

                            {{-- طباعة القائمة --}}
                            <a href="{{ route('hr.academic-placement.print', $order->id) }}" target="_blank"
                                class="flex items-center justify-center px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-md font-semibold transition">
                                <i class="fas fa-print ml-2"></i>
                                طباعة القائمة
                            </a>

                            {{-- 1. إرسال للمحضر --}}
                            @if ($order->isDraft())
                                <form method="POST" action="{{ route('hr.academic-placement.send-to-protocol', $order->id) }}">
                                    @csrf
                                    <button type="submit"
                                        class="w-full flex items-center justify-center px-4 py-3 bg-yellow-500 hover:bg-yellow-600 text-white rounded-md font-semibold transition">
                                        <i class="fas fa-paper-plane ml-2"></i>
                                        إرسال للمحضر
                                    </button>
                                </form>
                            @endif

                            {{-- 2. إنشاء المحضر --}}
                            @if ($order->isPendingProtocol() || $order->isDraft())
                                <a href="{{ route('hr.academic-placement.create-protocol-form', $order->id) }}"
                                    class="flex items-center justify-center px-4 py-3 bg-blue-500 hover:bg-blue-600 text-white rounded-md font-semibold transition">
                                    <i class="fas fa-file-alt ml-2"></i>
                                    إنشاء المحضر
                                </a>
                            @endif

                            {{-- 3. إرسال للقرار --}}
                            @if ($order->hasProtocol() && !$order->hasDecision() && !$order->isDraft())
                                <form method="POST" action="{{ route('hr.academic-placement.send-to-decision', $order->id) }}">
                                    @csrf
                                    <button type="submit"
                                        class="w-full flex items-center justify-center px-4 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-md font-semibold transition">
                                        <i class="fas fa-paper-plane ml-2"></i>
                                        إرسال للقرار
                                    </button>
                                </form>
                            @endif

                            {{-- 4. إصدار القرار --}}
                            @if ($order->hasProtocol() && !$order->hasDecision())
                                <a href="{{ route('hr.academic-placement.issue-decision-form', $order->id) }}"
                                    class="flex items-center justify-center px-4 py-3 bg-purple-600 hover:bg-purple-700 text-white rounded-md font-semibold transition">
                                    <i class="fas fa-gavel ml-2"></i>
                                    إصدار القرار
                                </a>
                            @endif

                            {{-- 5. إرسال للأمر الإداري --}}
                            @if ($order->hasDecision() && !$order->isIssued() && !$order->isExecuted())
                                <form method="POST" action="{{ route('hr.academic-placement.send-to-administrative-order', $order->id) }}">
                                    @csrf
                                    <button type="submit"
                                        class="w-full flex items-center justify-center px-4 py-3 bg-pink-500 hover:bg-pink-600 text-white rounded-md font-semibold transition">
                                        <i class="fas fa-paper-plane ml-2"></i>
                                        إرسال للأمر الإداري
                                    </button>
                                </form>
                            @endif

                            {{-- 6. إصدار الأمر الإداري --}}
                            @if ($order->hasDecision() && !$order->isIssued() && !$order->isExecuted())
                                <a href="{{ route('hr.academic-placement.issue-administrative-order-form', $order->id) }}"
                                    class="flex items-center justify-center px-4 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md font-semibold transition">
                                    <i class="fas fa-stamp ml-2"></i>
                                    إصدار الأمر الإداري
                                </a>
                            @endif

                            {{-- 7. تنفيذ الأمر --}}
                            @if ($order->isIssued())
                                <a href="{{ route('hr.academic-placement.execute-form', $order->id) }}"
                                    class="flex items-center justify-center px-4 py-3 bg-green-600 hover:bg-green-700 text-white rounded-md font-semibold transition">
                                    <i class="fas fa-check-circle ml-2"></i>
                                    تنفيذ الأمر
                                </a>
                            @endif

                            {{-- حذف (المسودات فقط) --}}
                            @if ($order->isDraft())
                                <form action="{{ route('hr.academic-placement.destroy', $order->id) }}"
                                    method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا الأمر؟')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="w-full flex items-center justify-center px-4 py-3 bg-red-600 hover:bg-red-700 text-white rounded-md font-semibold transition">
                                        <i class="fas fa-trash ml-2"></i>
                                        حذف الأمر
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- قائمة الموظفين --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="px-6 py-4 border-b bg-purple-800">
                    <h5 class="text-white font-semibold">قائمة الموظفين</h5>
                </div>
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-xs">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">ت</th>
                                    <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">الاسم الكامل</th>
                                    <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">رقم الموظف</th>
                                    <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">الدائرة</th>
                                    <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">الدرجة القديمة</th>
                                    <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">المرحلة القديمة</th>
                                    <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">العنوان الوظيفي القديم</th>
                                    <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">الدرجة الجديدة</th>
                                    <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">المرحلة الجديدة</th>
                                    <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">العنوان الوظيفي الجديد</th>
                                    <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">الشهادة الجديدة</th>
                                    <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">تاريخ التخرج</th>
                                    <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">الراتب القديم</th>
                                    <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">الراتب الجديد</th>
                                    <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">الزيادة</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($details as $index => $detail)
                                    <tr>
                                        <td class="px-2 py-2 whitespace-nowrap text-xs">
                                            {{ ($details->currentPage() - 1) * $details->perPage() + $index + 1 }}
                                        </td>
                                        <td class="px-2 py-2 text-xs">
                                            <span class="font-semibold text-gray-800">
                                                {{ $detail->employee->full_name }}
                                            </span>
                                        </td>
                                        <td class="px-2 py-2 whitespace-nowrap text-xs">
                                            {{ $detail->employee->job_number }}
                                        </td>
                                        <td class="px-2 py-2 text-xs">
                                            {{ $detail->employee->facility->name ?? '-' }}
                                        </td>

                                        {{-- الدرجة القديمة --}}
                                        <td class="px-2 py-2 whitespace-nowrap text-xs">
                                            {{ $detail->from_job_grade }}
                                        </td>

                                        {{-- المرحلة القديمة --}}
                                        <td class="px-2 py-2 whitespace-nowrap text-xs">
                                            {{ $detail->from_career_stage }}
                                        </td>

                                        {{-- العنوان الوظيفي القديم --}}
                                        <td class="px-2 py-2 text-xs">
                                            {{ $detail->fromJobTitle->job_title ?? '-' }}
                                        </td>

                                        {{-- الدرجة الجديدة --}}
                                        <td class="px-2 py-2 whitespace-nowrap text-xs">
                                            <span class="font-semibold text-green-700">
                                                {{ $detail->to_job_grade }}
                                            </span>
                                        </td>

                                        {{-- المرحلة الجديدة --}}
                                        <td class="px-2 py-2 whitespace-nowrap text-xs">
                                            <span class="font-semibold text-green-700">
                                                {{ $detail->to_career_stage }}
                                            </span>
                                        </td>

                                        {{-- العنوان الوظيفي الجديد --}}
                                        <td class="px-2 py-2 text-xs">
                                            <span class="font-semibold text-green-700">
                                                {{ $detail->toJobTitle->job_title ?? '-' }}
                                            </span>
                                        </td>

                                        {{-- الشهادة الجديدة --}}
                                        <td class="px-2 py-2 text-xs">
                                            {{ $detail->academicAchievement->academic_achievement ?? '-' }}
                                        </td>

                                        {{-- تاريخ التخرج --}}
                                        <td class="px-2 py-2 whitespace-nowrap text-xs">
                                            {{ $detail->graduation_date ? $detail->graduation_date->format('Y-m-d') : '-' }}
                                        </td>

                                        {{-- رواتب --}}
                                        <td class="px-2 py-2 whitespace-nowrap text-xs">
                                            {{ number_format($detail->old_salary, 0) }}
                                        </td>
                                        <td class="px-2 py-2 whitespace-nowrap text-xs">
                                            <span class="font-semibold">
                                                {{ number_format($detail->new_salary, 0) }}
                                            </span>
                                        </td>
                                        <td class="px-2 py-2 whitespace-nowrap text-xs text-green-700">
                                            <span class="font-semibold">
                                                +{{ number_format($detail->new_salary - $detail->old_salary, 0) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-gray-50">
                                <tr>
                                    <th colspan="12" class="px-2 py-2 text-right text-xs font-medium text-gray-700">
                                        المجموع (الصفحة الحالية):
                                    </th>
                                    <th class="px-2 py-2 text-xs font-semibold text-gray-800">
                                        {{ number_format($details->sum('old_salary'), 0) }}
                                    </th>
                                    <th class="px-2 py-2 text-xs font-semibold text-gray-800">
                                        {{ number_format($details->sum('new_salary'), 0) }}
                                    </th>
                                    <th class="px-2 py-2 text-xs font-semibold text-green-700">
                                        +{{ number_format($details->sum('new_salary') - $details->sum('old_salary'), 0) }}
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    {{-- Pagination Links --}}
                    <div class="mt-4">
                        {{ $details->links() }}
                    </div>
                </div>
            </div>

        </div>
    </div>

</x-app-layout>
