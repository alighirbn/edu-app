<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('العقوبات') }}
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

            <!-- زر إضافة -->
            <div class="mb-6 flex gap-4">
                <x-hr-dashboard-button />

                <a href="{{ route('hr.penalties.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 transition">
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    {{ __('إضافة عقوبة') }}
                </a>
            </div>

            <!-- فلاتر -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <form method="GET" class="flex flex-col md:flex-row gap-4 items-end">
                        <div class="flex-1 w-full">
                            <x-input-label for="employee_id" :value="__('الموظف')" />
                            <select id="employee_id" name="employee_id"
                                class="select2-employee-filter block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">{{ __('الكل') }}</option>

                                @if (request('employee_id'))
                                    @php
                                        $selectedEmployee = \App\Models\Basic\Employee\Employee::find(
                                            request('employee_id'),
                                        );
                                    @endphp
                                    @if ($selectedEmployee)
                                        <option value="{{ $selectedEmployee->id }}" selected>
                                            {{ $selectedEmployee->full_name }} ({{ $selectedEmployee->job_number }})
                                        </option>
                                    @endif
                                @endif
                            </select>
                        </div>

                        <div class="w-full md:w-48">
                            <x-input-label for="status" :value="__('الحالة')" />
                            <select id="status" name="status"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">{{ __('الكل') }}</option>
                                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>نافذة
                                </option>
                                <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>استنفدت
                                    أثرها</option>
                                <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>
                                    ملغاة</option>
                            </select>
                        </div>

                        <div class="flex items-center">
                            <label class="flex items-center">
                                <input type="checkbox" name="active_only" value="1"
                                    {{ request()->boolean('active_only') ? 'checked' : '' }}
                                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                <span class="mr-2 text-sm text-gray-700">{{ __('النافذة فقط') }}</span>
                            </label>
                        </div>

                        <div class="flex gap-2">
                            <x-primary-button>{{ __('بحث') }}</x-primary-button>
                            @if (request()->anyFilled(['employee_id', 'status', 'active_only']))
                                <a href="{{ route('hr.penalties.index') }}"
                                    class="inline-flex items-center px-4 py-2 bg-gray-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-600 transition">
                                    {{ __('إعادة تعيين') }}
                                </a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            <!-- الجدول -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if ($penalties->count() > 0)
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
                                            نوع العقوبة</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            تاريخ العقوبة</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            التأخير</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            الحالة</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($penalties as $penalty)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $penalty->id }}
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-900">
                                                <div class="font-medium">{{ $penalty->employee->full_name }}</div>
                                                <div class="text-gray-500 text-xs">{{ $penalty->employee->job_number }}
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-900">
                                                <div>{{ $penalty->penaltyType->penalty_name }}</div>
                                                @if ($penalty->salary_cut_days)
                                                    <div class="text-xs text-gray-500">({{ $penalty->salary_cut_days }}
                                                        أيام)</div>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $penalty->penalty_date->format('Y-m-d') }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                <span
                                                    class="font-semibold text-red-600">{{ $penalty->calculated_delay_months }}
                                                    شهر</span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                @if ($penalty->isCancelled())
                                                    <span
                                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                                        ملغاة
                                                    </span>
                                                @elseif($penalty->isActive())
                                                    <span
                                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                                        نافذة
                                                    </span>
                                                @elseif($penalty->isExpired())
                                                    <span
                                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                        استنفدت أثرها
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex items-center gap-2">
                                                    <a href="{{ route('hr.penalties.show', $penalty->id) }}"
                                                        class="text-blue-600 hover:text-blue-900" title="عرض التفاصيل">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                        </svg>
                                                    </a>

                                                    @if ($penalty->isActive())
                                                        <a href="{{ route('hr.penalties.cancel-form', $penalty->id) }}"
                                                            class="text-orange-600 hover:text-orange-900"
                                                            title="إلغاء عادي">
                                                            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                                viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                            </svg>
                                                        </a>

                                                        @if ($penalty->canBeCancelledByAppreciation())
                                                            <a href="{{ route('hr.penalties.cancel-by-appreciation-form', $penalty->id) }}"
                                                                class="text-green-600 hover:text-green-900"
                                                                title="إلغاء بالشكر (المادة 21)">
                                                                <svg class="w-5 h-5" fill="none"
                                                                    stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round"
                                                                        stroke-linejoin="round" stroke-width="2"
                                                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                                </svg>
                                                            </a>
                                                        @endif
                                                    @endif

                                                    <form method="POST"
                                                        action="{{ route('hr.penalties.destroy', $penalty->id) }}"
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
                                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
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
                            {{ $penalties->links() }}
                        </div>
                    @else
                        <div class="text-center py-12">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <p class="mt-2 text-sm text-gray-500">لا توجد عقوبات</p>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>

    @push('styles')
        <!-- Select2 CSS -->
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

        <style>
            .select2-container {
                width: 100% !important;
            }

            .select2-container--default .select2-selection--single {
                height: 42px;
                padding: 6px 12px;
                border: 1px solid #d1d5db;
                border-radius: 0.375rem;
            }

            .select2-container--default .select2-selection--single .select2-selection__rendered {
                line-height: 28px;
            }

            .select2-container--default .select2-selection--single .select2-selection__arrow {
                height: 40px;
            }

            .select2-dropdown {
                border: 1px solid #d1d5db;
                border-radius: 0.375rem;
            }

            .select2-results__option {
                padding: 8px 12px;
            }
        </style>
    @endpush

    @push('scripts')
        <!-- jQuery (إذا لم يكن موجود في الـ layout) -->
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

        <!-- Select2 JS -->
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

        <script>
            $(document).ready(function() {
                $('.select2-employee-filter').select2({
                    placeholder: 'الكل أو ابحث عن موظف بالاسم أو رقم الوظيفة...',
                    allowClear: true,
                    dir: 'rtl',
                    ajax: {
                        url: '{{ route('hr.employees.search') }}',
                        dataType: 'json',
                        delay: 250,
                        data: function(params) {
                            return {
                                q: params.term,
                                page: params.page || 1
                            };
                        },
                        processResults: function(data) {
                            return {
                                results: data
                            };
                        },
                        cache: true
                    },
                    minimumInputLength: 2,
                    language: {
                        inputTooShort: function() {
                            return 'أدخل حرفين على الأقل للبحث';
                        },
                        searching: function() {
                            return 'جاري البحث...';
                        },
                        noResults: function() {
                            return 'لم يتم العثور على نتائج';
                        }
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
