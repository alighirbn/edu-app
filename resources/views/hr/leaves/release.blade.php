<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('إصدار أمر الانفكاك') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">

                    {{-- معلومات الإجازة --}}
                    <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                        <h3 class="text-lg font-medium mb-3">معلومات الإجازة</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <span class="font-medium">الموظف:</span>
                                {{ $leave->employee->full_name }}
                            </div>
                            <div>
                                <span class="font-medium">نوع الإجازة:</span>
                                {{ $leave->leaveType->name }}
                            </div>
                            <div>
                                <span class="font-medium">تاريخ بداية الإجازة:</span>
                                {{ $leave->start_date->format('Y-m-d') }}
                            </div>
                            <div>
                                <span class="font-medium">رقم أمر الإجازة:</span>
                                {{ $leave->leave_order_number ?? 'غير محدد' }}
                            </div>
                        </div>
                    </div>

                    {{-- تنبيه --}}
                    <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="flex items-start">
                            <svg class="w-5 h-5 text-blue-600 mt-0.5 ml-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <div class="text-sm text-blue-800">
                                <p class="font-medium mb-1">ملاحظة مهمة:</p>
                                <ul class="list-disc list-inside space-y-1">
                                    <li>تاريخ الانفكاك هو التاريخ الذي يبدأ فيه التأثير الفعلي للإجازة</li>
                                    <li>قد يكون تاريخ الانفكاك متأخراً عن تاريخ بداية الإجازة</li>
                                    <li>سيتم إعادة حساب تواريخ الاستحقاق تلقائياً بعد إصدار الأمر</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    {{-- نموذج إصدار الانفكاك --}}
                    <form method="POST" action="{{ route('hr.leaves.release', $leave->id) }}">
                        @csrf

                        {{-- تاريخ الانفكاك --}}
                        <div class="mb-4">
                            <label for="release_date" class="block text-sm font-medium text-gray-700">
                                تاريخ الانفكاك الفعلي *
                            </label>
                            <input type="date" id="release_date" name="release_date"
                                min="{{ $leave->start_date->format('Y-m-d') }}"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('release_date') border-red-500 @enderror"
                                value="{{ old('release_date', $leave->start_date->format('Y-m-d')) }}" required>
                            @error('release_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-xs text-gray-500">
                                يجب أن يكون تاريخ الانفكاك مساوياً أو بعد تاريخ بداية الإجازة
                            </p>
                        </div>

                        {{-- رقم أمر الانفكاك --}}
                        <div class="mb-4">
                            <label for="release_order_number" class="block text-sm font-medium text-gray-700">
                                رقم أمر الانفكاك *
                            </label>
                            <input type="text" id="release_order_number" name="release_order_number"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('release_order_number') border-red-500 @enderror"
                                value="{{ old('release_order_number') }}" placeholder="مثال: 1234/2024" required>
                            @error('release_order_number')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- تاريخ أمر الانفكاك --}}
                        <div class="mb-4">
                            <label for="release_order_date" class="block text-sm font-medium text-gray-700">
                                تاريخ إصدار أمر الانفكاك *
                            </label>
                            <input type="date" id="release_order_date" name="release_order_date"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('release_order_date') border-red-500 @enderror"
                                value="{{ old('release_order_date', now()->format('Y-m-d')) }}" required>
                            @error('release_order_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- الأزرار --}}
                        <div class="flex items-center justify-end gap-4 mt-6">
                            <a href="{{ route('hr.leaves.show', $leave->id) }}"
                                class="px-4 py-2 bg-gray-300 rounded-md hover:bg-gray-400">
                                إلغاء
                            </a>
                            <button type="submit"
                                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                                إصدار أمر الانفكاك
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
