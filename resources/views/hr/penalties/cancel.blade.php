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
                    
                    <div class="mb-6 p-4 bg-red-50 rounded-lg">
                        <h3 class="font-semibold mb-2">العقوبة المراد إلغاؤها:</h3>
                        <p><span class="text-gray-600">الموظف:</span> {{ $penalty->employee->full_name }}</p>
                        <p><span class="text-gray-600">نوع العقوبة:</span> {{ $penalty->penaltyType->name }}</p>
                        <p><span class="text-gray-600">التاريخ:</span> {{ $penalty->penalty_date }}</p>
                    </div>

                    <form method="POST" action="{{ route('hr.penalties.cancel', $penalty->id) }}">
                        @csrf

                        <div class="mb-4">
                            <x-input-label for="cancellation_order_number" :value="__('رقم أمر الإلغاء')" />
                            <x-text-input id="cancellation_order_number" type="text" name="cancellation_order_number" 
                                          class="block mt-1 w-full" :value="old('cancellation_order_number')" required />
                            <x-input-error :messages="$errors->get('cancellation_order_number')" class="mt-2" />
                        </div>

                        <div class="mb-4">
                            <x-input-label for="cancellation_date" :value="__('تاريخ الإلغاء (اختياري)')" />
                            <x-text-input id="cancellation_date" type="date" name="cancellation_date" 
                                          class="block mt-1 w-full" :value="old('cancellation_date')" />
                            <x-input-error :messages="$errors->get('cancellation_date')" class="mt-2" />
                        </div>

                        <div class="flex items-center justify-end gap-4">
                            <a href="{{ route('hr.penalties.show', $penalty->id) }}" 
                               class="inline-flex items-center px-4 py-2 bg-gray-300 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-400 transition">
                                {{ __('إلغاء') }}
                            </a>
                            
                            <x-primary-button class="bg-orange-600 hover:bg-orange-700">
                                {{ __('تأكيد الإلغاء') }}
                            </x-primary-button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>