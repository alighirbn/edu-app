<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            إضافة غياب جديد
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- رسائل الأخطاء --}}
            @if ($errors->any())
                <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- النموذج الرئيسي --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                        📋 بيانات الغياب
                    </h3>

                    <form method="POST" action="{{ route('hr.absences.store') }}" id="absenceForm">
                        @csrf

                        {{-- اختيار الموظف --}}
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                الموظف <span class="text-red-500">*</span>
                            </label>

                            {{-- حقل البحث --}}
                            <input type="text" id="employee-search"
                                class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                placeholder="ابحث باسم الموظف أو الرقم الوظيفي..." autocomplete="off"
                                value="{{ old('employee_name', $employee?->full_name) }}">

                            {{-- الحقل المخفي لـ employee_id --}}
                            <input type="hidden" name="employee_id" id="employee_id"
                                value="{{ old('employee_id', $employee?->id) }}" required>

                            {{-- نتائج البحث --}}
                            <div id="search-results" class="hidden mt-2">
                                <div class="border rounded-md max-h-64 overflow-y-auto bg-white shadow-lg">
                                    <div id="results-container"></div>
                                </div>
                            </div>

                            {{-- حالة التحميل --}}
                            <div id="loading-state" class="hidden mt-2 text-center text-gray-500 text-sm">
                                <svg class="animate-spin h-4 w-4 inline" xmlns="http://www.w3.org/2000/svg"
                                    fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10"
                                        stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                    </path>
                                </svg>
                                <span class="mr-2">جاري البحث...</span>
                            </div>

                            {{-- عرض الموظف المختار --}}
                            <div id="selected-employee"
                                class="hidden mt-2 p-3 bg-blue-50 border border-blue-200 rounded-md">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="font-semibold text-blue-900" id="selected-name"></div>
                                        <div class="text-sm text-blue-700" id="selected-details"></div>
                                    </div>
                                    <button type="button" onclick="clearSelectedEmployee()"
                                        class="text-red-600 hover:text-red-800">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- التواريخ --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    تاريخ بداية الغياب <span class="text-red-500">*</span>
                                </label>
                                <input type="date" name="start_date" id="start_date" required
                                    value="{{ old('start_date') }}"
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    تاريخ نهاية الغياب <span class="text-red-500">*</span>
                                </label>
                                <input type="date" name="end_date" id="end_date" required
                                    value="{{ old('end_date') }}"
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>
                        </div>

                        {{-- التقويم التفاعلي --}}
                        <div
                            class="mb-6 bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 rounded-lg">
                            <h4 class="text-md font-semibold mb-3 flex items-center">
                                <svg class="w-5 h-5 mr-2 text-blue-600" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                    </path>
                                </svg>
                                تقويم الأيام - انقر لاستثناء أيام (جمعة، سبت، عطلات)
                            </h4>

                            {{-- عداد الأيام --}}
                            <div class="mb-4 p-4 bg-white rounded-md shadow-sm">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                                    <div class="flex items-center">
                                        <span class="font-semibold text-gray-700">إجمالي الأيام:</span>
                                        <span id="totalDays" class="mr-2 text-blue-600 font-bold">0</span>
                                    </div>
                                    <div class="flex items-center">
                                        <span class="font-semibold text-gray-700">الأيام المستثناة:</span>
                                        <span id="excludedCount" class="mr-2 text-red-600 font-bold">0</span>
                                    </div>
                                    <div class="flex items-center">
                                        <span class="font-semibold text-green-700">أيام الغياب الفعلية:</span>
                                        <span id="actualDays" class="mr-2 text-green-600 font-bold">0</span>
                                    </div>
                                </div>
                            </div>

                            {{-- التقويم --}}
                            <div id="calendar" class="grid grid-cols-7 gap-2 text-center">
                                <div class="text-xs font-semibold text-gray-600 p-2">الأحد</div>
                                <div class="text-xs font-semibold text-gray-600 p-2">الاثنين</div>
                                <div class="text-xs font-semibold text-gray-600 p-2">الثلاثاء</div>
                                <div class="text-xs font-semibold text-gray-600 p-2">الأربعاء</div>
                                <div class="text-xs font-semibold text-gray-600 p-2">الخميس</div>
                                <div class="text-xs font-semibold text-gray-600 p-2">الجمعة</div>
                                <div class="text-xs font-semibold text-gray-600 p-2">السبت</div>
                            </div>
                            <div id="calendarDays" class="grid grid-cols-7 gap-2 mt-2"></div>

                            <p class="text-xs text-gray-600 mt-3">
                                💡 <strong>ملاحظة:</strong> الأيام المميزة بالأصفر هي جمعة وسبت (اقتراح). انقر على أي
                                يوم لاستثنائه أو إلغاء استثنائه.
                            </p>
                        </div>

                        {{-- الحقل المخفي للأيام المستثناة --}}
                        <input type="hidden" name="excluded_dates" id="excluded_dates" value="">

                        {{-- بيانات الأمر الإداري --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    رقم أمر الغياب <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="absence_order_number" required
                                    value="{{ old('absence_order_number') }}" placeholder="مثال: غ-001/2024"
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    تاريخ أمر الغياب <span class="text-red-500">*</span>
                                </label>
                                <input type="date" name="absence_order_date" required
                                    value="{{ old('absence_order_date') }}"
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>
                        </div>

                        {{-- ملاحظات --}}
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                ملاحظات
                            </label>
                            <textarea name="notes" rows="3"
                                class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                placeholder="ملاحظات إضافية (اختياري)">{{ old('notes') }}</textarea>
                        </div>

                        {{-- أزرار الإجراءات --}}
                        <div class="flex gap-3">
                            <button type="submit"
                                class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition">
                                حفظ الغياب
                            </button>
                            <a href="{{ route('hr.absences.index') }}"
                                class="px-6 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition">
                                إلغاء
                            </a>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>

    <script>
        let excludedDates = [];
        let startDate = null;
        let endDate = null;

        // ========== البحث عن الموظفين ==========
        let searchTimeout;
        const searchInput = document.getElementById('employee-search');
        const resultsContainer = document.getElementById('results-container');
        const searchResults = document.getElementById('search-results');
        const loadingState = document.getElementById('loading-state');
        const selectedEmployeeDiv = document.getElementById('selected-employee');
        const employeeIdInput = document.getElementById('employee_id');

        // عند كتابة في حقل البحث
        searchInput.addEventListener('input', function() {
            const query = this.value.trim();

            clearTimeout(searchTimeout);

            if (query.length < 2) {
                searchResults.classList.add('hidden');
                loadingState.classList.add('hidden');
                return;
            }

            // إظهار حالة التحميل
            loadingState.classList.remove('hidden');
            searchResults.classList.add('hidden');

            searchTimeout = setTimeout(() => {
                fetch(`{{ route('hr.employee-details.search') }}?q=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(data => {
                        loadingState.classList.add('hidden');

                        if (data.length === 0) {
                            resultsContainer.innerHTML = `
                                <div class="p-4 text-center text-gray-500">
                                    لا توجد نتائج
                                </div>
                            `;
                        } else {
                            resultsContainer.innerHTML = data.map(employee => `
                                <div onclick="selectEmployee(${employee.id}, '${employee.full_name}', '${employee.job_number}', '${employee.job_title || 'غير محدد'}', '${employee.job_grade || ''}', '${employee.career_stage || ''}')"
                                     class="block p-3 hover:bg-gray-50 border-b last:border-b-0 cursor-pointer">
                                    <div class="flex items-center justify-between">
                                        <div class="flex-1">
                                            <div class="font-semibold text-gray-900">${employee.full_name}</div>
                                            <div class="text-sm text-gray-600 mt-1">
                                                <span class="inline-block ml-4">
                                                    <span class="text-gray-500">رقم الوظيفة:</span> ${employee.job_number}
                                                </span>
                                                <span class="inline-block ml-4">
                                                    <span class="text-gray-500">المسمى:</span> ${employee.job_title || 'غير محدد'}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `).join('');
                        }

                        searchResults.classList.remove('hidden');
                    })
                    .catch(error => {
                        console.error('خطأ في البحث:', error);
                        loadingState.classList.add('hidden');
                        resultsContainer.innerHTML = `
                            <div class="p-4 text-center text-red-500">
                                حدث خطأ أثناء البحث
                            </div>
                        `;
                        searchResults.classList.remove('hidden');
                    });
            }, 300);
        });

        // اختيار موظف
        function selectEmployee(id, name, jobNumber, jobTitle, jobGrade, careerStage) {
            employeeIdInput.value = id;
            searchInput.value = name;

            document.getElementById('selected-name').textContent = name;
            document.getElementById('selected-details').textContent = `رقم الوظيفة: ${jobNumber} | ${jobTitle}`;

            selectedEmployeeDiv.classList.remove('hidden');
            searchResults.classList.add('hidden');
        }

        // مسح الموظف المختار
        function clearSelectedEmployee() {
            employeeIdInput.value = '';
            searchInput.value = '';
            selectedEmployeeDiv.classList.add('hidden');
        }

        // إخفاء النتائج عند النقر خارجها
        document.addEventListener('click', function(event) {
            if (!searchInput.contains(event.target) && !searchResults.contains(event.target)) {
                searchResults.classList.add('hidden');
            }
        });

        // عرض الموظف المختار مسبقاً (في حالة old values)
        @if (old('employee_id', $employee?->id))
            selectedEmployeeDiv.classList.remove('hidden');
            document.getElementById('selected-name').textContent = '{{ old('employee_name', $employee?->full_name) }}';
            document.getElementById('selected-details').textContent =
                'رقم الوظيفة: {{ old('employee_job_number', $employee?->job_number) }}';
        @endif

        // ========== التقويم ==========
        // عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            const startInput = document.getElementById('start_date');
            const endInput = document.getElementById('end_date');

            startInput.addEventListener('change', updateCalendar);
            endInput.addEventListener('change', updateCalendar);

            // تحديث التقويم إذا كانت هناك قيم قديمة
            if (startInput.value && endInput.value) {
                updateCalendar();
            }
        });

        function updateCalendar() {
            const startInput = document.getElementById('start_date');
            const endInput = document.getElementById('end_date');

            if (!startInput.value || !endInput.value) {
                document.getElementById('calendarDays').innerHTML =
                    '<p class="col-span-7 text-center text-gray-500 py-4">اختر تاريخ البداية والنهاية أولاً</p>';
                return;
            }

            startDate = new Date(startInput.value);
            endDate = new Date(endInput.value);

            if (startDate > endDate) {
                alert('تاريخ النهاية يجب أن يكون بعد أو يساوي تاريخ البداية');
                return;
            }

            // مسح الأيام المستثناة السابقة
            excludedDates = [];

            // رسم التقويم
            renderCalendar();
            updateCounters();
        }

        function renderCalendar() {
            const calendarDays = document.getElementById('calendarDays');
            calendarDays.innerHTML = '';

            const current = new Date(startDate);
            const firstDay = current.getDay(); // 0 = Sunday

            // إضافة مساحات فارغة للأيام قبل اليوم الأول
            for (let i = 0; i < firstDay; i++) {
                const emptyDiv = document.createElement('div');
                calendarDays.appendChild(emptyDiv);
            }

            // إضافة جميع الأيام
            while (current <= endDate) {
                const dayDiv = document.createElement('div');
                const dateStr = current.toISOString().split('T')[0];
                const dayOfWeek = current.getDay();

                dayDiv.className = 'p-3 rounded-md cursor-pointer border-2 transition text-sm font-semibold';
                dayDiv.textContent = current.getDate();
                dayDiv.dataset.date = dateStr;

                // تلوين الجمعة والسبت بالأصفر (اقتراح)
                if (dayOfWeek === 5 || dayOfWeek === 6) { // Friday or Saturday
                    dayDiv.classList.add('bg-yellow-100', 'border-yellow-300', 'text-yellow-800');
                } else {
                    dayDiv.classList.add('bg-white', 'border-gray-300', 'text-gray-700');
                }

                dayDiv.addEventListener('click', () => toggleDate(dateStr, dayDiv));

                calendarDays.appendChild(dayDiv);
                current.setDate(current.getDate() + 1);
            }
        }

        function toggleDate(dateStr, element) {
            const index = excludedDates.indexOf(dateStr);

            if (index > -1) {
                // إلغاء الاستثناء
                excludedDates.splice(index, 1);
                const dayOfWeek = new Date(dateStr).getDay();

                if (dayOfWeek === 5 || dayOfWeek === 6) {
                    element.className =
                        'p-3 rounded-md cursor-pointer border-2 transition text-sm font-semibold bg-yellow-100 border-yellow-300 text-yellow-800';
                } else {
                    element.className =
                        'p-3 rounded-md cursor-pointer border-2 transition text-sm font-semibold bg-white border-gray-300 text-gray-700';
                }
            } else {
                // إضافة للاستثناء
                excludedDates.push(dateStr);
                element.className =
                    'p-3 rounded-md cursor-pointer border-2 transition text-sm font-semibold bg-red-100 border-red-400 text-red-700 line-through';
            }

            updateCounters();
        }

        function updateCounters() {
            if (!startDate || !endDate) return;

            const totalDays = Math.ceil((endDate - startDate) / (1000 * 60 * 60 * 24)) + 1;
            const excludedCount = excludedDates.length;
            const actualDays = totalDays - excludedCount;

            document.getElementById('totalDays').textContent = totalDays;
            document.getElementById('excludedCount').textContent = excludedCount;
            document.getElementById('actualDays').textContent = actualDays;

            // تحديث الحقل المخفي
            document.getElementById('excluded_dates').value = JSON.stringify(excludedDates);
        }
    </script>

</x-app-layout>
