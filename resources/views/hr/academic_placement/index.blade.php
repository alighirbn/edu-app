<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            لجان احتساب الشهادات
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="flex gap-2 p-6 mb-6">
                <x-hr-dashboard-button class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition" />
            </div>

            {{-- إشعارات النجاح والخطأ --}}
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

            {{-- البانر العلوي --}}
            <div class="bg-gradient-to-r from-purple-50 to-blue-50 border-l-4 border-purple-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                    </svg>
                    لجان احتساب الشهادات
                </h3>
                <p class="text-sm text-gray-700 mb-3">
                    من هذه الشاشة يمكنك إدارة أوامر احتساب الشهادات الأكاديمية للموظفين. يتم احتساب الموظفين للدرجة والمرحلة المناسبة حسب شهادتهم الجديدة.
                </p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                    <div class="flex items-start">
                        <span class="inline-block w-2 h-2 bg-indigo-500 rounded-full mt-1.5 ml-2"></span>
                        <span><strong class="text-indigo-700">لجنة احتساب الشهادات العليا:</strong> الماجستير والدكتوراه</span>
                    </div>
                    <div class="flex items-start">
                        <span class="inline-block w-2 h-2 bg-purple-500 rounded-full mt-1.5 ml-2"></span>
                        <span><strong class="text-purple-700">لجنة احتساب الشهادات الأولية:</strong> البكالوريوس، الدبلوم، الإعدادية، المتوسطة</span>
                    </div>
                </div>
            </div>

            {{-- زر إنشاء قائمة جديدة --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <a href="{{ route('hr.academic-placement.create', ['placement_type' => 'higher_only']) }}"
                    class="inline-flex items-center justify-center px-6 py-4 bg-indigo-600 border border-transparent rounded-md font-semibold text-sm text-white tracking-widest hover:bg-indigo-700 active:bg-indigo-800 focus:outline-none focus:ring ring-indigo-300 transition w-full">
                    <i class="fas fa-graduation-cap ml-2"></i>
                    لجنة احتساب الشهادات العليا (ماجستير ودكتوراه)
                </a>

                <a href="{{ route('hr.academic-placement.create', ['placement_type' => 'all']) }}"
                    class="inline-flex items-center justify-center px-6 py-4 bg-purple-600 border border-transparent rounded-md font-semibold text-sm text-white tracking-widest hover:bg-purple-700 active:bg-purple-800 focus:outline-none focus:ring ring-purple-300 transition w-full">
                    <i class="fas fa-university ml-2"></i>
                    لجنة احتساب الشهادات الأولية (بكالوريوس، دبلوم، إعدادية، متوسطة)
                </a>
            </div>

            {{-- فلاتر البحث --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="px-6 py-4 border-b flex items-center">
                    <h5 class="font-semibold text-gray-800 flex items-center">
                        <i class="fas fa-filter ml-2 text-gray-500"></i>
                        تصفية النتائج
                    </h5>
                </div>
                <div class="p-6">
                    <form method="GET" action="{{ route('hr.academic-placement.index') }}">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            {{-- نوع اللجنة --}}
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">نوع اللجنة</label>
                                <select name="placement_type"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-sm">
                                    <option value="">الكل</option>
                                    <option value="higher_only" {{ request('placement_type') == 'higher_only' ? 'selected' : '' }}>
                                        لجنة الشهادات العليا (ماجستير ودكتوراه)
                                    </option>
                                    <option value="all" {{ request('placement_type') == 'all' ? 'selected' : '' }}>
                                        لجنة الشهادات الأولية (بكالوريوس ودبلوم)
                                    </option>
                                </select>
                            </div>

                            {{-- الحالة --}}
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">الحالة</label>
                                <select name="status"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-sm">
                                    <option value="">الكل</option>
                                    <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>
                                        مسودة
                                    </option>
                                    <option value="pending_protocol" {{ request('status') == 'pending_protocol' ? 'selected' : '' }}>
                                        بانتظار المحضر
                                    </option>
                                    <option value="protocol" {{ request('status') == 'protocol' ? 'selected' : '' }}>
                                        محضر
                                    </option>
                                    <option value="pending_decision" {{ request('status') == 'pending_decision' ? 'selected' : '' }}>
                                        بانتظار القرار
                                    </option>
                                    <option value="decision" {{ request('status') == 'decision' ? 'selected' : '' }}>
                                        قرار
                                    </option>
                                    <option value="pending_order" {{ request('status') == 'pending_order' ? 'selected' : '' }}>
                                        بانتظار الأمر الإداري
                                    </option>
                                    <option value="issued" {{ request('status') == 'issued' ? 'selected' : '' }}>
                                        صادر
                                    </option>
                                    <option value="executed" {{ request('status') == 'executed' ? 'selected' : '' }}>
                                        منفذ
                                    </option>
                                </select>
                            </div>

                            {{-- السنة --}}
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">السنة</label>
                                <select name="year"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-sm">
                                    <option value="">الكل</option>
                                    @for ($y = date('Y'); $y >= date('Y') - 5; $y--)
                                        <option value="{{ $y }}" {{ request('year') == $y ? 'selected' : '' }}>
                                            {{ $y }}
                                        </option>
                                    @endfor
                                </select>
                            </div>

                            {{-- زر البحث --}}
                            <div class="flex items-end">
                                <button type="submit"
                                    class="inline-flex items-center justify-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring ring-gray-300 transition w-full">
                                    <i class="fas fa-search ml-2"></i>
                                    بحث
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- جدول الأوامر --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="px-6 py-4 border-b bg-purple-800">
                    <h5 class="font-semibold text-white">قائمة أوامر احتساب الشهادة</h5>
                </div>
                <div class="p-6">
                    @if ($orders->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">رقم الأمر</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">نوع اللجنة</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">تاريخ الإنشاء</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">رقم المحضر</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">رقم القرار</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">عدد الموظفين</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">الحالة</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">منشئ الأمر</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($orders as $order)
                                        <tr>
                                            {{-- رقم الأمر --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                @if ($order->administrative_order_number)
                                                    <span class="font-semibold text-gray-800">{{ $order->administrative_order_number }}</span>
                                                @else
                                                    <span class="text-gray-400 text-xs">بدون رقم</span>
                                                @endif
                                            </td>

                                            {{-- نوع اللجنة --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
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
                                            </td>

                                            {{-- تاريخ الإنشاء --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                {{ $order->created_date?->format('Y-m-d') }}
                                            </td>

                                            {{-- رقم المحضر --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                @if ($order->protocol_number)
                                                    {{ $order->protocol_number }}
                                                @else
                                                    <span class="text-gray-400 text-xs">-</span>
                                                @endif
                                            </td>

                                            {{-- رقم القرار --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                @if ($order->decision_number)
                                                    {{ $order->decision_number }}
                                                @else
                                                    <span class="text-gray-400 text-xs">-</span>
                                                @endif
                                            </td>

                                            {{-- عدد الموظفين --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                <span class="font-semibold text-gray-800">{{ $order->employee_count }}</span>
                                            </td>

                                            {{-- الحالة --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                @if ($order->isDraft())
                                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-200 text-gray-800">
                                                        مسودة
                                                    </span>
                                                @elseif($order->isPendingProtocol())
                                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                                        بانتظار المحضر
                                                    </span>
                                                @elseif($order->status == 'protocol')
                                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                                        محضر
                                                    </span>
                                                @elseif($order->status == 'pending_decision')
                                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-orange-100 text-orange-800">
                                                        بانتظار القرار
                                                    </span>
                                                @elseif($order->status == 'decision')
                                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">
                                                        قرار
                                                    </span>
                                                @elseif($order->isIssued())
                                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800">
                                                        صادر
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                        منفذ
                                                    </span>
                                                @endif
                                            </td>

                                            {{-- منشئ الأمر --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                {{ $order->creator->name ?? '-' }}
                                            </td>

                                            {{-- الإجراءات --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                <div class="flex items-center space-x-1 space-x-reverse">
                                                    <a href="{{ route('hr.academic-placement.show', $order->id) }}"
                                                        class="inline-flex items-center px-2 py-1 border border-transparent rounded-md text-xs font-semibold text-white bg-purple-600 hover:bg-purple-700 focus:outline-none focus:ring ring-purple-300"
                                                        title="عرض التفاصيل">
                                                        <i class="fas fa-eye"></i>
                                                    </a>

                                                    <a href="{{ route('hr.academic-placement.print', $order->id) }}"
                                                        target="_blank"
                                                        class="inline-flex items-center px-2 py-1 border border-transparent rounded-md text-xs font-semibold text-gray-800 bg-gray-200 hover:bg-gray-300 focus:outline-none focus:ring ring-gray-300"
                                                        title="طباعة">
                                                        <i class="fas fa-print"></i>
                                                    </a>

                                                    @if ($order->isDraft())
                                                        <form action="{{ route('hr.academic-placement.destroy', $order->id) }}"
                                                            method="POST"
                                                            onsubmit="return confirm('هل أنت متأكد من حذف هذا الأمر؟')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit"
                                                                class="inline-flex items-center px-2 py-1 border border-transparent rounded-md text-xs font-semibold text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring ring-red-300"
                                                                title="حذف">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Pagination --}}
                        <div class="mt-4">
                            {{ $orders->links() }}
                        </div>
                    @else
                        <div class="text-center py-10">
                            <i class="fas fa-graduation-cap text-purple-400 text-4xl mb-3"></i>
                            <h5 class="text-lg font-semibold mb-1">لا توجد أوامر احتساب شهادة</h5>
                            <p class="text-sm text-gray-600">
                                يمكنك إنشاء قائمة احتساب شهادة جديدة من الأزرار أعلاه.
                            </p>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
