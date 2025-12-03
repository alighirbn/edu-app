<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('إنهاء الإجازة / المباشرة') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">

                    {{-- معلومات الإجازة --}}
                    <div class="mb-6 p-4 bg-blue-50 rounded-lg">
                        <h3 class="font-semibold mb-2">معلومات الإجازة:</h3>
                        <p><span class="text-gray-600">الموظف:</span> {{ $leave->employee->full_name }}</p>
                        <p><span class="text-gray-600">نوع الإجازة:</span> {{ $leave->leaveType->name }}</p>
                        <p><span class="text-gray-600">تاريخ البداية:</span> {{ $leave->start_date }}</p>
                        <p><span class="text-gray-600">المدة حتى الآن:</span> {{ $leave->getDurationInDays() }} يوم</p>
                    </div>

                    <form method="POST" action="{{ route('hr.leaves.end', $leave->id) }}">
                        @csrf

                        {{-- تاريخ المباشرة (تاريخ نهاية الإجازة الفعلي) --}}
                        <div class="mb-4">
                            <label for="return_date" class="block text-sm font-medium text-gray-700">
                                تاريخ المباشرة *
                            </label>
                            <input type="date" id="return_date" name="return_date"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('return_date') border-red-500 @enderror"
                                value="{{ old('return_date', date('Y-m-d')) }}" required>
                            @error('return_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-xs text-gray-500">
                                يجب أن يكون بعد أو مساوي لتاريخ البداية ({{ $leave->start_date }}).
                            </p>
                        </div>

                        {{-- رقم أمر المباشرة --}}
                        <div class="mb-4">
                            <label for="return_order_number" class="block text-sm font-medium text-gray-700">
                                رقم أمر المباشرة *
                            </label>
                            <input type="text" id="return_order_number" name="return_order_number"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('return_order_number') border-red-500 @enderror"
                                value="{{ old('return_order_number') }}" required>
                            @error('return_order_number')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- تاريخ أمر المباشرة --}}
                        <div class="mb-4">
                            <label for="return_order_date" class="block text-sm font-medium text-gray-700">
                                تاريخ أمر المباشرة *
                            </label>
                            <input type="date" id="return_order_date" name="return_order_date"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('return_order_date') border-red-500 @enderror"
                                value="{{ old('return_order_date', date('Y-m-d')) }}" required>
                            @error('return_order_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- ملاحظات إضافية (اختياري - حالياً لا تُخزَّن في إنهاء الإجازة) --}}
                        <div class="mb-4">
                            <label for="notes" class="block text-sm font-medium text-gray-700">ملاحظات إضافية</label>
                            <textarea id="notes" name="notes" rows="3"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('notes') border-red-500 @enderror">{{ old('notes') }}</textarea>
                            @error('notes')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        @if ($leave->leaveType->affectsAllowance() || $leave->leaveType->affectsPromotion())
                            <div class="mb-4 p-4 bg-yellow-50 border border-yellow-200 rounded">
                                <p class="text-sm text-yellow-800">
                                    <i class="fas fa-exclamation-triangle mr-2"></i>
                                    <strong>ملاحظة:</strong> بعد إنهاء هذه الإجازة، سيتم تحديث تواريخ استحقاق
                                    العلاوة/الترفيع تلقائياً وفقاً لمدة الإجازة.
                                </p>
                            </div>
                        @endif

                        {{-- الأزرار --}}
                        <div class="flex items-center justify-end gap-4 mt-6">
                            <a href="{{ route('hr.leaves.show', $leave->id) }}"
                                class="px-4 py-2 bg-gray-300 rounded-md hover:bg-gray-400">
                                إلغاء
                            </a>
                            <button type="submit"
                                class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">
                                <i class="fas fa-check mr-2"></i>
                                إنهاء الإجازة
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
