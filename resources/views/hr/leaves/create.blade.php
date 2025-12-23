<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('إضافة إجازة جديدة') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">

                    {{-- ✅ تنبيه مهم حول آلية العمل --}}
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
                                <h3 class="text-sm font-medium text-blue-800">ملاحظة هامة - آلية إضافة الإجازة</h3>
                                <div class="mt-2 text-sm text-blue-700">
                                    <ul class="list-disc list-inside space-y-1">
                                        <li><strong>المرحلة الأولى:</strong> إضافة أمر الإجازة (هذا النموذج)</li>
                                        <li><strong>المرحلة الثانية:</strong> إصدار أمر الانفكاك (يتم لاحقاً) - <span
                                                class="font-bold">هنا يبدأ التأثير الفعلي</span></li>
                                        <li><strong>المرحلة الثالثة:</strong> تسجيل المباشرة (عند عودة الموظف)</li>
                                        <li class="text-red-600 font-medium mt-2">⚠️ التأثير على تواريخ الاستحقاق لن
                                            يبدأ إلا بعد إصدار أمر الانفكاك</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('hr.leaves.store') }}">
                        @csrf

                        {{-- الموظف --}}
                        <div class="mb-4">
                            <label for="employee_id" class="block text-sm font-medium text-gray-700">الموظف *</label>
                            <select id="employee_id" name="employee_id"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm select2-employees @error('employee_id') border-red-500 @enderror"
                                required>
                                <option value="">اختر الموظف</option>

                                {{-- في حال تم تمرير موظف محدد من الكنترولر --}}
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

                        {{-- نوع الإجازة --}}
                        <div class="mb-4">
                            <label for="leave_type_id" class="block text-sm font-medium text-gray-700">نوع الإجازة
                                *</label>
                            <select id="leave_type_id" name="leave_type_id"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('leave_type_id') border-red-500 @enderror"
                                required>
                                <option value="">اختر نوع الإجازة</option>
                                @foreach ($leaveTypes as $type)
                                    @php
                                        $effectLabel = match ($type->affects_service) {
                                            'allowance' => 'تؤثر على العلاوة',
                                            'promotion' => 'تؤثر على الترفيع',
                                            'both' => 'تؤثر على العلاوة والترفيع',
                                            default => null,
                                        };

                                        $effectColor = match ($type->affects_service) {
                                            'none' => '',
                                            default => 'text-red-600 font-medium',
                                        };
                                    @endphp
                                    <option value="{{ $type->id }}"
                                        data-duration-months="{{ $type->duration_months }}"
                                        {{ old('leave_type_id') == $type->id ? 'selected' : '' }}>
                                        {{ $type->name }}
                                        @if ($effectLabel)
                                            - {{ $effectLabel }}
                                        @endif
                                        @if ($type->duration_months)
                                            ({{ $type->duration_months }} شهر)
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('leave_type_id')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-xs text-gray-500">
                                💡 الإجازات المؤثرة على الخدمة: سيتم احتساب مدتها <strong>من تاريخ الانفكاك</strong>
                                وليس من تاريخ بداية الإجازة
                            </p>
                        </div>

                        {{-- تاريخ البداية --}}
                        <div class="mb-4">
                            <label for="start_date" class="block text-sm font-medium text-gray-700">تاريخ بداية الإجازة
                                (حسب الأمر) *</label>
                            <input type="date" id="start_date" name="start_date"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('start_date') border-red-500 @enderror"
                                value="{{ old('start_date') }}" required>
                            @error('start_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-xs text-gray-500">
                                هذا التاريخ للتوثيق فقط - التأثير الفعلي سيبدأ من تاريخ الانفكاك
                            </p>
                        </div>

                        {{-- تاريخ النهاية --}}
                        <div class="mb-4">
                            <label for="end_date" class="block text-sm font-medium text-gray-700">تاريخ نهاية الإجازة
                                (تقديري - اختياري)</label>
                            <input type="date" id="end_date" name="end_date"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('end_date') border-red-500 @enderror"
                                value="{{ old('end_date') }}">
                            @error('end_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-xs text-gray-500">
                                اتركه فارغاً إذا كانت المدة غير محددة. التاريخ الفعلي سيُحدد عند المباشرة
                            </p>
                        </div>

                        {{-- رقم أمر الإجازة --}}
                        <div class="mb-4">
                            <label for="leave_order_number" class="block text-sm font-medium text-gray-700">
                                رقم أمر الإجازة *
                            </label>
                            <input type="text" id="leave_order_number" name="leave_order_number"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('leave_order_number') border-red-500 @enderror"
                                value="{{ old('leave_order_number') }}" placeholder="مثال: 1234/2024" required>
                            @error('leave_order_number')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- تاريخ أمر الإجازة --}}
                        <div class="mb-4">
                            <label for="leave_order_date" class="block text-sm font-medium text-gray-700">
                                تاريخ أمر الإجازة *
                            </label>
                            <input type="date" id="leave_order_date" name="leave_order_date"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('leave_order_date') border-red-500 @enderror"
                                value="{{ old('leave_order_date', now()->format('Y-m-d')) }}" required>
                            @error('leave_order_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- ملاحظات --}}
                        <div class="mb-4">
                            <label for="notes" class="block text-sm font-medium text-gray-700">ملاحظات</label>
                            <textarea id="notes" name="notes" rows="3"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('notes') border-red-500 @enderror"
                                placeholder="أي ملاحظات إضافية...">{{ old('notes') }}</textarea>
                            @error('notes')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- ✅ تذكير بالخطوات التالية --}}
                        <div class="mb-6 p-4 bg-yellow-50 border-l-4 border-yellow-400 rounded">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd"
                                            d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                            clip-rule="evenodd"></path>
                                    </svg>
                                </div>
                                <div class="mr-3">
                                    <p class="text-sm text-yellow-700">
                                        <strong>الخطوة التالية بعد الحفظ:</strong><br>
                                        بعد حفظ الإجازة، ستحتاج لإصدار <strong>أمر الانفكاك</strong> حتى يبدأ التأثير
                                        الفعلي على تواريخ استحقاق العلاوة/الترفيع.
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- الأزرار --}}
                        <div class="flex items-center justify-end gap-4">
                            <a href="{{ route('hr.leaves.index') }}"
                                class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">
                                إلغاء
                            </a>
                            <button type="submit"
                                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 flex items-center">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 13l4 4L19 7"></path>
                                </svg>
                                حفظ أمر الإجازة
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

    {{-- Select2 CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    {{-- jQuery و Select2 JS --}}
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // تفعيل Select2 للموظفين
            $('.select2-employees').select2({
                placeholder: 'ابحث عن الموظف (الاسم أو رقم الوظيفة)...',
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

            // تحديث تاريخ النهاية عند تغيير تاريخ البداية
            $('#start_date').on('change', function() {
                $('#end_date').attr('min', $(this).val());
                updateEndDate();
            });

            // تحديث تاريخ النهاية عند تغيير نوع الإجازة
            $('#leave_type_id').on('change', function() {
                updateEndDate();
            });

            // دالة لحساب وتحديث تاريخ النهاية بناءً على نوع الإجازة
            function updateEndDate() {
                const selectedOption = $('#leave_type_id option:selected');
                const durationMonths = selectedOption.data('duration-months');
                const startDate = $('#start_date').val();

                // إذا كان هناك عدد أشهر محدد وتاريخ بداية
                if (durationMonths && startDate) {
                    // تحويل تاريخ البداية إلى كائن Date
                    const start = new Date(startDate);

                    // إضافة عدد الأشهر
                    const end = new Date(start);
                    end.setMonth(end.getMonth() + parseInt(durationMonths));

                    // تنسيق التاريخ بصيغة YYYY-MM-DD
                    const endDateStr = end.toISOString().split('T')[0];

                    // تعيين تاريخ النهاية
                    $('#end_date').val(endDateStr);
                } else if (!durationMonths) {
                    // إذا لم يكن هناك عدد أشهر محدد، نفرغ حقل تاريخ النهاية
                    $('#end_date').val('');
                }
            }
        });
    </script>
</x-app-layout>
