<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('إلغاء العقوبة') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">

                    <!-- معلومات العقوبة -->
                    <div class="mb-6 p-4 bg-red-50 rounded-lg border border-red-200">
                        <h3 class="font-semibold text-lg mb-3 text-red-800">العقوبة المراد إلغاؤها:</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">الموظف:</p>
                                <p class="font-semibold">{{ $penalty->employee->full_name }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">الرقم الوظيفي:</p>
                                <p class="font-semibold">{{ $penalty->employee->job_number }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">نوع العقوبة:</p>
                                <p class="font-semibold">{{ $penalty->penaltyType->penalty_name }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">تاريخ العقوبة:</p>
                                <p class="font-semibold">{{ $penalty->penalty_date->format('Y-m-d') }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">رقم الأمر:</p>
                                <p class="font-semibold">{{ $penalty->penalty_order_number }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">التأخير:</p>
                                <p class="font-semibold text-red-600">{{ $penalty->calculated_delay_months }} شهر</p>
                            </div>
                        </div>
                    </div>

                    <!-- نموذج الإلغاء -->
                    <form method="POST" action="{{ route('hr.penalties.cancel', $penalty->id) }}">
                        @csrf

                        <div class="mb-4">
                            <x-input-label for="cancellation_order_number" :value="__('رقم أمر الإلغاء')" />
                            <x-text-input id="cancellation_order_number" type="text" name="cancellation_order_number"
                                class="block mt-1 w-full" :value="old('cancellation_order_number')" required placeholder="مثال: 123/أ/2024" />
                            <x-input-error :messages="$errors->get('cancellation_order_number')" class="mt-2" />
                        </div>

                        <div class="mb-4">
                            <x-input-label for="cancellation_date" :value="__('تاريخ الإلغاء (اختياري)')" />
                            <x-text-input id="cancellation_date" type="date" name="cancellation_date"
                                class="block mt-1 w-full" :value="old('cancellation_date', now()->format('Y-m-d'))" />
                            <x-input-error :messages="$errors->get('cancellation_date')" class="mt-2" />
                            <p class="mt-1 text-sm text-gray-500">إذا تُرك فارغاً، سيُستخدم تاريخ اليوم</p>
                        </div>

                        <div class="mb-6">
                            <x-input-label for="cancellation_reason" :value="__('سبب الإلغاء')" />
                            <select id="cancellation_reason" name="cancellation_reason"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                required>
                                <option value="">اختر السبب...</option>
                                <option value="administrative"
                                    {{ old('cancellation_reason') === 'administrative' ? 'selected' : '' }}>
                                    إداري
                                </option>
                                <option value="judicial"
                                    {{ old('cancellation_reason') === 'judicial' ? 'selected' : '' }}>
                                    قضائي
                                </option>
                                <option value="other" {{ old('cancellation_reason') === 'other' ? 'selected' : '' }}>
                                    أخرى
                                </option>
                            </select>
                            <x-input-error :messages="$errors->get('cancellation_reason')" class="mt-2" />
                            <p class="mt-1 text-sm text-gray-500">
                                📌 لإلغاء العقوبة بموجب كتاب شكر، استخدم
                                <a href="{{ route('hr.penalties.cancel-by-appreciation-form', $penalty->id) }}"
                                    class="text-blue-600 hover:underline">
                                    خيار الإلغاء بالشكر
                                </a>
                            </p>
                        </div>

                        <div class="flex items-center justify-end gap-4">
                            <a href="{{ route('hr.penalties.show', $penalty->id) }}"
                                class="inline-flex items-center px-4 py-2 bg-gray-300 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-400 transition">
                                {{ __('إلغاء') }}
                            </a>

                            <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-orange-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-orange-700 transition">
                                {{ __('تأكيد الإلغاء') }}
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
