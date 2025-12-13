<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            إلغاء الغياب بأمر إداري
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">

            @if ($errors->any())
                <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                        ⚠️ إلغاء الغياب
                    </h3>

                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded">
                        <p class="text-sm text-gray-700 mb-2">
                            <strong>الموظف:</strong> {{ $absence->employee->full_name }}
                        </p>
                        <p class="text-sm text-gray-700 mb-2">
                            <strong>الفترة:</strong> من {{ $absence->start_date->format('Y-m-d') }} إلى {{ $absence->end_date->format('Y-m-d') }}
                        </p>
                        <p class="text-sm text-gray-700">
                            <strong>عدد الأيام:</strong> {{ $absence->total_days }} يوم
                        </p>
                    </div>

                    <form method="POST" action="{{ route('hr.absences.cancel', $absence->id) }}">
                        @csrf

                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                رقم أمر الإلغاء <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="cancellation_order_number" required
                                value="{{ old('cancellation_order_number') }}"
                                placeholder="مثال: إلغاء-001/2024"
                                class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                تاريخ أمر الإلغاء <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="cancellation_order_date" required
                                value="{{ old('cancellation_order_date') }}"
                                class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                سبب الإلغاء
                            </label>
                            <textarea name="cancellation_reason" rows="3"
                                class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                placeholder="اذكر سبب الإلغاء (اختياري)">{{ old('cancellation_reason') }}</textarea>
                        </div>

                        <div class="flex gap-3">
                            <button type="submit"
                                class="px-6 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition">
                                تأكيد الإلغاء
                            </button>
                            <a href="{{ route('hr.absences.show', $absence->id) }}"
                                class="px-6 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition">
                                رجوع
                            </a>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
