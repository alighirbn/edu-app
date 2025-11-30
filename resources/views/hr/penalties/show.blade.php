<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('تفاصيل العقوبة') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            
            <div class="mb-4">
                <a href="{{ route('hr.penalties.index') }}" class="text-blue-600 hover:text-blue-900">
                    ← {{ __('العودة للقائمة') }}
                </a>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    
                    <div class="mb-6 p-4 rounded-lg {{ $penalty->is_cancelled ? 'bg-gray-100' : ($penalty->isActive() ? 'bg-red-50' : 'bg-yellow-50') }}">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-semibold">{{ __('حالة العقوبة') }}</h3>
                                <p class="text-sm mt-1">
                                    @if($penalty->is_cancelled)
                                        <span class="font-medium text-gray-700">ملغاة</span>
                                    @elseif($penalty->isActive())
                                        <span class="font-medium text-red-700">نافذة</span>
                                    @else
                                        <span class="font-medium text-yellow-700">منتهية</span>
                                    @endif
                                </p>
                            </div>
                            @if(!$penalty->is_cancelled)
                                <a href="{{ route('hr.penalties.cancel.form', $penalty->id) }}" 
                                   class="px-4 py-2 bg-orange-600 text-white rounded-md hover:bg-orange-700 transition">
                                    {{ __('إلغاء العقوبة') }}
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="col-span-2 border-b pb-4">
                            <h3 class="text-lg font-semibold mb-3">{{ __('معلومات الموظف') }}</h3>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-sm text-gray-500">الاسم</p>
                                    <p class="font-medium">{{ $penalty->employee->full_name }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">رقم الوظيفة</p>
                                    <p class="font-medium">{{ $penalty->employee->job_number }}</p>
                                </div>
                            </div>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">نوع العقوبة</p>
                            <p class="font-medium">{{ $penalty->penaltyType->name }}</p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">تاريخ العقوبة</p>
                            <p class="font-medium">{{ $penalty->penalty_date }}</p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">أشهر التأخير</p>
                            <p class="font-medium text-red-600">{{ $penalty->delay_months }} شهر</p>
                        </div>

                        @if($penalty->penalty_order_number)
                        <div>
                            <p class="text-sm text-gray-500">رقم الأمر</p>
                            <p class="font-medium">{{ $penalty->penalty_order_number }}</p>
                        </div>
                        @endif

                        @if($penalty->is_cancelled)
                        <div class="col-span-2 border-t pt-4 mt-4">
                            <h4 class="font-semibold mb-2">معلومات الإلغاء</h4>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-sm text-gray-500">رقم أمر الإلغاء</p>
                                    <p class="font-medium">{{ $penalty->cancellation_order_number }}</p>
                                </div>
                                @if($penalty->cancellation_date)
                                <div>
                                    <p class="text-sm text-gray-500">تاريخ الإلغاء</p>
                                    <p class="font-medium">{{ $penalty->cancellation_date }}</p>
                                </div>
                                @endif
                            </div>
                        </div>
                        @endif

                        @if($penalty->notes)
                        <div class="col-span-2">
                            <p class="text-sm text-gray-500">ملاحظات</p>
                            <p class="font-medium">{{ $penalty->notes }}</p>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>