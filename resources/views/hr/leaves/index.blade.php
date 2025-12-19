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

            @if (session('error'))
                <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
                    {{ session('error') }}
                </div>
            @endif

            {{-- ✅ أزرار الإجراءات السريعة --}}
            <div class="mb-6 flex flex-wrap gap-3">
                <x-hr-dashboard-button />

                <a href="{{ route('hr.leaves.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    إضافة إجازة جديدة
                </a>

                <a href="{{ route('hr.leaves.types.index') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 10h16M4 14h16M4 18h16"></path>
                    </svg>
                    أنواع الإجازات
                </a>

                {{-- ✅ روابط سريعة للحالات الخاصة --}}
                <a href="{{ route('hr.leaves.pending-release') }}"
                    class="inline-flex items-center px-4 py-2 bg-yellow-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-yellow-600 transition">
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    في انتظار الانفكاك
                    @if (isset($pendingReleaseCount) && $pendingReleaseCount > 0)
                        <span
                            class="mr-2 px-2 py-0.5 bg-yellow-700 rounded-full text-xs">{{ $pendingReleaseCount }}</span>
                    @endif
                </a>

                <a href="{{ route('hr.leaves.released-not-returned') }}"
                    class="inline-flex items-center px-4 py-2 bg-blue-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-600 transition">
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2">
                        </path>
                    </svg>
                    منفكة - في انتظار المباشرة
                    @if (isset($releasedNotReturnedCount) && $releasedNotReturnedCount > 0)
                        <span
                            class="mr-2 px-2 py-0.5 bg-blue-700 rounded-full text-xs">{{ $releasedNotReturnedCount }}</span>
                    @endif
                </a>
            </div>

            {{-- الفلاتر --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                        {{-- الموظف --}}
                        <div>
                            <label for="employee_id" class="block text-sm font-medium text-gray-700">
                                الموظف
                            </label>
                            <select name="employee_id" id="employee_id"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="">الكل</option>
                                @if ($selectedEmployee)
                                    <option value="{{ $selectedEmployee->id }}" selected>
                                        {{ $selectedEmployee->full_name }} ({{ $selectedEmployee->job_number }})
                                    </option>
                                @endif
                            </select>
                        </div>

                        {{-- نوع الإجازة --}}
                        <div>
                            <label for="leave_type_id" class="block text-sm font-medium text-gray-700">
                                نوع الإجازة
                            </label>
                            <select name="leave_type_id" id="leave_type_id"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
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
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="">الكل</option>
                                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>فعّالة
                                </option>
                                <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>
                                    منتهية</option>
                                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>
                                    ملغاة</option>
                            </select>
                        </div>

                        {{-- ✅ حالة الانفكاك --}}
                        <div>
                            <label for="release_status" class="block text-sm font-medium text-gray-700">
                                حالة الانفكاك
                            </label>
                            <select name="release_status" id="release_status"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="">الكل</option>
                                <option value="pending_release"
                                    {{ request('release_status') == 'pending_release' ? 'selected' : '' }}>
                                    في انتظار الانفكاك
                                </option>
                                <option value="released"
                                    {{ request('release_status') == 'released' ? 'selected' : '' }}>
                                    صدر انفكاك
                                </option>
                            </select>
                        </div>

                        {{-- زر البحث --}}
                        <div class="flex items-end">
                            <button type="submit"
                                class="w-full px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 flex items-center justify-center">
                                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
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
                                            التواريخ</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            المدة</th>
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
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $leave->id }}
                                            </td>

                                            <td class="px-6 py-4 text-sm">
                                                <div class="font-medium text-gray-900">
                                                    {{ $leave->employee->full_name }}</div>
                                                <div class="text-gray-500">{{ $leave->employee->job_number }}</div>
                                            </td>

                                            <td class="px-6 py-4 text-sm">
                                                <div class="font-medium text-gray-900">{{ $leave->leaveType->name }}
                                                </div>
                                                @php
                                                    $effectLabel = match ($leave->leaveType->affects_service) {
                                                        'allowance' => 'تؤثر على العلاوة',
                                                        'promotion' => 'تؤثر على الترفيع',
                                                        'both' => 'تؤثر على العلاوة والترفيع',
                                                        default => null,
                                                    };
                                                @endphp
                                                @if ($effectLabel)
                                                    <div class="text-xs text-red-600 mt-1">{{ $effectLabel }}</div>
                                                @endif
                                            </td>

                                            <td class="px-6 py-4 text-sm">
                                                <div class="space-y-1">
                                                    <div class="flex items-center text-gray-600">
                                                        <span class="text-xs">بداية:</span>
                                                        <span
                                                            class="mr-1 font-medium">{{ $leave->start_date->format('Y-m-d') }}</span>
                                                    </div>

                                                    {{-- ✅ عرض تاريخ الانفكاك إن وُجد --}}
                                                    @if ($leave->hasReleaseOrder())
                                                        <div class="flex items-center text-blue-600">
                                                            <svg class="w-3 h-3 ml-1" fill="currentColor"
                                                                viewBox="0 0 20 20">
                                                                <path fill-rule="evenodd"
                                                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z"
                                                                    clip-rule="evenodd"></path>
                                                            </svg>
                                                            <span class="text-xs">انفكاك:</span>
                                                            <span
                                                                class="mr-1 font-medium">{{ $leave->release_date->format('Y-m-d') }}</span>
                                                        </div>
                                                    @else
                                                        <div class="text-xs text-yellow-600">⏳ لم يصدر انفكاك</div>
                                                    @endif

                                                    @if ($leave->return_date)
                                                        <div class="flex items-center text-green-600">
                                                            <span class="text-xs">مباشرة:</span>
                                                            <span
                                                                class="mr-1 font-medium">{{ $leave->return_date->format('Y-m-d') }}</span>
                                                        </div>
                                                    @endif
                                                </div>
                                            </td>

                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                @if ($leave->hasReleaseOrder())
                                                    <div class="font-medium text-gray-900">
                                                        {{ $leave->getDurationInDays() }} يوم</div>
                                                    <div class="text-xs text-gray-500">
                                                        (~{{ $leave->getDurationInMonths() }} شهر)</div>
                                                    @if ($leave->leaveType->affects_service !== 'none')
                                                        <div class="text-xs text-red-600 mt-1">
                                                            مؤثر: {{ $leave->getExcludedMonths() }} شهر
                                                        </div>
                                                    @endif
                                                @else
                                                    <span class="text-xs text-gray-400">في انتظار الانفكاك</span>
                                                @endif
                                            </td>

                                            <td class="px-6 py-4 whitespace-nowrap">
                                                @if ($leave->isActive())
                                                    @if (!$leave->hasReleaseOrder())
                                                        <span
                                                            class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                                            في انتظار الانفكاك
                                                        </span>
                                                    @else
                                                        <span
                                                            class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                                            منفك - في انتظار المباشرة
                                                        </span>
                                                    @endif
                                                @elseif ($leave->isCompleted())
                                                    <span
                                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                        منتهية
                                                    </span>
                                                @elseif ($leave->isCancelled())
                                                    <span
                                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                                        ملغاة
                                                    </span>
                                                @endif
                                            </td>

                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex items-center gap-3">
                                                    <a href="{{ route('hr.leaves.show', $leave->id) }}"
                                                        class="text-blue-600 hover:text-blue-900"
                                                        title="عرض التفاصيل">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z">
                                                            </path>
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z">
                                                            </path>
                                                        </svg>
                                                    </a>

                                                    @if ($leave->isActive())
                                                        @if (!$leave->hasReleaseOrder())
                                                            <a href="{{ route('hr.leaves.release-form', $leave->id) }}"
                                                                class="text-blue-600 hover:text-blue-900"
                                                                title="إصدار انفكاك">
                                                                <svg class="w-5 h-5" fill="none"
                                                                    stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round"
                                                                        stroke-linejoin="round" stroke-width="2"
                                                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2">
                                                                    </path>
                                                                </svg>
                                                            </a>
                                                        @else
                                                            <a href="{{ route('hr.leaves.end-form', $leave->id) }}"
                                                                class="text-green-600 hover:text-green-900"
                                                                title="تسجيل المباشرة">
                                                                <svg class="w-5 h-5" fill="none"
                                                                    stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round"
                                                                        stroke-linejoin="round" stroke-width="2"
                                                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z">
                                                                    </path>
                                                                </svg>
                                                            </a>
                                                        @endif
                                                    @endif

                                                    <form method="POST"
                                                        action="{{ route('hr.leaves.destroy', $leave->id) }}"
                                                        class="inline"
                                                        onsubmit="return confirm('هل أنت متأكد من الحذف؟');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-red-600 hover:text-red-900"
                                                            title="حذف">
                                                            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                                viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="2"
                                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                                </path>
                                                            </svg>
                                                        </button>
                                                    </form>
                                                </div>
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
                        <div class="text-center py-12">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                </path>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">لا توجد إجازات</h3>
                            <p class="mt-1 text-sm text-gray-500">ابدأ بإضافة إجازة جديدة</p>
                            <div class="mt-6">
                                <a href="{{ route('hr.leaves.create') }}"
                                    class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 4v16m8-8H4"></path>
                                    </svg>
                                    إضافة إجازة
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>

        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <style>
            .select2-container--default .select2-selection--single {
                height: 38px;
                border: 1px solid #d1d5db;
                border-radius: 0.375rem;
            }

            .select2-container--default .select2-selection--single .select2-selection__rendered {
                line-height: 36px;
                padding-right: 12px;
            }

            .select2-container--default .select2-selection--single .select2-selection__arrow {
                height: 36px;
            }

            .select2-container {
                width: 100% !important;
            }
        </style>

        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <script>
            $(document).ready(function() {
                $('#employee_id').select2({
                    placeholder: 'ابحث عن موظف...',
                    allowClear: true,
                    dir: 'rtl',
                    language: {
                        inputTooShort: function() {
                            return 'الرجاء إدخال حرفين على الأقل للبحث';
                        },
                        searching: function() {
                            return 'جاري البحث...';
                        },
                        noResults: function() {
                            return 'لا توجد نتائج';
                        },
                        errorLoading: function() {
                            return 'خطأ في تحميل النتائج';
                        }
                    },
                    ajax: {
                        url: '{{ route('hr.employees.search') }}',
                        dataType: 'json',
                        delay: 250,
                        data: function(params) {
                            return {
                                q: params.term
                            };
                        },
                        processResults: function(data) {
                            return {
                                results: data.map(function(employee) {
                                    return {
                                        id: employee.id,
                                        text: employee.full_name + ' (' + employee.job_number + ')'
                                    };
                                })
                            };
                        },
                        cache: true
                    },
                    minimumInputLength: 2
                });
            });
        </script>

</x-app-layout>
