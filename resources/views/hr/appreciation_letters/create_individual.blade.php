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
                                        :value="old('title')" required />
                                    <x-input-error :messages="$errors->get('title')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label for="letter_number" :value="__('رقم الكتاب')" />
                                    <x-text-input id="letter_number" class="block mt-1 w-full" type="text"
                                        name="letter_number" :value="old('letter_number')" required />
                                    <x-input-error :messages="$errors->get('letter_number')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label for="letter_date" :value="__('تاريخ الكتاب')" />
                                    <x-text-input id="letter_date" class="block mt-1 w-full" type="date"
                                        name="letter_date" :value="old('letter_date')" required />
                                    <x-input-error :messages="$errors->get('letter_date')" class="mt-2" />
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
                                <div class="flex gap-2">
                                    <input type="text" id="employee_search"
                                        class="flex-1 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                        placeholder="ابحث بالاسم أو الرقم الوظيفي...">
                                    <button type="button" id="search_btn"
                                        class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                                        {{ __('بحث') }}
                                    </button>
                                </div>
                                <div id="search_results"
                                    class="mt-2 border border-gray-200 rounded-md max-h-60 overflow-y-auto hidden">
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
                                {{ __('حفظ كتاب الشكر') }}
                            </x-primary-button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

    <script>
        let selectedEmployees = [];

        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('employee_search');
            const searchBtn = document.getElementById('search_btn');
            const searchResults = document.getElementById('search_results');

            // البحث عن موظفين
            searchBtn.addEventListener('click', function() {
                const query = searchInput.value.trim();
                if (query.length < 2) {
                    alert('الرجاء إدخال حرفين على الأقل');
                    return;
                }

                fetch(`{{ route('hr.employees.search') }}?q=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(data => {
                        displaySearchResults(data);
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('حدث خطأ في البحث');
                    });
            });

            // Enter key للبحث
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    searchBtn.click();
                }
            });
        });

        function displaySearchResults(employees) {
            const resultsDiv = document.getElementById('search_results');

            if (employees.length === 0) {
                resultsDiv.innerHTML = '<p class="p-4 text-gray-500">لا توجد نتائج</p>';
                resultsDiv.classList.remove('hidden');
                return;
            }

            let html = '<div class="divide-y divide-gray-200">';
            employees.forEach(emp => {
                const isSelected = selectedEmployees.some(e => e.id === emp.id);
                html += `
                    <div class="p-3 hover:bg-gray-50 cursor-pointer flex justify-between items-center"
                         onclick="addEmployee(${emp.id}, '${emp.full_name}', '${emp.job_number}', '${emp.job_title || ''}')">
                        <div>
                            <div class="font-medium">${emp.full_name}</div>
                            <div class="text-sm text-gray-500">${emp.job_number} - ${emp.job_title || 'غير محدد'}</div>
                        </div>
                        ${isSelected ? '<span class="text-green-600 text-sm">✓ محدد</span>' : ''}
                    </div>
                `;
            });
            html += '</div>';

            resultsDiv.innerHTML = html;
            resultsDiv.classList.remove('hidden');
        }

        function addEmployee(id, name, jobNumber, jobTitle) {
            if (selectedEmployees.some(e => e.id === id)) {
                alert('هذا الموظف محدد مسبقاً');
                return;
            }

            selectedEmployees.push({
                id,
                name,
                jobNumber,
                jobTitle
            });
            updateSelectedEmployees();
        }

        function removeEmployee(id) {
            selectedEmployees = selectedEmployees.filter(e => e.id !== id);
            updateSelectedEmployees();
        }

        function updateSelectedEmployees() {
            const container = document.getElementById('selected_employees');

            if (selectedEmployees.length === 0) {
                container.innerHTML = '<p class="text-sm text-gray-500">لم يتم اختيار أي موظف بعد</p>';
                return;
            }

            let html = '<div class="space-y-2">';
            selectedEmployees.forEach(emp => {
                html += `
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div>
                            <div class="font-medium">${emp.name}</div>
                            <div class="text-sm text-gray-500">${emp.jobNumber} - ${emp.jobTitle}</div>
                        </div>
                        <button type="button" onclick="removeEmployee(${emp.id})"
                                class="text-red-600 hover:text-red-900">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                        <input type="hidden" name="employee_ids[]" value="${emp.id}">
                    </div>
                `;
            });
            html += '</div>';

            container.innerHTML = html;
        }
    </script>
</x-app-layout>
