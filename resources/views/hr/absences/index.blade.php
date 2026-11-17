<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            إدارة الغيابات
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- رسائل النجاح والخطأ --}}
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
               {{-- أزرار الإجراءات --}}
           <div class="mb-6 flex gap-4">
                <x-hr-dashboard-button />
                <a href="{{ route('hr.absences.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 transition">
                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    إضافة غياب جديد
                </a>
            </div>
            {{-- بانر علوي مع إحصائيات --}}
            <div class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    إحصائيات الغيابات
                </h3>
                <div class="flex flex-wrap gap-3 mt-3">
                    <span class="px-4 py-2 rounded-full bg-blue-100 text-blue-800 font-semibold text-sm">
                        نشط: {{ $activeCount }}
                    </span>
                    <span class="px-4 py-2 rounded-full bg-green-100 text-green-800 font-semibold text-sm">
                        منتهي: {{ $completedCount }}
                    </span>
                    <span class="px-4 py-2 rounded-full bg-red-100 text-red-800 font-semibold text-sm">
                        ملغي: {{ $cancelledCount }}
                    </span>
                </div>
            </div>



            {{-- الفلاتر --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-md font-semibold mb-4 border-b pb-2">
                        🔍 البحث والفلترة
                    </h3>

                    <form method="GET" action="{{ route('hr.absences.index') }}" id="filterForm">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">الموظف</label>

                                {{-- حقل البحث --}}
                                <input type="text" id="employee-search-filter"
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    placeholder="ابحث باسم الموظف..."
                                    autocomplete="off">

                                {{-- الحقل المخفي لـ employee_id --}}
                                <input type="hidden" name="employee_id" id="employee_id_filter" value="{{ request('employee_id') }}">

                                {{-- نتائج البحث --}}
                                <div id="search-results-filter" class="hidden mt-2 relative z-10">
                                    <div class="border rounded-md max-h-48 overflow-y-auto bg-white shadow-lg">
                                        <div id="results-container-filter"></div>
                                    </div>
                                </div>

                                {{-- عرض الموظف المختار --}}
                                @if(request('employee_id'))
                                    @php
                                        $selectedEmployee = \App\Models\Basic\Employee\Employee::find(request('employee_id'));
                                    @endphp
                                    @if($selectedEmployee)
                                        <div class="mt-2 p-2 bg-blue-50 border border-blue-200 rounded-md text-sm">
                                            <div class="flex items-center justify-between">
                                                <span>{{ $selectedEmployee->full_name }}</span>
                                                <button type="button" onclick="clearFilterEmployee()"
                                                    class="text-red-600 hover:text-red-800">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                                @endif
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">الحالة</label>
                                <select name="status" class="w-full border-gray-300 rounded-md shadow-sm">
                                    <option value="">الكل</option>
                                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>نشط</option>
                                    <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>منتهي</option>
                                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>ملغي</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">من تاريخ</label>
                                <input type="date" name="start_date" value="{{ request('start_date') }}"
                                    class="w-full border-gray-300 rounded-md shadow-sm">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">إلى تاريخ</label>
                                <input type="date" name="end_date" value="{{ request('end_date') }}"
                                    class="w-full border-gray-300 rounded-md shadow-sm">
                            </div>
                        </div>

                        <div class="mt-4 flex gap-2">
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                                بحث
                            </button>
                            <a href="{{ route('hr.absences.index') }}" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">
                                مسح الفلاتر
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- جدول الغيابات --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                        📋 قائمة الغيابات
                    </h3>

                    @if($absences->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الموظف</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الفترة</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الأيام</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">رقم الأمر</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الحالة</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($absences as $absence)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 text-sm">
                                                <div class="font-semibold">{{ $absence->employee->full_name }}</div>
                                                <div class="text-xs text-gray-500">{{ $absence->employee->job_number }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-sm">
                                                من {{ $absence->start_date->format('Y-m-d') }}<br>
                                                إلى {{ $absence->end_date->format('Y-m-d') }}
                                            </td>
                                            <td class="px-4 py-3 text-sm">
                                                <span class="font-bold text-blue-600">{{ $absence->total_days }}</span> يوم
                                                <br>
                                                <span class="text-xs text-gray-500">({{ number_format($absence->excluded_months, 2) }} شهر)</span>
                                            </td>
                                            <td class="px-4 py-3 text-sm">
                                                {{ $absence->absence_order_number }}
                                            </td>
                                            <td class="px-4 py-3 text-sm">
                                                @if($absence->status == 'active')
                                                    <span class="px-2 py-1 rounded-full bg-blue-100 text-blue-800 text-xs font-semibold">نشط</span>
                                                @elseif($absence->status == 'completed')
                                                    <span class="px-2 py-1 rounded-full bg-green-100 text-green-800 text-xs font-semibold">منتهي</span>
                                                @else
                                                    <span class="px-2 py-1 rounded-full bg-red-100 text-red-800 text-xs font-semibold">ملغي</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-sm">
                                                <a href="{{ route('hr.absences.show', $absence->id) }}"
                                                    class="text-blue-600 hover:text-blue-800 ml-2">عرض</a>

                                                @if($absence->isActive())
                                                    <a href="{{ route('hr.absences.complete-form', $absence->id) }}"
                                                        class="text-green-600 hover:text-green-800 ml-2">إنهاء</a>
                                                    <a href="{{ route('hr.absences.cancel-form', $absence->id) }}"
                                                        class="text-red-600 hover:text-red-800">إلغاء</a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Pagination --}}
                        <div class="mt-4">
                            {{ $absences->links() }}
                        </div>
                    @else
                        <p class="text-center text-gray-500 py-8">لا توجد غيابات مسجلة</p>
                    @endif
                </div>
            </div>

        </div>
    </div>

    @push('scripts')
    <script>
        // ========== البحث عن الموظفين للفلترة ==========
        let searchTimeoutFilter;
        const searchInputFilter = document.getElementById('employee-search-filter');
        const resultsContainerFilter = document.getElementById('results-container-filter');
        const searchResultsFilter = document.getElementById('search-results-filter');
        const employeeIdInputFilter = document.getElementById('employee_id_filter');

        if (searchInputFilter) {
            searchInputFilter.addEventListener('input', function() {
                const query = this.value.trim();

                clearTimeout(searchTimeoutFilter);

                if (query.length < 2) {
                    searchResultsFilter.classList.add('hidden');
                    return;
                }

                searchResultsFilter.classList.remove('hidden');

                searchTimeoutFilter = setTimeout(() => {
                    fetch(`{{ route('hr.employee-details.search') }}?q=${encodeURIComponent(query)}`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.length === 0) {
                                resultsContainerFilter.innerHTML = `
                                    <div class="p-3 text-center text-gray-500 text-sm">
                                        لا توجد نتائج
                                    </div>
                                `;
                            } else {
                                resultsContainerFilter.innerHTML = data.map(employee => `
                                    <div onclick="selectFilterEmployee(${employee.id}, '${employee.full_name}')"
                                         class="block p-3 hover:bg-gray-50 border-b last:border-b-0 cursor-pointer">
                                        <div class="font-semibold text-gray-900 text-sm">${employee.full_name}</div>
                                        <div class="text-xs text-gray-600">رقم الوظيفة: ${employee.job_number}</div>
                                    </div>
                                `).join('');
                            }
                        })
                        .catch(error => {
                            console.error('خطأ في البحث:', error);
                            resultsContainerFilter.innerHTML = `
                                <div class="p-3 text-center text-red-500 text-sm">
                                    حدث خطأ أثناء البحث
                                </div>
                            `;
                        });
                }, 300);
            });

            // إخفاء النتائج عند النقر خارجها
            document.addEventListener('click', function(event) {
                if (!searchInputFilter.contains(event.target) && !searchResultsFilter.contains(event.target)) {
                    searchResultsFilter.classList.add('hidden');
                }
            });
        }

        // اختيار موظف للفلترة
        function selectFilterEmployee(id, name) {
            employeeIdInputFilter.value = id;
            searchInputFilter.value = name;
            searchResultsFilter.classList.add('hidden');

            // إرسال النموذج تلقائياً
            document.getElementById('filterForm').submit();
        }

        // مسح الموظف من الفلتر
        function clearFilterEmployee() {
            employeeIdInputFilter.value = '';
            searchInputFilter.value = '';
            document.getElementById('filterForm').submit();
        }
    </script>
    @endpush
</x-app-layout>
