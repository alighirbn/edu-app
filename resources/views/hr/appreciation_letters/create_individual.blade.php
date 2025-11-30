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
                            <h3 class="text-lg font-semibold mb-4">{{ __('الموظفون المستفيدون') }}</h3>

                            <div class="mb-4">
                                <x-input-label for="employees" :value="__('اختر الموظفين')" />
                                <select id="employees" name="employee_ids[]" multiple
                                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm select2-employees">
                                </select>
                                <x-input-error :messages="$errors->get('employee_ids')" class="mt-2" />
                                <p class="text-xs text-gray-500 mt-1">ابحث واختر موظفاً أو أكثر</p>
                            </div>

                            <!-- عداد الموظفين المحددين -->
                            <div class="p-3 bg-blue-50 rounded-lg">
                                <p class="text-sm text-blue-800">
                                    <span class="font-semibold">عدد الموظفين المحددين:</span>
                                    <span id="selected-count" class="text-lg font-bold">0</span>
                                </p>
                            </div>

                            <!-- قائمة الموظفين المحددين -->
                            <div id="selected-employees-list" class="mt-4 hidden">
                                <h4 class="font-semibold mb-2 text-sm text-gray-700">الموظفون المحددون:</h4>
                                <div id="employees-container" class="space-y-2 max-h-64 overflow-y-auto"></div>
                            </div>
                        </div>

                        <!-- أزرار -->
                        <div class="flex items-center justify-end gap-4">
                            <a href="{{ route('hr.appreciation-letters.index') }}"
                                class="inline-flex items-center px-4 py-2 bg-gray-300 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-400 transition">
                                {{ __('إلغاء') }}
                            </a>

                            <x-primary-button id="submit-btn" disabled>
                                {{ __('حفظ كتاب الشكر') }}
                            </x-primary-button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <!-- Select2 RTL CSS -->
    <style>
        .select2-container {
            width: 100% !important;
        }

        .select2-container--default .select2-selection--multiple {
            min-height: 42px;
            border: 1px solid #d1d5db;
            border-radius: 0.375rem;
        }

        .select2-dropdown {
            border: 1px solid #d1d5db;
            border-radius: 0.375rem;
        }

        .select2-results__option {
            padding: 8px 12px;
        }

        .select2-selection__choice {
            background-color: #3b82f6 !important;
            border-color: #2563eb !important;
            color: white !important;
        }
    </style>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            const selectedEmployees = new Map();

            // تفعيل Select2 مع AJAX
            $('.select2-employees').select2({
                placeholder: 'ابحث عن الموظفين (الاسم أو رقم الوظيفة)...',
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

            // عند اختيار/إلغاء موظفين
            $('.select2-employees').on('change', function() {
                const selectedIds = $(this).val() || [];
                updateSelectedCount(selectedIds.length);

                // تحديث قائمة الموظفين المحددين
                updateSelectedEmployeesList(selectedIds);

                // تفعيل/تعطيل زر الحفظ
                document.getElementById('submit-btn').disabled = selectedIds.length === 0;
            });

            function updateSelectedCount(count) {
                document.getElementById('selected-count').textContent = count;
            }

            function updateSelectedEmployeesList(selectedIds) {
                const container = document.getElementById('employees-container');
                const listDiv = document.getElementById('selected-employees-list');

                if (selectedIds.length === 0) {
                    listDiv.classList.add('hidden');
                    container.innerHTML = '';
                    return;
                }

                listDiv.classList.remove('hidden');

                // جلب بيانات الموظفين المحددين
                selectedIds.forEach(id => {
                    if (!selectedEmployees.has(id)) {
                        fetch(`{{ url('hr/employees') }}/${id}`)
                            .then(response => response.json())
                            .then(data => {
                                selectedEmployees.set(id, data);
                                renderSelectedEmployees(selectedIds);
                            });
                    }
                });

                renderSelectedEmployees(selectedIds);
            }

            function renderSelectedEmployees(selectedIds) {
                const container = document.getElementById('employees-container');
                container.innerHTML = '';

                selectedIds.forEach(id => {
                    const emp = selectedEmployees.get(id);
                    if (emp) {
                        const div = document.createElement('div');
                        div.className =
                            'flex items-center justify-between p-2 bg-gray-50 rounded border border-gray-200';
                        div.innerHTML = `
                            <div class="flex-1">
                                <p class="font-medium text-sm">${emp.full_name}</p>
                                <p class="text-xs text-gray-500">
                                    ${emp.job_number} • ${emp.job_title || '-'} • ${emp.job_grade || '-'}
                                </p>
                            </div>
                        `;
                        container.appendChild(div);
                    }
                });
            }
        });
    </script>
</x-app-layout>
