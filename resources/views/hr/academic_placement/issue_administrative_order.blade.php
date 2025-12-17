<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            إصدار أمر إداري لاحتساب الشهادة
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            {{-- العنوان + زر العودة --}}
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-bold text-gray-800">
                    إصدار الأمر الإداري
                </h2>

                <a href="{{ route('hr.academic-placement.show', $order->id) }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-gray-700 active:bg-gray-800 focus:outline-none focus:ring ring-gray-300 transition">
                    <i class="fas fa-arrow-right ml-2"></i>
                    العودة للأمر
                </a>
            </div>

            {{-- البانر التوضيحي --}}
            <div class="bg-gradient-to-r from-indigo-50 to-purple-50 border-l-4 border-indigo-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    إصدار الأمر الإداري
                </h3>
                <p class="text-sm text-gray-700">
                    الأمر الإداري هو الوثيقة النهائية التي تصدر من الجهة المختصة لتنفيذ احتساب الشهادات. بعد إصدار الأمر يمكن تنفيذه على بيانات الموظفين.
                </p>
            </div>

            {{-- معلومات الأمر --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="px-6 py-4 border-b bg-indigo-800">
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
                            <span class="font-semibold mr-2">{{ $order->protocol_date->format('Y-m-d') }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">رقم القرار:</span>
                            <span class="font-semibold mr-2">{{ $order->decision_number }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">تاريخ القرار:</span>
                            <span class="font-semibold mr-2">{{ $order->decision_date->format('Y-m-d') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- نموذج إصدار الأمر الإداري --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="px-6 py-4 border-b bg-gray-800">
                    <h5 class="font-semibold text-white">بيانات الأمر الإداري</h5>
                </div>
                <div class="p-6">
                    <form method="POST" action="{{ route('hr.academic-placement.issue-administrative-order', $order->id) }}">
                        @csrf

                        <div class="space-y-6">
                            {{-- رقم الأمر الإداري --}}
                            <div>
                                <label for="administrative_order_number" class="block text-sm font-medium text-gray-700 mb-2">
                                    رقم الأمر الإداري <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="administrative_order_number" id="administrative_order_number" required
                                    value="{{ old('administrative_order_number') }}"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    placeholder="مثال: 789/2025">
                                @error('administrative_order_number')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- تاريخ الأمر الإداري --}}
                            <div>
                                <label for="administrative_order_date" class="block text-sm font-medium text-gray-700 mb-2">
                                    تاريخ الأمر الإداري <span class="text-red-500">*</span>
                                </label>
                                <input type="date" name="administrative_order_date" id="administrative_order_date" required
                                    value="{{ old('administrative_order_date', date('Y-m-d')) }}"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('administrative_order_date')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- أزرار الإجراءات --}}
                            <div class="flex justify-end gap-3">
                                <a href="{{ route('hr.academic-placement.show', $order->id) }}"
                                    class="inline-flex items-center px-4 py-2 bg-gray-300 border border-transparent rounded-md font-semibold text-xs text-gray-700 tracking-widest hover:bg-gray-400 focus:outline-none focus:ring ring-gray-300 transition">
                                    إلغاء
                                </a>

                                <button type="submit"
                                    class="inline-flex items-center px-6 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-indigo-700 focus:outline-none focus:ring ring-indigo-300 transition">
                                    <i class="fas fa-stamp ml-2"></i>
                                    إصدار الأمر الإداري
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
