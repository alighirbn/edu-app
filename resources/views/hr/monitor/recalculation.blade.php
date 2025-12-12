<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            مراقبة Jobs إعادة الحساب
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="flex gap-2 p-6 mb-6 ">
                <x-hr-dashboard-button class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition" />

                {{-- أدوات سريعة --}}
                <div class="relative" id="quick-tools-dropdown">
                    <button onclick="toggleDropdown()"
                        class="px-4 py-2 bg-purple-600 text-white rounded hover:bg-purple-700 transition font-semibold flex items-center">
                        🛠️ أدوات سريعة
                        <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                            </path>
                        </svg>
                    </button>
                    <div id="dropdown-menu"
                        class="hidden absolute left-0 mt-2 w-56 bg-white rounded-lg shadow-lg border border-gray-200 z-10">
                        <div class="py-1">
                            @if ($stats['failed'] > 0)
                                <form method="POST" action="{{ route('hr.monitor.retry-all-failed') }}"
                                    onsubmit="return confirm('إعادة محاولة جميع Jobs الفاشلة؟')" class="block">
                                    @csrf
                                    <button type="submit"
                                        class="w-full text-right px-4 py-2 text-sm hover:bg-gray-100 flex items-center">
                                        <span class="ml-2">🔄</span> إعادة محاولة Jobs الفاشلة
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('hr.monitor.delete-all-failed') }}"
                                    onsubmit="return confirm('حذف جميع Jobs الفاشلة؟')" class="block">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="w-full text-right px-4 py-2 text-sm hover:bg-gray-100 flex items-center text-red-600">
                                        <span class="ml-2">🗑️</span> حذف Jobs الفاشلة
                                    </button>
                                </form>
                                <div class="border-t border-gray-200"></div>
                            @endif
                            @if ($stats['pending'] > 0)
                                <form method="POST" action="{{ route('hr.monitor.cancel-pending') }}"
                                    onsubmit="return confirm('هل أنت متأكد من إلغاء جميع Jobs المعلقة؟')"
                                    class="block">
                                    @csrf
                                    <button type="submit"
                                        class="w-full text-right px-4 py-2 text-sm hover:bg-gray-100 flex items-center text-orange-600">
                                        <span class="ml-2">❌</span> إلغاء Jobs المعلقة
                                    </button>
                                </form>
                                <div class="border-t border-gray-200"></div>
                            @endif
                            <a href="{{ route('hr.monitor.export-stats') }}" target="_blank"
                                class="flex items-center px-4 py-2 text-sm hover:bg-gray-100">
                                <span class="ml-2">📥</span> تصدير الإحصائيات (JSON)
                            </a>
                        </div>
                    </div>
                </div>

                <a href="{{ route('hr.monitor.manual-recalculation') }}"
                    class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition font-semibold">
                    ⚙️ إعادة حساب يدوية
                </a>
                <button id="refresh-btn"
                    class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition font-semibold">
                    🔄 تحديث
                </button>
            </div>
            {{-- تنبيهات النجاح و الأخطاء --}}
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

            {{-- بانر علوي بنفس ستايل لوحة التحكم --}}
            <div
                class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <div class="flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-semibold mb-2 flex items-center">
                            <svg class="w-6 h-6 mr-2 text-blue-600" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z">
                                </path>
                            </svg>
                            مراقبة Jobs إعادة حساب الموظفين
                        </h3>
                        <p class="text-sm text-gray-700">
                            متابعة حالة Jobs المعلقة والجارية والفاشلة في نظام إعادة الحساب.
                            آخر تحديث: <span id="last-update">{{ now()->format('Y-m-d H:i:s') }}</span>
                        </p>
                        <p class="text-xs text-green-700 mt-2 font-semibold">
                            ⚡ النظام مُعَد لتشغيل 5 Workers متزامنين لمعالجة أسرع
                        </p>
                    </div>

                </div>
            </div>

            {{-- نظرة سريعة - Progress Overview --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">📊 نظرة سريعة</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        {{-- Progress Bar --}}
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-semibold text-gray-700">تقدم المعالجة</span>
                                <span class="text-sm text-gray-600">
                                    {{ number_format($stats['total_employees'] - $stats['pending']) }} /
                                    {{ number_format($stats['total_employees']) }}
                                </span>
                            </div>
                            @php
                                $progressPercentage =
                                    $stats['total_employees'] > 0
                                        ? round(
                                            (($stats['total_employees'] - $stats['pending']) /
                                                $stats['total_employees']) *
                                                100,
                                            1,
                                        )
                                        : 100;
                            @endphp
                            <div class="w-full bg-gray-200 rounded-full h-4">
                                <div class="bg-gradient-to-r from-blue-500 to-green-500 h-4 rounded-full transition-all duration-500 flex items-center justify-center text-xs text-white font-bold"
                                    style="width: {{ $progressPercentage }}%">
                                    {{ $progressPercentage }}%
                                </div>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">من إجمالي الموظفين</p>
                        </div>

                        {{-- معدل النجاح --}}
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-semibold text-gray-700">معدل النجاح</span>
                                @php
                                    $totalProcessed = $stats['completed_today'] + $stats['failed'];
                                    $successRate =
                                        $totalProcessed > 0
                                            ? round(($stats['completed_today'] / $totalProcessed) * 100, 1)
                                            : 100;
                                @endphp
                                <span
                                    class="text-sm font-bold {{ $successRate >= 95 ? 'text-green-600' : ($successRate >= 80 ? 'text-yellow-600' : 'text-red-600') }}">
                                    {{ $successRate }}%
                                </span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-4">
                                <div class="h-4 rounded-full transition-all duration-500 flex items-center justify-center text-xs text-white font-bold
                                    {{ $successRate >= 95 ? 'bg-green-500' : ($successRate >= 80 ? 'bg-yellow-500' : 'bg-red-500') }}"
                                    style="width: {{ $successRate }}%">
                                    {{ $successRate }}%
                                </div>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">{{ number_format($stats['completed_today']) }} نجح،
                                {{ number_format($stats['failed']) }} فشل</p>
                        </div>
                    </div>

                    {{-- معلومات إضافية --}}
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6 pt-4 border-t">
                        <div class="text-center">
                            <p class="text-2xl font-bold text-blue-600">
                                {{ number_format($stats['completed_recently']) }}</p>
                            <p class="text-xs text-gray-600 mt-1">تم تحديثها الساعة الأخيرة</p>
                        </div>
                        <div class="text-center">
                            <p class="text-2xl font-bold text-green-600">{{ number_format($stats['completed_today']) }}
                            </p>
                            <p class="text-xs text-gray-600 mt-1">تم تحديثها اليوم</p>
                        </div>
                        @php
                            $processingRate = $stats['completed_recently'] > 0 ? $stats['completed_recently'] * 60 : 0;
                            $estimatedMinutes =
                                $stats['pending'] > 0 && $processingRate > 0
                                    ? round($stats['pending'] / ($processingRate / 60))
                                    : 0;
                        @endphp
                        <div class="text-center">
                            <p class="text-2xl font-bold text-purple-600">{{ number_format($processingRate) }}</p>
                            <p class="text-xs text-gray-600 mt-1">موظف/ساعة (تقريبي)</p>
                        </div>
                        <div class="text-center">
                            <p class="text-2xl font-bold text-orange-600">
                                @if ($estimatedMinutes > 60)
                                    {{ round($estimatedMinutes / 60, 1) }}h
                                @elseif($estimatedMinutes > 0)
                                    {{ $estimatedMinutes }}m
                                @else
                                    --
                                @endif
                            </p>
                            <p class="text-xs text-gray-600 mt-1">الوقت المتوقع للإنهاء</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- تنبيهات ذكية --}}
            @php
                $hasWarnings = false;
                $warnings = [];

                // تحذير: Jobs فاشلة كثيرة
                if ($stats['failed'] > 10) {
                    $hasWarnings = true;
                    $warnings[] = [
                        'type' => 'error',
                        'icon' => '❌',
                        'title' => 'عدد كبير من Jobs الفاشلة',
                        'message' => "يوجد {$stats['failed']} Job فاشل. يرجى مراجعة الأخطاء وإعادة المحاولة.",
                    ];
                }

                // تحذير: لا توجد معالجة نشطة
                if ($stats['pending'] > 0 && $stats['processing'] == 0 && $stats['completed_recently'] == 0) {
                    $hasWarnings = true;
                    $warnings[] = [
                        'type' => 'warning',
                        'icon' => '⚠️',
                        'title' => 'توقف المعالجة',
                        'message' => "يوجد {$stats['pending']} Job معلق ولكن لا توجد معالجة نشطة. قم بتشغيل start-queue-worker.bat لتشغيل 5 Workers.",
                    ];
                }

                // تنبيه: عدد قليل من Workers
                if ($stats['pending'] > 100 && $stats['processing'] > 0 && $stats['processing'] < 3) {
                    $hasWarnings = true;
                    $warnings[] = [
                        'type' => 'warning',
                        'icon' => '🐌',
                        'title' => 'عدد Workers قليل',
                        'message' => "يوجد {$stats['pending']} Job معلق لكن فقط {$stats['processing']} Workers تعمل. قم بتشغيل start-queue-worker.bat للحصول على 5 Workers لمعالجة أسرع.",
                    ];
                }

                // تنبيه: معدل نجاح منخفض
                if ($successRate < 80 && $totalProcessed > 10) {
                    $hasWarnings = true;
                    $warnings[] = [
                        'type' => 'warning',
                        'icon' => '📉',
                        'title' => 'معدل نجاح منخفض',
                        'message' => "معدل النجاح {$successRate}% فقط. قد تحتاج إلى مراجعة الأخطاء.",
                    ];
                }

                // معلومة: كل شيء يعمل بشكل جيد
                if (!$hasWarnings && $stats['pending'] == 0 && $stats['failed'] == 0) {
                    $warnings[] = [
                        'type' => 'success',
                        'icon' => '✅',
                        'title' => 'النظام يعمل بشكل ممتاز',
                        'message' => 'لا توجد Jobs معلقة أو فاشلة. جميع العمليات تعمل بنجاح.',
                    ];
                }
            @endphp

            @if (count($warnings) > 0)
                <div class="space-y-3 mb-6">
                    @foreach ($warnings as $warning)
                        <div
                            class="p-4 rounded-lg border-l-4
                            {{ $warning['type'] === 'error' ? 'bg-red-50 border-red-500' : '' }}
                            {{ $warning['type'] === 'warning' ? 'bg-yellow-50 border-yellow-500' : '' }}
                            {{ $warning['type'] === 'success' ? 'bg-green-50 border-green-500' : '' }}">
                            <div class="flex items-start">
                                <span class="text-2xl mr-3">{{ $warning['icon'] }}</span>
                                <div class="flex-1">
                                    <h4
                                        class="font-semibold
                                        {{ $warning['type'] === 'error' ? 'text-red-800' : '' }}
                                        {{ $warning['type'] === 'warning' ? 'text-yellow-800' : '' }}
                                        {{ $warning['type'] === 'success' ? 'text-green-800' : '' }}">
                                        {{ $warning['title'] }}
                                    </h4>
                                    <p
                                        class="text-sm mt-1
                                        {{ $warning['type'] === 'error' ? 'text-red-700' : '' }}
                                        {{ $warning['type'] === 'warning' ? 'text-yellow-700' : '' }}
                                        {{ $warning['type'] === 'success' ? 'text-green-700' : '' }}">
                                        {{ $warning['message'] }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- كروت الإحصائيات الرئيسية (3 كروت فقط) --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">

                {{-- Jobs المعلقة --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2 flex items-center justify-between">
                            <span>⏳ Jobs المعلقة</span>
                            <span class="text-2xl font-bold text-yellow-600" id="pending-jobs">
                                {{ number_format($stats['pending']) }}
                            </span>
                        </h3>
                        <div class="space-y-2 text-sm text-gray-700">
                            <p>• في انتظار المعالجة</p>
                            <p>• سيتم تنفيذها تلقائياً</p>
                        </div>
                    </div>
                </div>

                {{-- Jobs قيد التنفيذ --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2 flex items-center justify-between">
                            <span>⚙️ Jobs قيد التنفيذ</span>
                            <span class="text-2xl font-bold text-blue-600" id="processing-jobs">
                                {{ number_format($stats['processing']) }}
                            </span>
                        </h3>
                        <div class="space-y-2 text-sm text-gray-700">
                            <p>• يتم تنفيذها الآن</p>
                            <p>• قيد المعالجة النشطة</p>
                        </div>
                    </div>
                </div>

                {{-- Jobs الفاشلة --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2 flex items-center justify-between">
                            <span>❌ Jobs الفاشلة</span>
                            <span class="text-2xl font-bold text-red-600" id="failed-jobs">
                                {{ number_format($stats['failed']) }}
                            </span>
                        </h3>
                        <div class="space-y-2 text-sm text-gray-700">
                            <p>• فشلت في التنفيذ</p>
                            <p>• تحتاج إلى معالجة يدوية</p>
                        </div>
                    </div>
                </div>

            </div>

            {{-- قائمة Jobs المعلقة --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4 border-b pb-2">
                        <h3 class="text-lg font-semibold">📋 قائمة Jobs المعلقة</h3>
                        @if ($stats['pending'] > 0)
                            <form method="POST" action="{{ route('hr.monitor.cancel-pending') }}"
                                onsubmit="return confirm('هل أنت متأكد من إلغاء جميع Jobs المعلقة؟')">
                                @csrf
                                <button type="submit"
                                    class="px-3 py-1 bg-red-500 text-white text-sm rounded hover:bg-red-600 transition">
                                    إلغاء الكل
                                </button>
                            </form>
                        @endif
                    </div>

                    @if (count($recentJobs) > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">ID
                                        </th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            اسم Job</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            Queue</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            المحاولات</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            التاريخ</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($recentJobs as $job)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 text-sm">{{ $job['id'] }}</td>
                                            <td class="px-4 py-3 text-sm">{{ Str::limit($job['job_name'], 40) }}</td>
                                            <td class="px-4 py-3 text-sm">
                                                <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">
                                                    {{ $job['queue'] }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-sm">{{ $job['attempts'] }}</td>
                                            <td class="px-4 py-3 text-sm text-gray-500">{{ $job['created_at'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-8">
                            <p class="text-gray-500">✅ لا توجد Jobs معلقة</p>
                            <p class="text-sm text-gray-400 mt-1">جميع المهام تم معالجتها</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- قائمة Jobs قيد التنفيذ --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">⚙️ قائمة Jobs قيد التنفيذ</h3>

                    @if ($stats['processing'] > 0)
                        <div class="text-center py-8">
                            <div
                                class="inline-block animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mb-3">
                            </div>
                            <p class="text-gray-700 font-semibold">{{ number_format($stats['processing']) }} Job قيد
                                التنفيذ الآن</p>
                            <p class="text-sm text-gray-500 mt-1">سيتم إكمالها قريباً...</p>
                        </div>
                    @else
                        <div class="text-center py-8">
                            <p class="text-gray-500">✅ لا توجد Jobs قيد التنفيذ</p>
                            <p class="text-sm text-gray-400 mt-1">النظام في وضع الخمول</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- قائمة Jobs الفاشلة --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4 border-b pb-2">
                        <h3 class="text-lg font-semibold">❌ قائمة Jobs الفاشلة</h3>
                        @if ($stats['failed'] > 0)
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('hr.monitor.retry-all-failed') }}"
                                    onsubmit="return confirm('إعادة محاولة جميع Jobs الفاشلة؟')">
                                    @csrf
                                    <button type="submit"
                                        class="px-3 py-1 bg-yellow-500 text-white text-sm rounded hover:bg-yellow-600 transition">
                                        🔄 إعادة محاولة الكل
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('hr.monitor.delete-all-failed') }}"
                                    onsubmit="return confirm('حذف جميع Jobs الفاشلة؟')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="px-3 py-1 bg-red-500 text-white text-sm rounded hover:bg-red-600 transition">
                                        🗑️ حذف الكل
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>

                    @if (count($failedJobs) > 0)
                        <div class="space-y-3">
                            @foreach ($failedJobs as $job)
                                <div class="border border-red-200 rounded p-4 hover:bg-red-50 transition">
                                    <div class="flex justify-between items-start">
                                        <div class="flex-1">
                                            <div class="flex items-center gap-2 mb-2">
                                                <span class="font-semibold text-gray-900">ID:
                                                    {{ $job['id'] }}</span>
                                                <span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-700">
                                                    {{ $job['queue'] }}
                                                </span>
                                            </div>
                                            <p class="text-sm text-gray-700 mb-1">{{ $job['job_name'] }}</p>
                                            <p class="text-xs text-red-600 mb-1">
                                                {{ Str::limit($job['exception'], 150) }}</p>
                                            <p class="text-xs text-gray-500">{{ $job['failed_at'] }}</p>
                                        </div>
                                        <div class="flex gap-2 mr-3">
                                            <form method="POST"
                                                action="{{ route('hr.monitor.retry-failed', $job['id']) }}">
                                                @csrf
                                                <button type="submit"
                                                    class="px-3 py-1 bg-yellow-500 text-white text-sm rounded hover:bg-yellow-600 transition"
                                                    title="إعادة محاولة">
                                                    🔄
                                                </button>
                                            </form>
                                            <form method="POST"
                                                action="{{ route('hr.monitor.delete-failed', $job['id']) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="px-3 py-1 bg-red-500 text-white text-sm rounded hover:bg-red-600 transition"
                                                    title="حذف">
                                                    🗑️
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-8">
                            <p class="text-gray-500">✅ لا توجد Jobs فاشلة</p>
                            <p class="text-sm text-gray-400 mt-1">جميع المهام تعمل بنجاح</p>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>

    <script>
        // دالة toggle للـ dropdown
        function toggleDropdown() {
            const dropdown = document.getElementById('dropdown-menu');
            dropdown.classList.toggle('hidden');
        }

        // إغلاق الـ dropdown عند النقر خارجه
        window.addEventListener('click', function(e) {
            const dropdown = document.getElementById('quick-tools-dropdown');
            const dropdownMenu = document.getElementById('dropdown-menu');
            if (dropdown && !dropdown.contains(e.target)) {
                dropdownMenu.classList.add('hidden');
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            // زر التحديث اليدوي
            const refreshBtn = document.getElementById('refresh-btn');
            if (refreshBtn) {
                refreshBtn.addEventListener('click', function() {
                    // تغيير نص الزر
                    this.innerHTML = '⏳ جاري التحديث...';
                    this.disabled = true;

                    // إعادة تحميل الصفحة
                    setTimeout(function() {
                        window.location.reload();
                    }, 300);
                });
            }

            // تحديث تلقائي كل 30 ثانية
            setInterval(function() {
                window.location.reload();
            }, 30000);
        });
    </script>

</x-app-layout>
