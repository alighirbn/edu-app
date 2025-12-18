<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            الترقيات المستحقة بالتسريع
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">

            {{-- العنوان --}}
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-rocket ml-2 text-indigo-600"></i>
                    الترقيات المستحقة بالتسريع
                </h2>

                <a href="{{ route('hr.academic-placement.index') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-gray-700 active:bg-gray-800 focus:outline-none focus:ring ring-gray-300 transition">
                    <i class="fas fa-arrow-right ml-2"></i>
                    العودة
                </a>
            </div>

            {{-- البانر التوضيحي --}}
            <div class="bg-gradient-to-r from-indigo-50 to-purple-50 border-l-4 border-indigo-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    الترقيات المستحقة وفق قرار (103)
                </h3>
                <p class="text-sm text-gray-700">
                    هذا القسم يعرض قائمة الموظفين المستحقين للترقية بالتسريع وفقاً للقرار (103)، بعد استيفاء جميع الشروط المطلوبة.
                </p>
            </div>

            {{-- إحصائيات --}}
            @if(isset($accelerations) && is_countable($accelerations))
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-indigo-500 rounded-md p-3">
                                <i class="fas fa-users text-white text-2xl"></i>
                            </div>
                            <div class="mr-4">
                                <div class="text-sm text-gray-600">إجمالي الموظفين</div>
                                <div class="text-2xl font-bold text-gray-800">{{ count($accelerations) }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-green-500 rounded-md p-3">
                                <i class="fas fa-check-circle text-white text-2xl"></i>
                            </div>
                            <div class="mr-4">
                                <div class="text-sm text-gray-600">جاهز للتنفيذ</div>
                                <div class="text-2xl font-bold text-gray-800">
                                    {{ is_array($accelerations) ? collect($accelerations)->where('can_execute', true)->count() : 0 }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-yellow-500 rounded-md p-3">
                                <i class="fas fa-clock text-white text-2xl"></i>
                            </div>
                            <div class="mr-4">
                                <div class="text-sm text-gray-600">قيد الانتظار</div>
                                <div class="text-2xl font-bold text-gray-800">
                                    {{ is_array($accelerations) ? collect($accelerations)->where('status', 'pending')->count() : 0 }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-blue-500 rounded-md p-3">
                                <i class="fas fa-award text-white text-2xl"></i>
                            </div>
                            <div class="mr-4">
                                <div class="text-sm text-gray-600">منفذ</div>
                                <div class="text-2xl font-bold text-gray-800">
                                    {{ is_array($accelerations) ? collect($accelerations)->where('status', 'executed')->count() : 0 }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- جدول الترقيات --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="px-6 py-4 border-b bg-indigo-800">
                    <h5 class="text-white font-semibold">قائمة الموظفين المستحقين</h5>
                </div>
                <div class="p-6">
                    @if(isset($accelerations) && count($accelerations) > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">ت</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">اسم الموظف</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">رقم الموظف</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الدرجة الحالية</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">المرحلة الحالية</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الدرجة المستهدفة</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">المرحلة المستهدفة</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">نوع التسريع</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">تاريخ الاستحقاق</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الحالة</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($accelerations as $index => $acceleration)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 whitespace-nowrap">{{ $index + 1 }}</td>
                                            <td class="px-4 py-3">
                                                <span class="font-semibold text-gray-800">
                                                    {{ $acceleration['employee_name'] ?? $acceleration['employee']->full_name ?? '-' }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                {{ $acceleration['employee_job_number'] ?? $acceleration['employee']->job_number ?? '-' }}
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                {{ $acceleration['current_job_grade'] ?? '-' }}
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                {{ $acceleration['current_career_stage'] ?? '-' }}
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="font-semibold text-green-700">
                                                    {{ $acceleration['target_job_grade'] ?? '-' }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="font-semibold text-green-700">
                                                    {{ $acceleration['target_career_stage'] ?? '-' }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                @if(isset($acceleration['acceleration_type']))
                                                    @if($acceleration['acceleration_type'] === 'same_category')
                                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                                            نفس الفئة
                                                        </span>
                                                    @elseif($acceleration['acceleration_type'] === 'different_category')
                                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">
                                                            فئة أعلى
                                                        </span>
                                                    @else
                                                        <span>{{ $acceleration['acceleration_type'] }}</span>
                                                    @endif
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                {{ $acceleration['eligible_date'] ?? $acceleration['promotion_date'] ?? '-' }}
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                @if(isset($acceleration['status']))
                                                    @if($acceleration['status'] === 'pending')
                                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                                            قيد الانتظار
                                                        </span>
                                                    @elseif($acceleration['status'] === 'executed')
                                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                            منفذ
                                                        </span>
                                                    @elseif($acceleration['status'] === 'eligible')
                                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                                            مستحق
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-800">
                                                            {{ $acceleration['status'] }}
                                                        </span>
                                                    @endif
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <div class="flex gap-2">
                                                    @if(isset($acceleration['employee_id']))
                                                        <a href="{{ route('hr.academic-placement.show-employee-acceleration', $acceleration['employee_id']) }}"
                                                            class="text-blue-600 hover:text-blue-900 text-xs">
                                                            <i class="fas fa-eye ml-1"></i>
                                                            عرض
                                                        </a>
                                                    @endif

                                                    @if(isset($acceleration['id']) && isset($acceleration['can_execute']) && $acceleration['can_execute'])
                                                        <form method="POST" action="{{ route('hr.academic-placement.execute-acceleration', $acceleration['id']) }}" class="inline">
                                                            @csrf
                                                            <button type="submit"
                                                                onclick="return confirm('هل أنت متأكد من تنفيذ هذه الترقية؟')"
                                                                class="text-green-600 hover:text-green-900 text-xs">
                                                                <i class="fas fa-check-circle ml-1"></i>
                                                                تنفيذ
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
                    @else
                        <div class="flex items-center justify-center p-12 text-gray-500">
                            <div class="text-center">
                                <i class="fas fa-inbox text-6xl mb-4 text-gray-300"></i>
                                <p class="text-lg font-semibold mb-2">لا توجد ترقيات مستحقة حالياً</p>
                                <p class="text-sm">سيتم عرض الموظفين المستحقين للترقية بالتسريع هنا عند توفرهم</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
