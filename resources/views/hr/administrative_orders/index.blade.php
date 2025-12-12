<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            الأوامر الإدارية
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="flex gap-2 p-6 mb-6 ">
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

            {{-- البانر العلوي بنفس ستايل "آخر العمليات المنفذة" --}}
            <div class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    الأوامر الإدارية (علاوات وترفيعات)
                </h3>
                <p class="text-sm text-gray-700">
                    من هذه الشاشة يمكنك إدارة قوائم الأوامر الإدارية الخاصة بالعلاوات والترفيعات، مع الإحصائيات
                    والتصفية والبحث والطباعة.
                </p>
            </div>

            {{-- الإحصائيات --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                {{-- العلاوات --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="px-6 py-4 border-b flex items-center justify-between bg-blue-50">
                        <h5 class="font-semibold text-blue-800 flex items-center">
                            <i class="fas fa-arrow-up ml-2"></i>
                            العلاوات
                        </h5>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-4 text-center gap-4">
                            <div>
                                <h3 class="text-xl font-bold text-gray-500">
                                    {{ $statistics['allowances']['draft'] }}
                                </h3>
                                <small class="text-xs text-gray-600">مسودات</small>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-yellow-500">
                                    {{ $statistics['allowances']['pending'] }}
                                </h3>
                                <small class="text-xs text-gray-600">معلقة</small>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-blue-500">
                                    {{ $statistics['allowances']['issued'] }}
                                </h3>
                                <small class="text-xs text-gray-600">صادرة</small>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-green-600">
                                    {{ $statistics['allowances']['executed'] }}
                                </h3>
                                <small class="text-xs text-gray-600">منفذة</small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- الترفيعات --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="px-6 py-4 border-b flex items-center justify-between bg-green-50">
                        <h5 class="font-semibold text-green-800 flex items-center">
                            <i class="fas fa-level-up-alt ml-2"></i>
                            الترفيعات
                        </h5>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-4 text-center gap-4">
                            <div>
                                <h3 class="text-xl font-bold text-gray-500">
                                    {{ $statistics['promotions']['draft'] }}
                                </h3>
                                <small class="text-xs text-gray-600">مسودات</small>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-yellow-500">
                                    {{ $statistics['promotions']['pending'] }}
                                </h3>
                                <small class="text-xs text-gray-600">معلقة</small>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-blue-500">
                                    {{ $statistics['promotions']['issued'] }}
                                </h3>
                                <small class="text-xs text-gray-600">صادرة</small>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-green-600">
                                    {{ $statistics['promotions']['executed'] }}
                                </h3>
                                <small class="text-xs text-gray-600">منفذة</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <a href="{{ route('hr.administrative-orders.allowances.create') }}"
                    class="inline-flex items-center justify-center px-6 py-4 bg-blue-600 border border-transparent rounded-md font-semibold text-sm text-white tracking-widest hover:bg-blue-700 active:bg-blue-800 focus:outline-none focus:ring ring-blue-300 transition w-full">
                    <i class="fas fa-plus-circle ml-2"></i>
                    إنشاء قائمة علاوات جديدة
                </a>

                <a href="{{ route('hr.administrative-orders.promotions.create') }}"
                    class="inline-flex items-center justify-center px-6 py-4 bg-green-600 border border-transparent rounded-md font-semibold text-sm text-white tracking-widest hover:bg-green-700 active:bg-green-800 focus:outline-none focus:ring ring-green-300 transition w-full">
                    <i class="fas fa-plus-circle ml-2"></i>
                    إنشاء قائمة ترفيعات جديدة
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
                    <form method="GET" action="{{ route('hr.administrative-orders.index') }}">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            {{-- النوع --}}
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">النوع</label>
                                <select name="type"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                    <option value="">الكل</option>
                                    <option value="allowance" {{ request('type') == 'allowance' ? 'selected' : '' }}>
                                        علاوات
                                    </option>
                                    <option value="promotion" {{ request('type') == 'promotion' ? 'selected' : '' }}>
                                        ترفيعات
                                    </option>
                                </select>
                            </div>

                            {{-- الحالة --}}
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">الحالة</label>
                                <select name="status"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                    <option value="">الكل</option>
                                    <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>
                                        مسودة
                                    </option>
                                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>
                                        معلق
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
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                    <option value="">الكل</option>
                                    @for ($y = date('Y'); $y >= date('Y') - 5; $y--)
                                        <option value="{{ $y }}"
                                            {{ request('year') == $y ? 'selected' : '' }}>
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
                <div class="px-6 py-4 border-b bg-gray-800">
                    <h5 class="font-semibold text-white">قائمة الأوامر الإدارية</h5>
                </div>
                <div class="p-6">
                    @if ($orders->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">رقم
                                            الأمر</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                            النوع</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                            تاريخ الإنشاء</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                            تاريخ الأمر</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                            عدد
                                            الموظفين</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                            الحالة</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                            منشئ الأمر</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                            الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($orders as $order)
                                        <tr>
                                            {{-- رقم الأمر --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                @if ($order->administrative_order_number)
                                                    <span
                                                        class="font-semibold text-gray-800">{{ $order->administrative_order_number }}</span>
                                                @else
                                                    <span class="text-gray-400 text-xs">بدون رقم</span>
                                                @endif

                                            </td>

                                            {{-- النوع --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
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
                                            </td>

                                            {{-- تاريخ الإنشاء --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                {{ $order->created_date?->format('Y-m-d') }}
                                            </td>

                                            {{-- تاريخ الأمر --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                @if ($order->administrative_order_date)
                                                    {{ $order->administrative_order_date->format('Y-m-d') }}
                                                @else
                                                    <span class="text-gray-400 text-xs">-</span>
                                                @endif
                                            </td>

                                            {{-- عدد الموظفين --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                <span
                                                    class="font-semibold text-gray-800">{{ $order->employee_count }}</span>
                                            </td>

                                            {{-- الحالة --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                @if ($order->isDraft())
                                                    <span
                                                        class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-200 text-gray-800">
                                                        مسودة
                                                    </span>
                                                @elseif($order->isPending())
                                                    <span
                                                        class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                                        معلق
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
                                            </td>

                                            {{-- منشئ الأمر --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                {{ $order->creator->name ?? '-' }}
                                            </td>

                                            {{-- الإجراءات --}}
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                <div class="flex items-center space-x-1 space-x-reverse">
                                                    <a href="{{ route('hr.administrative-orders.show', $order->id) }}"
                                                        class="inline-flex items-center px-2 py-1 border border-transparent rounded-md text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring ring-blue-300"
                                                        title="عرض التفاصيل">
                                                        <i class="fas fa-eye"></i>
                                                    </a>

                                                    <a href="{{ route('hr.administrative-orders.print', $order->id) }}"
                                                        target="_blank"
                                                        class="inline-flex items-center px-2 py-1 border border-transparent rounded-md text-xs font-semibold text-gray-800 bg-gray-200 hover:bg-gray-300 focus:outline-none focus:ring ring-gray-300"
                                                        title="طباعة">
                                                        <i class="fas fa-print"></i>
                                                    </a>

                                                    @if ($order->isDraft())
                                                        <form
                                                            action="{{ route('hr.administrative-orders.destroy', $order->id) }}"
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
                            <i class="fas fa-info-circle text-blue-400 text-4xl mb-3"></i>
                            <h5 class="text-lg font-semibold mb-1">لا توجد أوامر إدارية</h5>
                            <p class="text-sm text-gray-600">
                                يمكنك إنشاء قائمة علاوات أو ترفيعات جديدة من الأزرار أعلاه.
                            </p>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
