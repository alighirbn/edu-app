<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('إضافة كتاب شكر فردي') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    <form method="POST" action="{{ route('hr.appreciation-letters.store.individual') }}">
                        @csrf

                        <!-- معلومات الكتاب -->
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold mb-4">{{ __('معلومات كتاب الشكر') }}</h3>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <x-input-label for="title" :value="__('عنوان كتاب الشكر')" />
                                    <x-text-input id="title" class="block mt-1 w-full" type="text" name="title"
                                        :value="old('title', 'شكر وتقدير صادر من المدير العام')" required />
                                    <x-input-error :messages="$errors->get('title')" class="mt-2" />
                                    <p class="mt-1 text-sm text-gray-600">
                                        <span class="font-medium">ملاحظة:</span> سيتم حفظ الكتاب كمسودة. رقم وتاريخ الكتاب سيُضافان عند الإصدار.
                                    </p>
                                </div>

                                <div>
                                    <x-input-label for="year" :value="__('السنة')" />
                                    <x-text-input id="year" class="block mt-1 w-full" type="number" name="year"
                                        :value="old('year', now()->year)" required min="2020" max="2100" />
                                    <x-input-error :messages="$errors->get('year')" class="mt-2" />
                                </div>

                                <!-- ⭐ جديد: نوع كتاب الشكر -->
                                <div class="md:col-span-2">
                                    <x-input-label for="letter_category" :value="__('نوع كتاب الشكر')" />
                                    <select id="letter_category" name="letter_category"
                                        class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                        required>
                                        <option value="regular"
                                            {{ old('letter_category', 'regular') == 'regular' ? 'selected' : '' }}>
                                            {{ __('اعتيادي (قدم 1 شهر)') }}
                                        </option>
                                        <option value="prime_minister"
                                            {{ old('letter_category') == 'prime_minister' ? 'selected' : '' }}>
                                            {{ __('من رئيس الوزراء (قدم 6 أشهر)') }}
                                        </option>
                                    </select>
                                    <p class="mt-1 text-sm text-gray-600">
                                        <span class="font-medium">ملاحظة:</span> كتاب الشكر من رئيس الوزراء يمنح 6 أشهر
                                        قدم ولا يمكن احتساب أكثر من كتاب واحد في السنة
                                    </p>
                                    <x-input-error :messages="$errors->get('letter_category')" class="mt-2" />
                                </div>
                            </div>

                            <div class="mt-4">
                                <x-input-label for="notes" :value="__('ملاحظات')" />
                                <textarea id="notes" name="notes" rows="3"
                                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('notes') }}</textarea>
                                <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                            </div>
                        </div>

                        <!-- اختيار الموظفين -->
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold mb-4">{{ __('الموظفون المستلمون') }}</h3>

                            <div class="mb-4">
                                <x-input-label for="employee_search" :value="__('البحث عن موظف')" />
                                <div class="relative">
                                    <input type="text" id="employee_search"
                                        class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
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

                            <x-input-error :messages="$errors->get('employee_ids')" class="mt-2" />
                        </div>

                        <!-- أزرار -->
                        <div class="flex items-center justify-end gap-4">
                            <a href="{{ route('hr.appreciation-letters.index') }}"
                                class="inline-flex items-center px-4 py-2 bg-gray-300 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-400 transition">
                                {{ __('إلغاء') }}
                            </a>

                            <x-primary-button>
                                {{ __('حفظ كمسودة') }}
                            </x-primary-button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

    <script>
        let selectedEmployees = [];
        let searchTimeout = null;

        document.addEventListener('DOMContentLoaded', function() {
            // إضافة الموظف المحدد مسبقًا إذا وُجد
            @if(isset($preselectedEmployee) && $preselectedEmployee)
                addEmployee({
                    id: {{ $preselectedEmployee->id }},
                    full_name: "{{ $preselectedEmployee->full_name }}",
                    job_number: "{{ $preselectedEmployee->job_number }}",
                    job_title: "{{ $preselectedEmployee->get_job_title?->job_title ?? 'غير محدد' }}"
                });
            @endif
            const searchInput = document.getElementById('employee_search');
            const searchResults = document.getElementById('search_results');
            const searchLoading = document.getElementById('search_loading');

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
