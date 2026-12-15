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
                            إنشاء الأمر الإداري
                        </h3>
                        <p class="text-sm text-gray-600 mb-2">أدخل عدد وتاريخ القرار بعد توقيعه، وبعدها تكدر تطبع الأمر الإداري أو تصدره.</p>
                        <nav class="text-sm text-gray-600">
                            <a href="{{ route('hr.administrative-orders.index') }}" class="text-blue-600 hover:underline">
                                الأوامر الإدارية
                            </a>
                            /
                            <a href="{{ route('hr.administrative-orders.show', $order->id) }}" class="text-blue-600 hover:underline">
                                {{ $order->title }}
                            </a>
                            / إنشاء الأمر الإداري
                        </nav>
                    </div>

                    {{-- معلومات القائمة --}}
                    <div class="bg-purple-50 border-l-4 border-purple-500 p-6 mb-6 rounded-lg">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <h4 class="text-sm font-semibold text-gray-600 mb-1">نوع الأمر</h4>
                                <p class="text-lg font-bold text-purple-800">ترفيعات</p>
                            </div>
                            <div>
                                <h4 class="text-sm font-semibold text-gray-600 mb-1">عدد الموظفين</h4>
                                <p class="text-lg font-bold text-purple-800">{{ $order->employee_count }} موظف</p>
                            </div>
                            <div>
                                <h4 class="text-sm font-semibold text-gray-600 mb-1">رقم المحضر</h4>
                                <p class="text-lg font-bold text-purple-800">{{ $order->protocol_number }}</p>
                            </div>
                            <div>
                                <h4 class="text-sm font-semibold text-gray-600 mb-1">الحالة الحالية</h4>
                                <p class="text-lg font-bold text-purple-800">{{ $order->current_stage }}</p>
                            </div>
                        </div>
                    </div>

                    {{-- نموذج إصدار القرار --}}
                    <form action="{{ route('hr.administrative-orders.issue-decision', $order->id) }}" method="POST">
                        @csrf

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            {{-- رقم القرار --}}
                            <div>
                                <label for="decision_number" class="block text-sm font-medium text-gray-700 mb-2">
                                    رقم القرار <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="decision_number" id="decision_number" required
                                    value="{{ old('decision_number') }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500"
                                    placeholder="مثال: 456/2024">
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
                                    value="{{ old('decision_date', now()->format('Y-m-d')) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500">
                                @error('decision_date')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- معلومات إضافية --}}
                        <div class="bg-gray-50 p-6 rounded-lg mb-6">
                            <h4 class="font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-info-circle ml-2 text-purple-600"></i>
                                معلومات القرار
                            </h4>
                            <div class="space-y-2 text-sm text-gray-700">
                                <p>
                                    <i class="fas fa-check-circle text-green-500 ml-2"></i>
                                    سيتم حفظ رقم وتاريخ القرار في النظام
                                </p>
                                <p>
                                    <i class="fas fa-check-circle text-green-500 ml-2"></i>
                                    بعد الحفظ تطلع أزرار طباعة الأمر الإداري وإصداره
                                </p>
                                <p>
                                    <i class="fas fa-exclamation-triangle text-yellow-500 ml-2"></i>
                                    رقم القرار يجب أن يكون فريداً ولا يتكرر
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center justify-end space-x-3 space-x-reverse">
                            <a href="{{ route('hr.administrative-orders.show', $order->id) }}"
                                class="inline-flex items-center px-4 py-2 bg-gray-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-600 active:bg-gray-700 focus:outline-none focus:ring ring-gray-300 transition">
                                <i class="fas fa-times ml-2"></i>
                                إلغاء
                            </a>

                            <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-purple-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-purple-700 active:bg-purple-800 focus:outline-none focus:ring ring-purple-300 transition">
                                <i class="fas fa-save ml-2"></i>
                                حفظ وإنشاء الأمر الإداري
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
