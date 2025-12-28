<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                تعديل دورة: {{ $course->course_name }}
            </h2>
            <a href="{{ route('hr.training-courses.index') }}"
               class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700">
                ← العودة للقائمة
            </a>
        </div>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <div class="px-6 py-4 bg-gray-800 border-b">
                    <h3 class="text-lg font-semibold text-white">تعديل معلومات الدورة التدريبية</h3>
                </div>

                <form action="{{ route('hr.training-courses.update', $course->id) }}" method="POST" class="p-6">
                    @csrf
                    @method('PUT')

                    {{-- اسم الدورة --}}
                    <div class="mb-6">
                        <label for="course_name" class="block text-sm font-medium text-gray-700 mb-2">
                            اسم الدورة <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               name="course_name"
                               id="course_name"
                               value="{{ old('course_name', $course->course_name) }}"
                               required
                               class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        @error('course_name')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- رمز الدورة --}}
                    <div class="mb-6">
                        <label for="course_code" class="block text-sm font-medium text-gray-700 mb-2">
                            رمز الدورة <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               name="course_code"
                               id="course_code"
                               value="{{ old('course_code', $course->course_code) }}"
                               required
                               class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        @error('course_code')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- الوصف --}}
                    <div class="mb-6">
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                            وصف الدورة
                        </label>
                        <textarea name="description"
                                  id="description"
                                  rows="4"
                                  class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('description', $course->description) }}</textarea>
                        @error('description')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- الجهة المانحة --}}
                    <div class="mb-6">
                        <label for="provider" class="block text-sm font-medium text-gray-700 mb-2">
                            الجهة المانحة
                        </label>
                        <input type="text"
                               name="provider"
                               id="provider"
                               value="{{ old('provider', $course->provider) }}"
                               class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        @error('provider')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- مدة الدورة --}}
                    <div class="mb-6">
                        <label for="duration_hours" class="block text-sm font-medium text-gray-700 mb-2">
                            مدة الدورة (بالساعات)
                        </label>
                        <input type="number"
                               name="duration_hours"
                               id="duration_hours"
                               min="1"
                               value="{{ old('duration_hours', $course->duration_hours) }}"
                               class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        @error('duration_hours')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        {{-- تاريخ البدء --}}
                        <div>
                            <label for="start_date" class="block text-sm font-medium text-gray-700 mb-2">
                                تاريخ البدء
                            </label>
                            <input type="date"
                                   name="start_date"
                                   id="start_date"
                                   value="{{ old('start_date', $course->start_date?->format('Y-m-d')) }}"
                                   class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            @error('start_date')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- تاريخ الانتهاء --}}
                        <div>
                            <label for="end_date" class="block text-sm font-medium text-gray-700 mb-2">
                                تاريخ الانتهاء
                            </label>
                            <input type="date"
                                   name="end_date"
                                   id="end_date"
                                   value="{{ old('end_date', $course->end_date?->format('Y-m-d')) }}"
                                   class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            @error('end_date')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- الموظفون المشاركون --}}
                    <div class="mb-6">
                        <label for="employee_search" class="block text-sm font-medium text-gray-700 mb-2">
                            الموظفون المشاركون
                        </label>

                        <div class="mb-4">
                            <div class="relative">
                                <input type="text" id="employee_search"
                                    class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm"
                                    placeholder="ابحث بالاسم أو الرقم الوظيفي..."
                                    autocomplete="off">
                                <div id="search_loading" class="hidden absolute left-3 top-1/2 transform -translate-y-1/2">
                                    <svg class="animate-spin h-5 w-5 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div id="search_results"
                                class="mt-2 border border-gray-200 rounded-md max-h-60 overflow-y-auto hidden bg-white shadow-lg">
                            </div>
                        </div>

                        <div id="selected_employees" class="space-y-2">
                            <p class="text-sm text-gray-500">لم يتم اختيار أي موظف بعد</p>
                        </div>

                        <p class="text-xs text-gray-500 mt-2">
                            عدد الموظفين الحاليين: <strong id="employees_count">{{ $course->employees->count() }}</strong>
                        </p>

                        @error('employee_ids')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- تاريخ إتمام الدورة --}}
                    <div class="mb-6">
                        <label for="completion_date" class="block text-sm font-medium text-gray-700 mb-2">
                            تاريخ إتمام الدورة
                        </label>
                        <input type="date"
                               name="completion_date"
                               id="completion_date"
                               value="{{ old('completion_date', optional($course->employees->first())->pivot?->completion_date) }}"
                               class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <p class="text-xs text-gray-500 mt-1">
                            <strong>ملاحظة:</strong> تغيير هذا التاريخ سيؤثر على جميع الموظفين المسجلين.
                        </p>
                        @error('completion_date')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- حالة الدورة --}}
                    <div class="mb-6">
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                            حالة الدورة <span class="text-red-500">*</span>
                        </label>
                        <select name="status"
                                id="status"
                                required
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="active" {{ old('status', $course->status) === 'active' ? 'selected' : '' }}>نشطة</option>
                            <option value="inactive" {{ old('status', $course->status) === 'inactive' ? 'selected' : '' }}>غير نشطة</option>
                            <option value="completed" {{ old('status', $course->status) === 'completed' ? 'selected' : '' }}>منتهية</option>
                        </select>
                        @error('status')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- أزرار الحفظ --}}
                    <div class="flex items-center justify-end gap-3 pt-4 border-t">
                        <a href="{{ route('hr.training-courses.index') }}"
                           class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">
                            إلغاء
                        </a>
                        <button type="submit"
                                class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                            حفظ التعديلات
                        </button>
                    </div>

                </form>
            </div>

        </div>
    </div>

<script>
    let selectedEmployees = [];
    let searchTimeout = null;

    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('employee_search');
        const searchResults = document.getElementById('search_results');
        const searchLoading = document.getElementById('search_loading');

        // تحميل الموظفين الحاليين
        @foreach($course->employees as $employee)
            selectedEmployees.push({
                id: {{ $employee->id }},
                name: '{{ $employee->full_name }}',
                jobNumber: '{{ $employee->job_number }}',
                jobTitle: '{{ $employee->job_title ?? "غير محدد" }}'
            });
        @endforeach
        updateSelectedEmployees();

        // البحث التلقائي أثناء الكتابة
        searchInput.addEventListener('input', function() {
            const query = searchInput.value.trim();

            // إلغاء البحث السابق
            if (searchTimeout) {
                clearTimeout(searchTimeout);
            }

            // إخفاء النتائج إذا كان النص أقل من حرفين
            if (query.length < 2) {
                searchResults.classList.add('hidden');
                searchLoading.classList.add('hidden');
                return;
            }

            // إظهار مؤشر التحميل
            searchLoading.classList.remove('hidden');

            // الانتظار 500ms قبل البحث (debounce)
            searchTimeout = setTimeout(() => {
                performSearch(query);
            }, 500);
        });

        // إخفاء النتائج عند النقر خارج منطقة البحث
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                searchResults.classList.add('hidden');
            }
        });

        // إظهار النتائج عند التركيز على حقل البحث إذا كان هناك نص
        searchInput.addEventListener('focus', function() {
            if (searchInput.value.trim().length >= 2 && searchResults.innerHTML.trim() !== '') {
                searchResults.classList.remove('hidden');
            }
        });

        // التعامل مع مفتاح Enter
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault(); // منع إرسال النموذج

                const results = window.lastSearchResults;
                if (!results || results.length === 0) {
                    return;
                }

                // تصفية النتائج غير المحددة مسبقاً
                const availableResults = results.filter(emp => !selectedEmployees.some(e => e.id === emp.id));

                if (availableResults.length === 1) {
                    // إذا كانت نتيجة واحدة فقط، اختيارها تلقائياً
                    addEmployee(availableResults[0]);
                    searchInput.focus();
                } else if (availableResults.length > 1) {
                    // إذا كان هناك أكثر من نتيجة، إظهار تنبيه
                    highlightSearchResults();
                }
            }
        });

        function performSearch(query) {
            fetch(`{{ route('hr.employees.search') }}?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    searchLoading.classList.add('hidden');
                    window.lastSearchResults = data; // حفظ نتائج البحث الأخيرة
                    displaySearchResults(data);
                })
                .catch(error => {
                    console.error('Error:', error);
                    searchLoading.classList.add('hidden');
                    searchResults.innerHTML = '<p class="p-4 text-red-500">حدث خطأ في البحث</p>';
                    searchResults.classList.remove('hidden');
                });
        }
    });

    function highlightSearchResults() {
        const resultsDiv = document.getElementById('search_results');
        resultsDiv.classList.remove('hidden');

        // إضافة تأثير وميض للإشارة إلى ضرورة الاختيار
        resultsDiv.classList.add('ring-2', 'ring-yellow-400');
        setTimeout(() => {
            resultsDiv.classList.remove('ring-2', 'ring-yellow-400');
        }, 1000);

        // إظهار رسالة تنبيه في أعلى النتائج
        const existingAlert = resultsDiv.querySelector('.multiple-results-alert');
        if (!existingAlert) {
            const alertDiv = document.createElement('div');
            alertDiv.className = 'multiple-results-alert p-2 bg-yellow-50 text-yellow-700 text-sm border-b border-yellow-200';
            alertDiv.textContent = 'يوجد أكثر من نتيجة، يرجى النقر على الاسم المطلوب';
            resultsDiv.insertBefore(alertDiv, resultsDiv.firstChild);

            // إخفاء التنبيه بعد 3 ثواني
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 3000);
        }
    }

    function displaySearchResults(employees) {
        const resultsDiv = document.getElementById('search_results');

        if (employees.length === 0) {
            resultsDiv.innerHTML = '<p class="p-4 text-gray-500">لا توجد نتائج</p>';
            resultsDiv.classList.remove('hidden');
            return;
        }

        resultsDiv.innerHTML = '';
        const container = document.createElement('div');
        container.className = 'divide-y divide-gray-200';

        employees.forEach(emp => {
            const isSelected = selectedEmployees.some(e => e.id === emp.id);

            const empDiv = document.createElement('div');
            empDiv.className = 'p-3 hover:bg-gray-50 cursor-pointer flex justify-between items-center';

            const infoDiv = document.createElement('div');

            const nameDiv = document.createElement('div');
            nameDiv.className = 'font-medium';
            nameDiv.textContent = emp.full_name || emp.name || 'غير محدد';

            const detailsDiv = document.createElement('div');
            detailsDiv.className = 'text-sm text-gray-500';
            detailsDiv.textContent = `${emp.job_number || 'غير محدد'} - ${emp.job_title || 'غير محدد'}`;

            infoDiv.appendChild(nameDiv);
            infoDiv.appendChild(detailsDiv);
            empDiv.appendChild(infoDiv);

            if (isSelected) {
                const selectedSpan = document.createElement('span');
                selectedSpan.className = 'text-green-600 text-sm';
                selectedSpan.textContent = '✓ محدد';
                empDiv.appendChild(selectedSpan);
            }

            empDiv.addEventListener('click', function() {
                addEmployee(emp);
            });

            container.appendChild(empDiv);
        });

        resultsDiv.appendChild(container);
        resultsDiv.classList.remove('hidden');
    }

    function addEmployee(emp) {
        if (selectedEmployees.some(e => e.id === emp.id)) {
            alert('هذا الموظف محدد مسبقاً');
            return;
        }

        // إضافة الموظف في بداية القائمة (آخر موظف مضاف يظهر أولاً)
        selectedEmployees.unshift({
            id: emp.id,
            name: emp.full_name || emp.name || 'غير محدد',
            jobNumber: emp.job_number || 'غير محدد',
            jobTitle: emp.job_title || 'غير محدد'
        });
        updateSelectedEmployees();

        // مسح حقل البحث وإخفاء النتائج وإعادة التركيز للبحث عن موظف جديد
        const searchInput = document.getElementById('employee_search');
        const searchResults = document.getElementById('search_results');
        searchInput.value = '';
        searchResults.classList.add('hidden');
        window.lastSearchResults = null; // مسح نتائج البحث السابقة

        // إعادة التركيز على حقل البحث للبحث عن موظف جديد
        setTimeout(() => {
            searchInput.focus();
        }, 100);
    }

    function removeEmployee(id) {
        selectedEmployees = selectedEmployees.filter(e => e.id !== id);
        updateSelectedEmployees();

        // تحديث نتائج البحث لإزالة علامة التحديد
        const searchInput = document.getElementById('employee_search');
        if (searchInput.value.trim().length >= 2 && window.lastSearchResults) {
            displaySearchResults(window.lastSearchResults);
        }
    }

    function updateSelectedEmployees() {
        const container = document.getElementById('selected_employees');
        const countElement = document.getElementById('employees_count');

        // تحديث العداد
        if (countElement) {
            countElement.textContent = selectedEmployees.length;
        }

        if (selectedEmployees.length === 0) {
            container.innerHTML = '<p class="text-sm text-gray-500">لم يتم اختيار أي موظف بعد</p>';
            return;
        }

        container.innerHTML = '';
        const wrapper = document.createElement('div');
        wrapper.className = 'space-y-2';

        selectedEmployees.forEach(emp => {
            const empCard = document.createElement('div');
            empCard.className = 'flex items-center justify-between p-3 bg-gray-50 rounded-lg';

            const infoDiv = document.createElement('div');

            const nameDiv = document.createElement('div');
            nameDiv.className = 'font-medium';
            nameDiv.textContent = emp.name;

            const detailsDiv = document.createElement('div');
            detailsDiv.className = 'text-sm text-gray-500';
            detailsDiv.textContent = `${emp.jobNumber} - ${emp.jobTitle}`;

            infoDiv.appendChild(nameDiv);
            infoDiv.appendChild(detailsDiv);

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'text-red-600 hover:text-red-900';
            removeBtn.innerHTML = `
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            `;
            removeBtn.addEventListener('click', function() {
                removeEmployee(emp.id);
            });

            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'employee_ids[]';
            hiddenInput.value = emp.id;

            empCard.appendChild(infoDiv);
            empCard.appendChild(removeBtn);
            empCard.appendChild(hiddenInput);

            wrapper.appendChild(empCard);
        });

        container.appendChild(wrapper);
    }
</script>

</x-app-layout>
