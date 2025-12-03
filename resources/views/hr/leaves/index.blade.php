<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('إدارة الإجازات') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded">
                    {{ session('success') }}
                </div>
            @endif

            {{-- أزرار --}}
            <div class="mb-6">
                <a href="{{ route('hr.leaves.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                    <i class="fas fa-plus mr-2"></i>
                    {{ __('إضافة إجازة جديدة') }}
                </a>

                <a href="{{ route('hr.leaves.types.index') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                    <i class="fas fa-list mr-2"></i>
                    {{ __('أنواع الإجازات') }}
                </a>
            </div>

            {{-- الفلاتر --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        {{-- الموظف --}}
                        <div>
                            <label for="employee_id" class="block text-sm font-medium text-gray-700">
                                الموظف
                            </label>
                            <select name="employee_id" id="employee_id"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                                <option value="">الكل</option>
                                @foreach ($employees as $emp)
                                    <option value="{{ $emp->id }}"
                                        {{ request('employee_id') == $emp->id ? 'selected' : '' }}>
                                        {{ $emp->full_name }} - {{ $emp->job_number }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- نوع الإجازة --}}
                        <div>
                            <label for="leave_type_id" class="block text-sm font-medium text-gray-700">
                                نوع الإجازة
                            </label>
                            <select name="leave_type_id" id="leave_type_id"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                                <option value="">الكل</option>
                                @foreach ($leaveTypes as $type)
                                    <option value="{{ $type->id }}"
                                        {{ request('leave_type_id') == $type->id ? 'selected' : '' }}>
                                        {{ $type->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- الحالة --}}
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700">
                                الحالة
                            </label>
                            <select name="status" id="status"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                                <option value="">الكل</option>
                                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>فعّالة
                                </option>
                                <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>
                                    منتهية
                                </option>
                                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>
                                    ملغاة
                                </option>
                            </select>
                        </div>

                        {{-- زر البحث --}}
                        <div class="flex items-end">
                            <button type="submit"
                                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 w-full">
                                بحث
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- الجدول --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if ($leaves->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            #</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            الموظف</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            نوع الإجازة</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            تاريخ البداية</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            تاريخ النهاية / المباشرة</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            المدة (أيام)</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            الحالة</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($leaves as $leave)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $leave->id }}
                                            </td>

                                            <td class="px-6 py-4 text-sm text-gray-900">
                                                {{ $leave->employee->full_name }}<br>
                                                <small class="text-gray-500">{{ $leave->employee->job_number }}</small>
                                            </td>

                                            <td class="px-6 py-4 text-sm text-gray-900">
                                                {{ $leave->leaveType->name }}
                                                @php
                                                    $effectLabel = match ($leave->leaveType->affects_service) {
                                                        'allowance' => 'تؤثر على العلاوة',
                                                        'promotion' => 'تؤثر على الترفيع',
                                                        'both' => 'تؤثر على العلاوة والترفيع',
                                                        default => null,
                                                    };
                                                @endphp
                                                @if ($effectLabel)
                                                    <br>
                                                    <span class="text-xs text-red-600">{{ $effectLabel }}</span>
                                                @endif
                                            </td>

                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $leave->start_date }}
                                            </td>

                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $leave->return_date ?? ($leave->end_date ?? 'لم تنتهِ بعد') }}
                                            </td>

                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $leave->getDurationInDays() }} يوم
                                            </td>

                                            <td class="px-6 py-4 whitespace-nowrap">
                                                @if ($leave->isActive())
                                                    <span
                                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                        فعّالة
                                                    </span>
                                                @elseif ($leave->isCompleted())
                                                    <span
                                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                                        منتهية
                                                    </span>
                                                @elseif ($leave->isCancelled())
                                                    <span
                                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                                        ملغاة
                                                    </span>
                                                @else
                                                    <span
                                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                                        غير معروفة
                                                    </span>
                                                @endif
                                            </td>

                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <a href="{{ route('hr.leaves.show', $leave->id) }}"
                                                    class="text-blue-600 hover:text-blue-900 mr-3">عرض</a>

                                                @if ($leave->isActive())
                                                    <a href="{{ route('hr.leaves.end-form', $leave->id) }}"
                                                        class="text-green-600 hover:text-green-900 mr-3">إنهاء</a>
                                                @endif

                                                <form method="POST"
                                                    action="{{ route('hr.leaves.destroy', $leave->id) }}"
                                                    class="inline" onsubmit="return confirm('هل أنت متأكد من الحذف؟');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="text-red-600 hover:text-red-900">حذف</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4">
                            {{ $leaves->links() }}
                        </div>
                    @else
                        <div class="text-center py-8">
                            <i class="fas fa-calendar-times fa-3x text-gray-400 mb-3"></i>
                            <p class="text-sm text-gray-500">لا توجد إجازات</p>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
