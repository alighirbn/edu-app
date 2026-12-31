<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            الأوامر الإدارية
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- العنوان + زر العودة --}}
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-bold text-gray-800">
                    {{ $order->title }}
                </h2>

                <a href="{{ route('hr.administrative-orders.index') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-gray-700 active:bg-gray-800 focus:outline-none focus:ring ring-gray-300 transition">
                    <i class="fas fa-arrow-right ml-2"></i>
                    العودة للقائمة
                </a>
            </div>

            {{-- بانر علوي بنفس ستايل الاستحقاق --}}
            <div
                class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    معلومات عامة عن الأمر الإداري
                </h3>
                <div class="flex flex-wrap items-center gap-3 text-sm text-gray-700">
                    {{-- النوع --}}
                    <div class="flex items-center">
                        <span class="text-gray-600 ml-1">النوع:</span>
                        @if ($order->order_type === 'allowance')
                            <span
                                class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                علاوات
                            </span>
                        @else
                            <span
                                class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                ترفيعات
                            </span>
                        @endif
                    </div>

                    {{-- الحالة --}}
                    <div class="flex items-center">
                        <span class="text-gray-600 ml-1">الحالة:</span>
                        @if ($order->isDraft())
                            <span
                                class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-200 text-gray-800">
                                مسودة
                            </span>
                        @elseif($order->isPending())
                            <span
                                class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                معلق (في الصادرة)
                            </span>
                        @elseif($order->isIssued())
                            <span
                                class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                صادر
                            </span>
                        @else
                            <span
                                class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                منفذ
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center">
                        <span class="text-gray-600 ml-1">عدد الموظفين:</span>
                        <span class="font-bold text-gray-800">{{ $order->employee_count }}</span>
                    </div>
                </div>
            </div>

            {{-- الصف الأول: معلومات الأمر + مراحل الترفيع (إن وجدت) + الإجراءات --}}
            <div class="grid grid-cols-1 md:grid-cols-{{ $order->order_type === 'promotion' ? '3' : '2' }} gap-6 mb-6">
                {{-- معلومات الأمر --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            📋 معلومات الأمر
                        </h3>

                        <div class="space-y-3 text-sm">
                            {{-- النوع --}}
                            <div class="flex justify-between">
                                <span class="text-gray-600">النوع:</span>
                                <div>
                                    @if ($order->order_type === 'allowance')
                                        <span
                                            class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                            علاوات
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                            ترفيعات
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
                                        @elseif($order->isPendingProtocol() || $order->isPending()) bg-yellow-100 text-yellow-800
                                        @elseif($order->hasProtocol() && !$order->isIssued()) bg-blue-100 text-blue-800
                                        @elseif($order->isIssued()) bg-indigo-100 text-indigo-800
                                        @else bg-green-100 text-green-800
                                        @endif">
                                        {{ $order->current_stage }}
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
                                    <span
                                        class="font-bold text-gray-800">{{ $order->administrative_order_number }}</span>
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

                            @if ($order->isExecuted())
                                <div class="flex justify-between">
                                    <span class="text-gray-600">تم التنفيذ لعدد:</span>
                                    <span class="font-bold text-green-700">{{ $order->executed_count }} موظف</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- مراحل الترفيع (للترفيعات فقط) --}}
                @if ($order->order_type === 'promotion')
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                                📊 مراحل الترفيع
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
                @endif

                {{-- الإجراءات المتاحة --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            ⚡ الإجراءات المتاحة
                        </h3>

                        <div class="grid grid-cols-1 gap-3 text-sm">

                            @php
                                $btn = 'flex items-center justify-center px-4 py-3 text-white rounded-md font-semibold transition';
                                $secondary = 'flex items-center justify-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-800 border border-gray-300 rounded-md font-semibold transition';
                            @endphp

                            @if ($order->order_type === 'promotion')
                                {{-- ========== الترفيع: المحضر ← القرار ← الأمر الإداري ==========
                                     كل مرحلة: طباعة وثيقتها + زر يطلب عدد وتاريخها وينقل للمرحلة الجاية.
                                     طباعات المراحل السابقة تبقى بأزرار ثانوية. --}}
                                @if ($order->isDraft())
                                    {{-- 1. المحضر: إدخال عدد وتاريخ المحضر = إنشاء القرار --}}
                                    <a href="{{ route('hr.administrative-orders.print-protocol', $order->id) }}" target="_blank"
                                        class="{{ $btn }} bg-blue-600 hover:bg-blue-700">
                                        طباعة المحضر
                                    </a>
                                    <a href="{{ route('hr.administrative-orders.create-protocol-form', $order->id) }}"
                                        class="{{ $btn }} bg-green-600 hover:bg-green-700">
                                        إنشاء قرار
                                    </a>
                                @elseif ($order->hasProtocol() && !$order->hasDecision())
                                    {{-- 2. القرار: إدخال عدد وتاريخ القرار = إنشاء الأمر الإداري --}}
                                    <a href="{{ route('hr.administrative-orders.print-decision', $order->id) }}" target="_blank"
                                        class="{{ $btn }} bg-blue-600 hover:bg-blue-700">
                                        طباعة القرار
                                    </a>
                                    <a href="{{ route('hr.administrative-orders.issue-decision-form', $order->id) }}"
                                        class="{{ $btn }} bg-green-600 hover:bg-green-700">
                                        إنشاء الأمر الإداري
                                    </a>
                                @else
                                    {{-- 3. الأمر الإداري: طباعته، وإصداره (عدد وتاريخ الأمر) إذا بعده ما صادر --}}
                                    <a href="{{ route('hr.administrative-orders.print', $order->id) }}" target="_blank"
                                        class="{{ $btn }} bg-blue-600 hover:bg-blue-700">
                                        طباعة الأمر الإداري
                                    </a>
                                    @if ($order->hasDecision() && !$order->isIssued() && !$order->isExecuted())
                                        <a href="{{ route('hr.administrative-orders.issue-administrative-order-form', $order->id) }}"
                                            class="{{ $btn }} bg-green-600 hover:bg-green-700">
                                            إصدار الأمر الإداري
                                        </a>
                                    @endif
                                @endif

                                {{-- طباعات المراحل السابقة --}}
                                @if ($order->hasProtocol())
                                    <div class="grid grid-cols-2 gap-2">
                                        <a href="{{ route('hr.administrative-orders.print-protocol', $order->id) }}" target="_blank"
                                            class="{{ $secondary }}">
                                            طباعة المحضر
                                        </a>
                                        @if ($order->hasDecision())
                                            <a href="{{ route('hr.administrative-orders.print-decision', $order->id) }}" target="_blank"
                                                class="{{ $secondary }}">
                                                طباعة القرار
                                            </a>
                                        @endif
                                    </div>
                                @endif

                            @else
                                {{-- ========== مراحل العلاوات (مبسط) ========== --}}
                                <a href="{{ route('hr.administrative-orders.print', $order->id) }}" target="_blank"
                                    class="{{ $btn }} bg-blue-600 hover:bg-blue-700">
                                    طباعة الأمر الإداري
                                </a>
                                {{-- إصدار الأمر مباشرة (pending = أوامر قديمة على المسار السابق) --}}
                                @if ($order->isDraft() || $order->isPending())
                                    <a href="{{ route('hr.administrative-orders.issue-form', $order->id) }}"
                                        class="flex items-center justify-center px-4 py-3 bg-sky-600 hover:bg-sky-700 text-white rounded-md font-semibold transition">
                                        <i class="fas fa-stamp ml-2"></i>
                                        إصدار الأمر الإداري
                                    </a>
                                @endif
                            @endif

                            {{-- تنفيذ الأمر (مشترك بين النوعين) --}}
                            @if ($order->isIssued())
                                <a href="{{ route('hr.administrative-orders.execute-form', $order->id) }}"
                                    class="flex items-center justify-center px-4 py-3 bg-green-600 hover:bg-green-700 text-white rounded-md font-semibold transition">
                                    <i class="fas fa-check-circle ml-2"></i>
                                    تنفيذ الأمر
                                </a>
                            @endif

                            {{-- حذف (المسودات فقط) --}}
                            @if ($order->isDraft())
                                <form action="{{ route('hr.administrative-orders.destroy', $order->id) }}"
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
                <div class="px-6 py-4 border-b bg-gray-800">
                    <h5 class="text-white font-semibold">قائمة الموظفين المستحقين</h5>
                </div>
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm table">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">ت</th>
                                    <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">الاسم
                                        الكامل</th>
                                    <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">رقم
                                        الموظف</th>
                                    <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">الدائرة
                                    </th>
                                    <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">الحالة
                                        الحالية</th>
                                    <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">الحالة
                                        الجديدة</th>
                                    <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">الراتب
                                        القديم</th>
                                    <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">الراتب
                                        الجديد</th>
                                    <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                        الزيادة</th>
                                    <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">تاريخ
                                        الاستحقاق</th>
                                    <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">الحالة
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($details as $index => $detail)
                                    <tr>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            {{ ($details->currentPage() - 1) * $details->perPage() + $index + 1 }}
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            <span class="font-semibold text-gray-800">
                                                {{ $detail->employee->full_name }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            {{ $detail->employee->job_number }}
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            {{ $detail->employee->facility->name ?? '-' }}
                                        </td>

                                        {{-- الحالة الحالية --}}
                                        <td class="px-3 py-2 whitespace-nowrap text-xs">
                                            @if ($order->order_type === 'allowance')
                                                مرحلة {{ $detail->from_career_stage }}
                                            @else
                                                درجة {{ $detail->from_job_grade }} / مرحلة
                                                {{ $detail->from_career_stage }}
                                            @endif
                                        </td>

                                        {{-- الحالة الجديدة --}}
                                        <td class="px-3 py-2 whitespace-nowrap text-xs">
                                            @if ($order->order_type === 'allowance')
                                                <span class="font-semibold text-green-700">
                                                    مرحلة {{ $detail->to_career_stage }}
                                                </span>
                                            @else
                                                <span class="font-semibold text-green-700">
                                                    درجة {{ $detail->to_job_grade }} / مرحلة
                                                    {{ $detail->to_career_stage }}
                                                </span>
                                            @endif
                                        </td>

                                        {{-- رواتب --}}
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            {{ number_format($detail->old_salary, 0) }}
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            <span class="font-semibold">
                                                {{ number_format($detail->new_salary, 0) }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap text-green-700">
                                            <span class="font-semibold">
                                                +{{ number_format($detail->salary_difference, 0) }}
                                            </span>
                                        </td>

                                        {{-- تاريخ الاستحقاق --}}
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            {{ $detail->eligibility_date ? $detail->eligibility_date->format('Y-m-d') : '-' }}
                                        </td>

                                        {{-- حالة السطر --}}
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            @if ($detail->isExecuted())
                                                <span
                                                    class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                    منفذ
                                                </span>
                                            @elseif($detail->isCancelled())
                                                <span
                                                    class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                                    ملغي
                                                </span>
                                            @else
                                                <span
                                                    class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-200 text-gray-800">
                                                    معلق
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-gray-50">
                                <tr>
                                    <th colspan="6" class="px-3 py-2 text-right text-xs font-medium text-gray-700">
                                        المجموع (الصفحة الحالية):
                                    </th>
                                    <th class="px-3 py-2 text-sm font-semibold text-gray-800">
                                        {{ number_format($details->sum('old_salary'), 0) }}
                                    </th>
                                    <th class="px-3 py-2 text-sm font-semibold text-gray-800">
                                        {{ number_format($details->sum('new_salary'), 0) }}
                                    </th>
                                    <th class="px-3 py-2 text-sm font-semibold text-green-700">
                                        +{{ number_format($details->sum('salary_difference'), 0) }}
                                    </th>
                                    <th colspan="2"></th>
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

            {{-- تفاصيل التنفيذ إن وجدت --}}
            @if (session('execution_details'))
                @php $details = session('execution_details'); @endphp
                <div class="mt-6 bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="px-6 py-4 border-b bg-sky-50">
                        <h5 class="font-semibold text-sky-800 flex items-center">
                            <i class="fas fa-info-circle ml-2"></i>
                            نتائج التنفيذ
                        </h5>
                    </div>
                    <div class="p-6 space-y-4">
                        {{-- ملخص التنفيذ --}}
                        <div class="p-4 bg-blue-50 border border-blue-200 rounded-md">
                            <h6 class="font-semibold text-blue-800 mb-2">ملخص التنفيذ:</h6>
                            <ul class="list-disc list-inside text-sm text-gray-700">
                                <li>
                                    تم التنفيذ بنجاح:
                                    <span class="font-bold text-green-700">{{ $details['executed'] }}</span>
                                    موظف
                                </li>
                                @if ($details['failed'] > 0)
                                    <li class="text-red-700">
                                        فشل التنفيذ:
                                        <span class="font-bold">{{ $details['failed'] }}</span>
                                        موظف
                                    </li>
                                @endif
                            </ul>
                        </div>

                        {{-- الأخطاء --}}
                        @if (!empty($details['errors']))
                            <div class="p-4 bg-red-50 border border-red-200 rounded-md">
                                <h6 class="font-semibold text-red-800 mb-2">الأخطاء:</h6>
                                <ul class="list-disc list-inside text-sm text-red-700">
                                    @foreach ($details['errors'] as $error)
                                        <li>
                                            {{ $error['employee_name'] }}: {{ $error['error'] }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

        </div>
    </div>

    {{-- DataTables معطلة - نستخدم Laravel Pagination --}}
    {{--
    <script>
        $(document).ready(function() {
            $('.table').DataTable({
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/ar.json'
                },
                pageLength: 25,
                order: [
                    [0, 'asc']
                ]
            });
        });
    </script>
    --}}

</x-app-layout>
