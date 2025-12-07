<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            الأوامر الإدارية
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">

                    <div class="mb-6">
                        <h3 class="text-2xl font-bold text-gray-800 mb-2">
                            إرسال للأمر الإداري
                        </h3>
                        <nav class="text-sm text-gray-600">
                            <a href="{{ route('hr.administrative-orders.index') }}" class="text-blue-600 hover:underline">
                                الأوامر الإدارية
                            </a>
                            /
                            <a href="{{ route('hr.administrative-orders.show', $order->id) }}" class="text-blue-600 hover:underline">
                                {{ $order->title }}
                            </a>
                            / إرسال للأمر الإداري
                        </nav>
                    </div>

                    {{-- معلومات القائمة --}}
                    <div class="bg-indigo-50 border-l-4 border-indigo-500 p-6 mb-6 rounded-lg">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <h4 class="text-sm font-semibold text-gray-600 mb-1">نوع الأمر</h4>
                                <p class="text-lg font-bold text-indigo-800">ترفيعات</p>
                            </div>
                            <div>
                                <h4 class="text-sm font-semibold text-gray-600 mb-1">عدد الموظفين</h4>
                                <p class="text-lg font-bold text-indigo-800">{{ $order->employee_count }} موظف</p>
                            </div>
                            <div>
                                <h4 class="text-sm font-semibold text-gray-600 mb-1">رقم القرار</h4>
                                <p class="text-lg font-bold text-indigo-800">{{ $order->decision_number }}</p>
                            </div>
                            <div>
                                <h4 class="text-sm font-semibold text-gray-600 mb-1">تاريخ القرار</h4>
                                <p class="text-lg font-bold text-indigo-800">{{ $order->decision_date?->format('Y-m-d') }}</p>
                            </div>
                        </div>
                    </div>

                    {{-- تحذير --}}
                    <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 mb-6">
                        <div class="flex items-start">
                            <i class="fas fa-exclamation-triangle text-yellow-600 mt-1 ml-3"></i>
                            <div>
                                <h4 class="font-semibold text-yellow-800">تنبيه</h4>
                                <p class="text-sm text-yellow-700 mt-1">
                                    عند إرسال القائمة للأمر الإداري، سيتم الانتقال للمرحلة الأخيرة قبل التنفيذ. تأكد من صحة بيانات القرار.
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- نموذج الإرسال --}}
                    <form action="{{ route('hr.administrative-orders.send-to-administrative-order', $order->id) }}" method="POST">
                        @csrf

                        <div class="bg-gray-50 p-6 rounded-lg mb-6">
                            <h4 class="font-semibold text-gray-800 mb-4">ملخص القائمة</h4>
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">عدد الموظفين المستحقين:</span>
                                    <span class="font-semibold">{{ $order->employee_count }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">رقم المحضر:</span>
                                    <span class="font-semibold">{{ $order->protocol_number }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">رقم القرار:</span>
                                    <span class="font-semibold">{{ $order->decision_number }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">المرحلة الحالية:</span>
                                    <span class="font-semibold text-blue-600">{{ $order->current_stage }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">المرحلة التالية:</span>
                                    <span class="font-semibold text-green-600">في انتظار الأمر الإداري</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end space-x-3 space-x-reverse">
                            <a href="{{ route('hr.administrative-orders.show', $order->id) }}"
                                class="inline-flex items-center px-4 py-2 bg-gray-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-600 active:bg-gray-700 focus:outline-none focus:ring ring-gray-300 transition">
                                <i class="fas fa-times ml-2"></i>
                                إلغاء
                            </a>

                            <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 active:bg-indigo-800 focus:outline-none focus:ring ring-indigo-300 transition">
                                <i class="fas fa-paper-plane ml-2"></i>
                                إرسال للأمر الإداري
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
