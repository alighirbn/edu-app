<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            لوحة تحكم الحسابات والرواتب
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('financial.partials.flash')

            {{-- بانر الحالة --}}
            <div class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    الشهر المالي الحالي:
                    @if ($month)
                        <span class="mr-2">{{ $month->label }}</span>
                        <span class="mr-3 px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $month->isActive() ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            {{ \App\Models\Financial\Payroll_Date::STATUSES[$month->status] ?? $month->status }}
                        </span>
                    @else
                        <span class="mr-2 text-red-600">لا يوجد — أضف شهراً من "الأشهر المالية"</span>
                    @endif
                </h3>

                @if ($accountant && $stats)
                    <p class="text-sm text-gray-700 mb-3">المحاسب: <span class="font-semibold">{{ $accountant->name }}</span></p>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-xs text-gray-500">الجهات</div>
                            <div class="text-2xl font-bold text-gray-900">{{ number_format($stats['facilities']) }}</div>
                        </div>
                        <div class="bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-xs text-gray-500">الموظفون</div>
                            <div class="text-2xl font-bold text-gray-900">{{ number_format($stats['employees']) }}</div>
                        </div>
                        <div class="bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-xs text-gray-500">رواتب محسوبة هذا الشهر</div>
                            <div class="text-2xl font-bold text-blue-700">{{ number_format($stats['done']) }}
                                <span class="text-sm text-gray-500">/ {{ number_format($stats['employees']) }}</span>
                            </div>
                        </div>
                        <div class="bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-xs text-gray-500">مجموع الصافي</div>
                            <div class="text-2xl font-bold text-green-700">{{ number_format($stats['net']) }}</div>
                        </div>
                    </div>
                @else
                    <p class="text-sm text-gray-700">حسابك غير مربوط بمحاسب فعّال، لذلك لا تظهر لك شاشات احتساب الرواتب.</p>
                @endif
            </div>

            {{-- كروت الوحدات --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
                @can('payroll-employees_list')
                    <a href="{{ route('payroll.employees_list') }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">🧮 رواتب الموظفين</h3>
                            <div class="space-y-2 text-sm text-gray-700">
                                <p>• قائمة موظفي جهاتك وحالة راتب الشهر.</p>
                                <p>• حساب راتب جديد أو تعديله.</p>
                                <p>• نسخ راتب الشهر السابق لموظف أو للجميع.</p>
                                <p>• تنبيه بالمتغيرات منذ آخر راتب.</p>
                            </div>
                        </div>
                    </a>
                @endcan

                @can('payroll-list')
                    <a href="{{ route('payroll.index') }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">📄 الرواتب المحفوظة</h3>
                            <div class="space-y-2 text-sm text-gray-700">
                                <p>• عرض رواتب أي شهر.</p>
                                <p>• تفاصيل المخصصات والاستقطاعات.</p>
                            </div>
                        </div>
                    </a>
                @endcan

                @can('payroll-show')
                    <a href="{{ route('payroll.facility_sum') }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">📊 مجاميع الجهات والتصدير</h3>
                            <div class="space-y-2 text-sm text-gray-700">
                                <p>• مجموع كل مخصص واستقطاع لكل جهة.</p>
                                <p>• طباعة الخلاصة.</p>
                                <p>• تصدير CSV لكل مصرف.</p>
                            </div>
                        </div>
                    </a>
                @endcan

                @can('payroll_date-list')
                    <a href="{{ route('payroll_date.index') }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">📅 الأشهر المالية</h3>
                            <div class="space-y-2 text-sm text-gray-700">
                                <p>• فتح شهر جديد.</p>
                                <p>• إغلاق الشهر بعد اكتمال الرواتب.</p>
                            </div>
                        </div>
                    </a>
                @endcan

                @can('financial_accountant-list')
                    <a href="{{ route('financial_accountant.index') }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">👤 المحاسبون</h3>
                            <div class="space-y-2 text-sm text-gray-700">
                                <p>• ربط المحاسب بمستخدم.</p>
                                <p>• توزيع الجهات على المحاسبين.</p>
                            </div>
                        </div>
                    </a>
                @endcan

                @can('financial_default-list')
                    <a href="{{ route('financial_default.index') }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">⚙️ قيم المخصصات</h3>
                            <div class="space-y-2 text-sm text-gray-700">
                                <p>• نسب ومبالغ المخصصات والاستقطاعات المعتمدة بالحساب.</p>
                                <p>• السلّم الراتبي من الموارد البشرية.</p>
                            </div>
                        </div>
                    </a>
                @endcan
            </div>
        </div>
    </div>
</x-app-layout>
