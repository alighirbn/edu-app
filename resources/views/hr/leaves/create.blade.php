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
                                    @endphp
                                    <option value="{{ $type->id }}"
                                        {{ old('leave_type_id') == $type->id ? 'selected' : '' }}>
                                        {{ $type->name }}
                                        @if ($effectLabel)
                                            ({{ $effectLabel }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('leave_type_id')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-xs text-gray-500">
                                الإجازات التي تؤثر على الخدمة سيتم احتساب مدتها في تأجيل استحقاق العلاوة/الترفيع حسب
                                نوعها.
                            </p>
                        </div>

                        {{-- تاريخ البداية --}}
                        <div class="mb-4">
                            <label for="start_date" class="block text-sm font-medium text-gray-700">تاريخ البداية
                                *</label>
                            <input type="date" id="start_date" name="start_date"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('start_date') border-red-500 @enderror"
                                value="{{ old('start_date') }}" required>
                            @error('start_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- تاريخ النهاية --}}
                        <div class="mb-4">
                            <label for="end_date" class="block text-sm font-medium text-gray-700">تاريخ النهاية
                                (اختياري)</label>
                            <input type="date" id="end_date" name="end_date"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('end_date') border-red-500 @enderror"
                                value="{{ old('end_date') }}">
                            @error('end_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-xs text-gray-500">اترك فارغاً إذا كانت الإجازة لا تزال مستمرة.</p>
                        </div>

                        {{-- رقم أمر الإجازة --}}
                        <div class="mb-4">
                            <label for="leave_order_number" class="block text-sm font-medium text-gray-700">
                                رقم أمر الإجازة (اختياري)
                            </label>
                            <input type="text" id="leave_order_number" name="leave_order_number"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('leave_order_number') border-red-500 @enderror"
                                value="{{ old('leave_order_number') }}" placeholder="رقم الأمر الإداري للإجازة">
                            @error('leave_order_number')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- تاريخ أمر الإجازة --}}
                        <div class="mb-4">
                            <label for="leave_order_date" class="block text-sm font-medium text-gray-700">
                                تاريخ أمر الإجازة (اختياري)
                            </label>
                            <input type="date" id="leave_order_date" name="leave_order_date"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('leave_order_date') border-red-500 @enderror"
                                value="{{ old('leave_order_date') }}">
                            @error('leave_order_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- ملاحظات --}}
                        <div class="mb-4">
                            <label for="notes" class="block text-sm font-medium text-gray-700">ملاحظات</label>
                            <textarea id="notes" name="notes" rows="3"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('notes') border-red-500 @enderror">{{ old('notes') }}</textarea>
                            @error('notes')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- الأزرار --}}
                        <div class="flex items-center justify-end gap-4">
                            <a href="{{ route('hr.leaves.index') }}"
                                class="px-4 py-2 bg-gray-300 rounded-md hover:bg-gray-400">
                                إلغاء
                            </a>
                            <button type="submit"
                                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                                حفظ الإجازة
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
        });
    </script>
</x-app-layout>
