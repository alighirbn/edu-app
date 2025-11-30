<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">تنفيذ ترفيع - {{ $employee->full_name }}</h2>
    </x-slot>
    @if ($errors->any())
        <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="mb-6 p-4 bg-green-50 rounded-lg">
                        <h3 class="font-semibold mb-2">معلومات الترفيع:</h3>
                        <p><span class="text-gray-600">الدرجة الحالية:</span> {{ $employee->get_job_grade?->job_grade }}
                        </p>
                        <p><span class="text-gray-600">الدرجة الجديدة:</span> {{ $employee->job_grade_id - 1 }}</p>
                        <p><span class="text-gray-600">تاريخ الاستحقاق:</span> {{ $employee->next_promotion_date }}</p>

                        @if (isset($details))
                            <div class="mt-4 pt-4 border-t border-green-200">
                                <h4 class="font-semibold text-sm mb-2">تفاصيل الحساب:</h4>
                                <div class="grid grid-cols-2 gap-2 text-sm">
                                    <div>
                                        <span class="text-gray-600">المدة المطلوبة:</span>
                                        <span class="font-medium">{{ $details['required_base_months'] }} شهر</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-600">القدم من كتب الشكر:</span>
                                        <span
                                            class="font-medium text-green-600">-{{ $details['appreciation_credit_months'] }}
                                            شهر</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-600">القدم الأكاديمي:</span>
                                        <span
                                            class="font-medium text-green-600">-{{ $details['academic_credit_months'] }}
                                            شهر</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-600">الفترة المدورة:</span>
                                        <span
                                            class="font-medium text-green-600">-{{ $details['carried_service_months'] }}
                                            شهر</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-600">العقوبات:</span>
                                        <span class="font-medium text-red-600">+{{ $details['penalty_delay_months'] }}
                                            شهر</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-600">الإجمالي:</span>
                                        <span class="font-bold">{{ $details['total_required_months'] }} شهر</span>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('hr.promotions.promotion.execute', $employee->id) }}">
                        @csrf

                        <div class="mb-4">
                            <x-input-label for="order_number" :value="__('رقم الأمر (اختياري)')" />
                            <x-text-input id="order_number" name="order_number" type="text" class="block mt-1 w-full"
                                value="{{ old('order_number') }}" />
                        </div>

                        <div class="mb-4">
                            <x-input-label for="order_date" :value="__('تاريخ الأمر (اختياري)')" />
                            <x-text-input id="order_date" name="order_date" type="date" class="block mt-1 w-full"
                                value="{{ old('order_date') }}" />
                        </div>

                        <div class="flex items-center justify-end gap-4">
                            <a href="{{ route('hr.promotions.employee.eligibility', $employee->id) }}"
                                class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">إلغاء</a>
                            <x-primary-button class="bg-green-600 hover:bg-green-700">
                                تأكيد تنفيذ الترفيع
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
