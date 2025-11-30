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

                    <form method="POST" action="{{ route('hr.penalties.store') }}">
                        @csrf

                        <!-- الموظف - مع Select2 -->
                        <div class="mb-4">
                            <x-input-label for="employee_id" :value="__('الموظف')" />
                            <select id="employee_id" name="employee_id" required
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm select2-employee">
                                <option value="">{{ __('ابحث عن الموظف (الاسم أو رقم الوظيفة)...') }}</option>
                            </select>
                            <x-input-error :messages="$errors->get('employee_id')" class="mt-2" />

                            <!-- معلومات الموظف المختار -->
                            <div id="employee-info" class="mt-3 p-3 bg-gray-50 rounded hidden">
                                <div class="grid grid-cols-2 gap-2 text-sm">
                                    <div><span class="text-gray-600">المسمى:</span> <span id="emp-job-title"></span>
                                    </div>
                                    <div><span class="text-gray-600">الدرجة:</span> <span id="emp-job-grade"></span>
                                    </div>
                                    <div><span class="text-gray-600">المرحلة:</span> <span id="emp-career-stage"></span>
                                    </div>
                                    <div><span class="text-gray-600">المنشأة:</span> <span id="emp-facility"></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- نوع العقوبة -->
                        <div class="mb-4">
                            <x-input-label for="penalty_type_id" :value="__('نوع العقوبة')" />
                            <select id="penalty_type_id" name="penalty_type_id" required
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">{{ __('اختر نوع العقوبة') }}</option>
                                @foreach ($penaltyTypes as $type)
                                    <option value="{{ $type->id }}" data-delay="{{ $type->delay_months }}"
                                        {{ old('penalty_type_id') == $type->id ? 'selected' : '' }}>
                                        {{ $type->name }} ({{ $type->delay_months }} شهر تأخير)
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('penalty_type_id')" class="mt-2" />
                        </div>

                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <!-- تاريخ العقوبة -->
                            <div>
                                <x-input-label for="penalty_date" :value="__('تاريخ العقوبة')" />
                                <x-text-input id="penalty_date" type="date" name="penalty_date"
                                    class="block mt-1 w-full" :value="old('penalty_date')" required />
                                <x-input-error :messages="$errors->get('penalty_date')" class="mt-2" />
                            </div>

                            <!-- أشهر التأخير -->
                            <div>
                                <x-input-label for="delay_months" :value="__('أشهر التأخير (اختياري)')" />
                                <x-text-input id="delay_months" type="number" name="delay_months"
                                    class="block mt-1 w-full" :value="old('delay_months')" min="0" />
                                <x-input-error :messages="$errors->get('delay_months')" class="mt-2" />
                                <p class="text-xs text-gray-500 mt-1">سيتم استخدام القيمة الافتراضية إذا تركت فارغاً</p>
                            </div>
                        </div>

                        <!-- رقم الأمر -->
                        <div class="mb-4">
                            <x-input-label for="penalty_order_number" :value="__('رقم الأمر (اختياري)')" />
                            <x-text-input id="penalty_order_number" type="text" name="penalty_order_number"
                                class="block mt-1 w-full" :value="old('penalty_order_number')" />
                            <x-input-error :messages="$errors->get('penalty_order_number')" class="mt-2" />
                        </div>

                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <!-- تاريخ البداية -->
                            <div>
                                <x-input-label for="start_date" :value="__('تاريخ البداية (اختياري)')" />
                                <x-text-input id="start_date" type="date" name="start_date" class="block mt-1 w-full"
                                    :value="old('start_date')" />
                                <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                            </div>

                            <!-- تاريخ النهاية -->
                            <div>
                                <x-input-label for="end_date" :value="__('تاريخ النهاية (اختياري)')" />
                                <x-text-input id="end_date" type="date" name="end_date" class="block mt-1 w-full"
                                    :value="old('end_date')" />
                                <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
                            </div>
                        </div>

                        <!-- ملاحظات -->
                        <div class="mb-4">
                            <x-input-label for="notes" :value="__('ملاحظات')" />
                            <textarea id="notes" name="notes" rows="3"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('notes') }}</textarea>
                            <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                        </div>

                        <!-- أزرار -->
                        <div class="flex items-center justify-end gap-4">
                            <a href="{{ route('hr.penalties.index') }}"
                                class="inline-flex items-center px-4 py-2 bg-gray-300 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-400 transition">
                                {{ __('إلغاء') }}
                            </a>

                            <x-primary-button>
                                {{ __('حفظ العقوبة') }}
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

    <!-- jQuery (مطلوب لـ Select2) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // تفعيل Select2 مع AJAX
            $('.select2-employee').select2({
                placeholder: 'ابحث عن الموظف (الاسم أو رقم الوظيفة)...',
                allowClear: true,
                dir: 'rtl',
                ajax: {
                    url: '{{ route('hr.employees.search') }}',
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return {
                            q: params.term, // البحث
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

            // عند اختيار موظف، جلب تفاصيله
            $('.select2-employee').on('select2:select', function(e) {
                const employeeId = e.params.data.id;

                // جلب تفاصيل الموظف
                fetch(`{{ url('hr/employees') }}/${employeeId}`)
                    .then(response => response.json())
                    .then(data => {
                        // عرض معلومات الموظف
                        document.getElementById('emp-job-title').textContent = data.job_title || '-';
                        document.getElementById('emp-job-grade').textContent = data.job_grade || '-';
                        document.getElementById('emp-career-stage').textContent = data.career_stage ||
                            '-';
                        document.getElementById('emp-facility').textContent = data.facility || '-';
                        document.getElementById('employee-info').classList.remove('hidden');
                    })
                    .catch(error => {
                        console.error('Error:', error);
                    });
            });

            // عند إلغاء الاختيار
            $('.select2-employee').on('select2:clear', function(e) {
                document.getElementById('employee-info').classList.add('hidden');
            });

            // تعبئة تلقائية لأشهر التأخير
            document.getElementById('penalty_type_id').addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const delayMonths = selectedOption.getAttribute('data-delay');
                document.getElementById('delay_months').value = delayMonths || '';
            });
        });
    </script>
</x-app-layout>
