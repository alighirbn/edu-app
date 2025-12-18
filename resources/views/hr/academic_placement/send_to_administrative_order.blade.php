<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            إرسال أمر احتساب الشهادة للأمر الإداري
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            {{-- العنوان + زر العودة --}}
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-bold text-gray-800">
                    إرسال للأمر الإداري
                </h2>

                <a href="{{ route('hr.academic-placement.show', $order->id) }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-gray-700 active:bg-gray-800 focus:outline-none focus:ring ring-gray-300 transition">
                    <i class="fas fa-arrow-right ml-2"></i>
                    العودة للأمر
                </a>
            </div>

            {{-- البانر التوضيحي --}}
            <div class="bg-gradient-to-r from-pink-50 to-purple-50 border-l-4 border-pink-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-pink-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    إرسال الأمر للأمر الإداري
                </h3>
                <p class="text-sm text-gray-700">
                    بعد إرسال الأمر للأمر الإداري، سيتم تغيير حالته لـ "بانتظار الأمر الإداري" ويمكنك بعدها إصدار الأمر الإداري النهائي.
                </p>
            </div>

            {{-- معلومات الأمر --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="px-6 py-4 border-b bg-purple-800">
                    <h5 class="font-semibold text-white">معلومات الأمر</h5>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <span class="text-gray-600">نوع الاحتساب:</span>
                            <span class="font-semibold mr-2">
                                {{ $order->placement_type === 'all' ? 'جميع الشهادات' : 'الشهادات العليا فقط' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-gray-600">عدد الموظفين:</span>
                            <span class="font-semibold mr-2">{{ $order->employee_count }} موظف</span>
                        </div>
                        <div>
                            <span class="text-gray-600">رقم المحضر:</span>
                            <span class="font-semibold mr-2">{{ $order->protocol_number }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">تاريخ المحضر:</span>
                            <span class="font-semibold mr-2">{{ $order->protocol_date?->format('Y-m-d') }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">رقم القرار:</span>
                            <span class="font-semibold mr-2">{{ $order->decision_number }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">تاريخ القرار:</span>
                            <span class="font-semibold mr-2">{{ $order->decision_date?->format('Y-m-d') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- نموذج التأكيد --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="px-6 py-4 border-b bg-gray-800">
                    <h5 class="font-semibold text-white">تأكيد العملية</h5>
                </div>
                <div class="p-6">
                    <form method="POST" action="{{ route('hr.academic-placement.send-to-administrative-order', $order->id) }}">
                        @csrf

                        <div class="mb-6">
                            <div class="flex items-center p-4 mb-4 text-sm text-pink-800 rounded-lg bg-pink-50 border border-pink-300">
                                <svg class="flex-shrink-0 inline w-4 h-4 ml-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM9.5 4a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM12 15H8a1 1 0 0 1 0-2h1v-3H8a1 1 0 0 1 0-2h2a1 1 0 0 1 1 1v4h1a1 1 0 0 1 0 2Z"/>
                                </svg>
                                <div>
                                    <span class="font-medium">تنبيه!</span> هل أنت متأكد من إرسال هذا الأمر للأمر الإداري؟ تأكد من صحة بيانات المحضر والقرار قبل المتابعة.
                                </div>
                            </div>
                        </div>

                        {{-- أزرار الإجراءات --}}
                        <div class="flex justify-end gap-3">
                            <a href="{{ route('hr.academic-placement.show', $order->id) }}"
                                class="inline-flex items-center px-4 py-2 bg-gray-300 border border-transparent rounded-md font-semibold text-xs text-gray-700 tracking-widest hover:bg-gray-400 focus:outline-none focus:ring ring-gray-300 transition">
                                إلغاء
                            </a>

                            <button type="submit"
                                class="inline-flex items-center px-6 py-2 bg-pink-500 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-pink-600 focus:outline-none focus:ring ring-pink-300 transition">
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
