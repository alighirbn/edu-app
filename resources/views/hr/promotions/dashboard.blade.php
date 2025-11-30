<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('لوحة تحكم العلاوات والترفيعات') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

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

            <!-- إحصائيات سريعة -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <!-- الموظفون المستحقون للعلاوة -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="text-gray-500 text-sm mb-2">{{ __('مستحقون للعلاوة') }}</div>
                        <div class="text-3xl font-bold text-blue-600">{{ $report['eligible_for_allowance'] }}</div>
                        <div class="mt-4">
                            <a href="{{ route('hr.promotions.eligible.allowance') }}"
                                class="text-blue-500 hover:text-blue-700 text-sm">
                                {{ __('عرض القائمة ←') }}
                            </a>
                        </div>
                    </div>
                </div>

                <!-- الموظفون المستحقون للترفيع -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="text-gray-500 text-sm mb-2">{{ __('مستحقون للترفيع') }}</div>
                        <div class="text-3xl font-bold text-green-600">{{ $report['eligible_for_promotion'] }}</div>
                        <div class="mt-4">
                            <a href="{{ route('hr.promotions.eligible.promotion') }}"
                                class="text-green-500 hover:text-green-700 text-sm">
                                {{ __('عرض القائمة ←') }}
                            </a>
                        </div>
                    </div>
                </div>

                <!-- علاوات الشهر القادم -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="text-gray-500 text-sm mb-2">{{ __('علاوات الشهر القادم') }}</div>
                        <div class="text-3xl font-bold text-purple-600">{{ $report['allowance_next_month'] }}</div>
                    </div>
                </div>

                <!-- ترفيعات الشهر القادم -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="text-gray-500 text-sm mb-2">{{ __('ترفيعات الشهر القادم') }}</div>
                        <div class="text-3xl font-bold text-orange-600">{{ $report['promotion_next_month'] }}</div>
                    </div>
                </div>
            </div>

            <!-- الإجراءات السريعة -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4">{{ __('الإجراءات السريعة') }}</h3>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- معالجة المستحقين -->
                        <a href="{{ route('hr.promotions.process.eligible.form') }}"
                            class="block p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 bg-blue-500 text-white p-3 rounded">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M5 13l4 4L19 7"></path>
                                    </svg>
                                </div>
                                <div class="mr-4">
                                    <div class="font-semibold">{{ __('معالجة المستحقين') }}</div>
                                    <div class="text-sm text-gray-500">{{ __('تنفيذ العلاوات والترفيعات') }}</div>
                                </div>
                            </div>
                        </a>

                        <!-- إعادة حساب الجميع -->
                        <a href="{{ route('hr.promotions.recalculate.all.form') }}"
                            class="block p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 bg-green-500 text-white p-3 rounded">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                                        </path>
                                    </svg>
                                </div>
                                <div class="mr-4">
                                    <div class="font-semibold">{{ __('إعادة حساب الجميع') }}</div>
                                    <div class="text-sm text-gray-500">{{ __('تحديث تواريخ الاستحقاق') }}</div>
                                </div>
                            </div>
                        </a>

                        <!-- كتب الشكر -->
                        <a href="{{ route('hr.appreciation-letters.index') }}"
                            class="block p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 bg-yellow-500 text-white p-3 rounded">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z">
                                        </path>
                                    </svg>
                                </div>
                                <div class="mr-4">
                                    <div class="font-semibold">{{ __('كتب الشكر') }}</div>
                                    <div class="text-sm text-gray-500">{{ __('إدارة كتب الشكر') }}</div>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- روابط إضافية -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">{{ __('إدارة العقوبات') }}</h3>
                        <ul class="space-y-2">
                            <li>
                                <a href="{{ route('hr.penalties.index') }}" class="text-blue-500 hover:text-blue-700">
                                    {{ __('→ قائمة العقوبات') }}
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('hr.penalties.create') }}" class="text-blue-500 hover:text-blue-700">
                                    {{ __('→ إضافة عقوبة جديدة') }}
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">{{ __('التسكين الأكاديمي') }}</h3>
                        <ul class="space-y-2">
                            <li>
                                <a href="{{ route('hr.academic-placement.index') }}"
                                    class="text-blue-500 hover:text-blue-700">
                                    {{ __('→ الموظفون المحتاجون للتسكين') }}
                                </a>
                            </li>
                            <li>
                                {{-- تم تعطيل الرابط مؤقتاً لحين تفعيل الـ route --}}
                                <span class="text-gray-400 cursor-not-allowed" title="قريباً">
                                    {{ __('→ قواعد التسكين (قريباً)') }}
                                </span>
                                {{-- 
                                <a href="{{ route('hr.academic-placement.rules') }}" class="text-blue-500 hover:text-blue-700">
                                    {{ __('→ قواعد التسكين') }}
                                </a>
                                --}}
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
