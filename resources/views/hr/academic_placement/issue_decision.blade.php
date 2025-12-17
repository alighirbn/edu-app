<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            إصدار قرار لجنة احتساب الشهادة
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            {{-- العنوان + زر العودة --}}
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-bold text-gray-800">
                    إصدار قرار اللجنة
                </h2>

                <a href="{{ route('hr.academic-placement.show', $order->id) }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-gray-700 active:bg-gray-800 focus:outline-none focus:ring ring-gray-300 transition">
                    <i class="fas fa-arrow-right ml-2"></i>
                    العودة للأمر
                </a>
            </div>

            {{-- البانر التوضيحي --}}
            <div class="bg-gradient-to-r from-purple-50 to-pink-50 border-l-4 border-purple-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                    </svg>
                    إصدار قرار اللجنة
                </h3>
                <p class="text-sm text-gray-700">
                    القرار هو الموافقة الرسمية من الجهة المختصة على احتساب الشهادات. يجب إدخال رقم القرار وتاريخه.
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
                            <span class="font-semibold mr-2">{{ $order->protocol_date->format('Y-m-d') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- نموذج إصدار القرار --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="px-6 py-4 border-b bg-gray-800">
                    <h5 class="font-semibold text-white">بيانات القرار</h5>
                </div>
                <div class="p-6">
                    <form method="POST" action="{{ route('hr.academic-placement.issue-decision', $order->id) }}">
                        @csrf

                        <div class="space-y-6">
                            {{-- رقم القرار --}}
                            <div>
                                <label for="decision_number" class="block text-sm font-medium text-gray-700 mb-2">
                                    رقم القرار <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="decision_number" id="decision_number" required
                                    value="{{ old('decision_number') }}"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500"
                                    placeholder="مثال: 456/2025">
                                @error('decision_number')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- تاريخ القرار --}}
                            <div>
                                <label for="decision_date" class="block text-sm font-medium text-gray-700 mb-2">
                                    تاريخ القرار <span class="text-red-500">*</span>
                                </label>
                                <input type="date" name="decision_date" id="decision_date" required
                                    value="{{ old('decision_date', date('Y-m-d')) }}"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500">
                                @error('decision_date')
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
                                    class="inline-flex items-center px-6 py-2 bg-purple-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-purple-700 focus:outline-none focus:ring ring-purple-300 transition">
                                    <i class="fas fa-gavel ml-2"></i>
                                    إصدار القرار
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
