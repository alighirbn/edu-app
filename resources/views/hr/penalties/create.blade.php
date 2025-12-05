<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('إضافة عقوبة') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">

                    {{-- ✅ تنبيه عن القانون --}}
                    <div class="mb-6 p-4 bg-blue-50 border-l-4 border-blue-400 rounded">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                        clip-rule="evenodd"></path>
                                </svg>
                            </div>
                            <div class="mr-3">
                                <h3 class="text-sm font-medium text-blue-800">نظام العقوبات حسب قانون انضباط موظفي
                                    الدولة</h3>
                                <div class="mt-2 text-sm text-blue-700">
                                    <p>• العقوبات الثمانية حسب المادة 8</p>
                                    <p>• تطبيق العقوبة الأشد (المادة 9)</p>
                                    <p>• يمكن إلغاء لفت النظر والإنذار بالشكر (المادة 21)</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if ($errors->any())
                        <div class="mb-4 p-4 bg-red-50 border border-red-400 text-red-700 rounded">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('hr.penalties.store') }}" id="penalty-form">
                        @csrf

                        {{-- الموظف --}}
                        <div class="mb-4">
                            <label for="employee_id" class="block text-sm font-medium text-gray-700">الموظف *</label>
                            <select id="employee_id" name="employee_id" required
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm select2-employee">
                                <option value="">ابحث عن الموظف (الاسم أو رقم الوظيفة)...</option>
                                @if (isset($employee) && $employee)
                                    <option value="{{ $employee->id }}" selected>
                                        {{ $employee->full_name }} - {{ $employee->job_number }}
                                    </option>
                                @endif
                            </select>
                            @error('employee_id')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- نوع العقوبة --}}
                        <div class="mb-4">
                            <label for="penalty_type_id" class="block text-sm font-medium text-gray-700">نوع العقوبة
                                *</label>
                            <select id="penalty_type_id" name="penalty_type_id" required
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">اختر نوع العقوبة</option>
                                @foreach ($penaltyTypes as $type)
                                    <option value="{{ $type->id }}" data-code="{{ $type->penalty_code }}"
                                        data-delay="{{ $type->base_delay_months }}"
                                        data-requires-calculation="{{ $type->requires_custom_calculation ? '1' : '0' }}"
                                        data-can-cancel-appreciation="{{ $type->can_be_cancelled_by_appreciation ? '1' : '0' }}"
                                        data-description="{{ $type->legal_description }}"
                                        {{ old('penalty_type_id') == $type->id ? 'selected' : '' }}>
                                        {{ $type->penalty_name }}
                                        @if ($type->base_delay_months)
                                            ({{ $type->base_delay_months }} شهر)
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('penalty_type_id')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror

                            {{-- ✅ عرض الوصف القانوني --}}
                            <div id="penalty-description" class="mt-2 p-3 bg-gray-50 rounded text-sm hidden">
                                <p class="text-gray-700" id="description-text"></p>
                            </div>

                            {{-- ✅ تنبيه الإلغاء بالشكر --}}
                            <div id="appreciation-notice"
                                class="mt-2 p-3 bg-green-50 border border-green-200 rounded text-sm hidden">
                                <p class="text-green-700">
                                    ✅ يمكن إلغاء هذه العقوبة بالشكر (المادة 21)
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4 mb-4">
                            {{-- تاريخ العقوبة --}}
                            <div>
                                <label for="penalty_date" class="block text-sm font-medium text-gray-700">تاريخ العقوبة
                                    *</label>
                                <input type="date" id="penalty_date" name="penalty_date"
                                    class="block mt-1 w-full border-gray-300 rounded-md shadow-sm"
                                    value="{{ old('penalty_date', now()->format('Y-m-d')) }}" required>
                                @error('penalty_date')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- رقم الأمر --}}
                            <div>
                                <label for="penalty_order_number" class="block text-sm font-medium text-gray-700">رقم
                                    الأمر *</label>
                                <input type="text" id="penalty_order_number" name="penalty_order_number"
                                    class="block mt-1 w-full border-gray-300 rounded-md shadow-sm"
                                    value="{{ old('penalty_order_number') }}" placeholder="مثال: 1234/2024" required>
                                @error('penalty_order_number')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- ✅ قسم قطع الراتب (يظهر فقط عند اختيار قطع الراتب) --}}
                        <div id="salary-cut-section"
                            class="mb-4 p-4 bg-yellow-50 border border-yellow-200 rounded hidden">
                            <h4 class="font-medium text-gray-900 mb-3">تفاصيل قطع الراتب (المادة 8 ثالثاً)</h4>
                            <div>
                                <label for="salary_cut_days" class="block text-sm font-medium text-gray-700">عدد الأيام
                                    * (1-10)</label>
                                <input type="number" id="salary_cut_days" name="salary_cut_days" min="1"
                                    max="10" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm"
                                    value="{{ old('salary_cut_days') }}">
                                <p class="mt-1 text-xs text-gray-600">
                                    • 5 أشهر تأخير إذا كانت الأيام ≤ 5<br>
                                    • شهر عن كل يوم إذا تجاوزت 5 أيام
                                </p>
                                @error('salary_cut_days')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- ✅ قسم إنقاص الراتب (يظهر فقط عند اختيار إنقاص الراتب) --}}
                        <div id="salary-reduction-section"
                            class="mb-4 p-4 bg-orange-50 border border-orange-200 rounded hidden">
                            <h4 class="font-medium text-gray-900 mb-3">تفاصيل إنقاص الراتب (المادة 8 خامساً)</h4>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label for="salary_reduction_percentage"
                                        class="block text-sm font-medium text-gray-700">نسبة الخصم * (حتى 10%)</label>
                                    <input type="number" id="salary_reduction_percentage"
                                        name="salary_reduction_percentage" min="0" max="10" step="0.1"
                                        class="block mt-1 w-full border-gray-300 rounded-md shadow-sm"
                                        value="{{ old('salary_reduction_percentage') }}">
                                    @error('salary_reduction_percentage')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="salary_reduction_months"
                                        class="block text-sm font-medium text-gray-700">مدة الخصم * (6-24 شهر)</label>
                                    <input type="number" id="salary_reduction_months" name="salary_reduction_months"
                                        min="6" max="24"
                                        class="block mt-1 w-full border-gray-300 rounded-md shadow-sm"
                                        value="{{ old('salary_reduction_months') }}">
                                    @error('salary_reduction_months')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <p class="mt-2 text-xs text-gray-600">
                                التأخير: 24 شهر (سنتان) بغض النظر عن المدة والنسبة
                            </p>
                        </div>

                        {{-- سبب العقوبة --}}
                        <div class="mb-4">
                            <label for="penalty_reason" class="block text-sm font-medium text-gray-700">سبب فرض
                                العقوبة</label>
                            <textarea id="penalty_reason" name="penalty_reason" rows="2"
                                class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">{{ old('penalty_reason') }}</textarea>
                            @error('penalty_reason')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- ملاحظات --}}
                        <div class="mb-4">
                            <label for="notes" class="block text-sm font-medium text-gray-700">ملاحظات
                                إضافية</label>
                            <textarea id="notes" name="notes" rows="2"
                                class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">{{ old('notes') }}</textarea>
                            @error('notes')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- الأزرار --}}
                        <div class="flex items-center justify-end gap-4 mt-6">
                            <a href="{{ route('hr.penalties.index') }}"
                                class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">
                                إلغاء
                            </a>
                            <button type="submit"
                                class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">
                                حفظ العقوبة
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

    {{-- Select2 CSS --}}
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
    </style>

    {{-- jQuery & Select2 --}}
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // Select2
            $('.select2-employee').select2({
                placeholder: 'ابحث عن الموظف...',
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
                minimumInputLength: 2
            });

            // ✅ عند اختيار نوع عقوبة
            $('#penalty_type_id').on('change', function() {
                const selected = $(this).find(':selected');
                const code = selected.data('code');
                const description = selected.data('description');
                const canCancelAppreciation = selected.data('can-cancel-appreciation');

                // إخفاء كل الأقسام
                $('#salary-cut-section').addClass('hidden');
                $('#salary-reduction-section').addClass('hidden');
                $('#penalty-description').addClass('hidden');
                $('#appreciation-notice').addClass('hidden');

                // عرض الوصف
                if (description) {
                    $('#description-text').text(description);
                    $('#penalty-description').removeClass('hidden');
                }

                // عرض تنبيه الشكر
                if (canCancelAppreciation) {
                    $('#appreciation-notice').removeClass('hidden');
                }

                // عرض الأقسام الخاصة
                if (code === 'salary_cut') {
                    $('#salary-cut-section').removeClass('hidden');
                    $('#salary_cut_days').prop('required', true);
                } else {
                    $('#salary_cut_days').prop('required', false);
                }

                if (code === 'salary_reduction') {
                    $('#salary-reduction-section').removeClass('hidden');
                    $('#salary_reduction_percentage').prop('required', true);
                    $('#salary_reduction_months').prop('required', true);
                } else {
                    $('#salary_reduction_percentage').prop('required', false);
                    $('#salary_reduction_months').prop('required', false);
                }
            });

            // Trigger عند التحميل إذا كان هناك قيمة قديمة
            if ($('#penalty_type_id').val()) {
                $('#penalty_type_id').trigger('change');
            }
        });
    </script>
</x-app-layout>
