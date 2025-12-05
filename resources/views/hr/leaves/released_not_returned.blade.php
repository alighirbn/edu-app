<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('الإجازات المنفكة - في انتظار المباشرة') }}
            </h2>
            <a href="{{ route('hr.leaves.index') }}" class="px-4 py-2 bg-gray-300 rounded-md hover:bg-gray-400">
                رجوع للقائمة الرئيسية
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">

                    @if ($leaves->count() > 0)
                        <div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                            <p class="text-blue-800">
                                <strong>{{ $leaves->count() }}</strong> إجازة منفكة في انتظار إصدار أمر المباشرة
                            </p>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            الموظف
                                        </th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            نوع الإجازة
                                        </th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            تاريخ الانفكاك
                                        </th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            المدة حتى الآن
                                        </th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            رقم أمر الانفكاك
                                        </th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            الإجراءات
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($leaves as $leave)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div>
                                                    <div class="font-medium text-gray-900">
                                                        {{ $leave->employee->full_name }}
                                                    </div>
                                                    <div class="text-sm text-gray-500">
                                                        {{ $leave->employee->job_number }}
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div>
                                                    {{ $leave->leaveType->name }}
                                                    @if ($leave->leaveType->affects_service !== 'none')
                                                        <span class="block text-xs text-red-600 mt-1">
                                                            @if ($leave->leaveType->affects_service === 'both')
                                                                (تؤثر على العلاوة والترفيع)
                                                            @elseif($leave->leaveType->affects_service === 'allowance')
                                                                (تؤثر على العلاوة)
                                                            @else
                                                                (تؤثر على الترفيع)
                                                            @endif
                                                        </span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                                {{ $leave->release_date->format('Y-m-d') }}
                                                <span class="text-xs text-gray-500 block">
                                                    منذ {{ $leave->release_date->diffForHumans() }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                <div class="font-medium text-gray-900">
                                                    {{ $leave->getDurationInDays() }} يوم
                                                </div>
                                                <div class="text-xs text-gray-500">
                                                    (~{{ $leave->getDurationInMonths() }} شهر)
                                                </div>
                                                @if ($leave->leaveType->affects_service !== 'none')
                                                    <div class="text-xs text-red-600 mt-1">
                                                        مؤثر: {{ $leave->getExcludedMonths() }} شهر
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                {{ $leave->release_order_number }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                <div class="flex gap-2">
                                                    <a href="{{ route('hr.leaves.end-form', $leave->id) }}"
                                                        class="px-3 py-1 bg-green-600 text-white rounded hover:bg-green-700">
                                                        تسجيل المباشرة
                                                    </a>
                                                    <a href="{{ route('hr.leaves.show', $leave->id) }}"
                                                        class="px-3 py-1 bg-gray-300 rounded hover:bg-gray-400">
                                                        التفاصيل
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- ملخص الإحصائيات --}}
                        <div class="mt-6 grid grid-cols-3 gap-4">
                            @php
                                $totalDays = $leaves->sum(fn($l) => $l->getDurationInDays());
                                $totalMonths = $leaves->sum(fn($l) => $l->getDurationInMonths());
                                $totalExcluded = $leaves->sum(fn($l) => $l->getExcludedMonths());
                            @endphp

                            <div class="bg-gray-50 p-4 rounded-lg">
                                <div class="text-sm text-gray-600">إجمالي الأيام</div>
                                <div class="text-2xl font-bold text-gray-900">{{ $totalDays }}</div>
                            </div>

                            <div class="bg-gray-50 p-4 rounded-lg">
                                <div class="text-sm text-gray-600">إجمالي الأشهر</div>
                                <div class="text-2xl font-bold text-gray-900">{{ round($totalMonths, 1) }}</div>
                            </div>

                            <div class="bg-red-50 p-4 rounded-lg">
                                <div class="text-sm text-red-600">الأشهر المستثناة (المؤثرة)</div>
                                <div class="text-2xl font-bold text-red-900">{{ round($totalExcluded, 1) }}</div>
                            </div>
                        </div>
                    @else
                        <div class="text-center py-12">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">لا توجد إجازات منفكة في انتظار المباشرة
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">جميع الإجازات المنفكة تم تسجيل مباشرتها</p>
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
