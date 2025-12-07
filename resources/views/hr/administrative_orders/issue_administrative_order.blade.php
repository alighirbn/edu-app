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
                            إصدار الأمر الإداري
                        </h3>
                        <nav class="text-sm text-gray-600">
                            <a href="{{ route('hr.administrative-orders.index') }}" class="text-blue-600 hover:underline">
                                الأوامر الإدارية
                            </a>
                            /
                            <a href="{{ route('hr.administrative-orders.show', $order->id) }}" class="text-blue-600 hover:underline">
                                {{ $order->title }}
                            </a>
                            / إصدار الأمر الإداري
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
                                <h4 class="text-sm font-semibold text-gray-600 mb-1">الحالة الحالية</h4>
                                <p class="text-lg font-bold text-indigo-800">{{ $order->current_stage }}</p>
                            </div>
                        </div>
                    </div>

                    {{-- نموذج إصدار الأمر الإداري --}}
                    <form action="{{ route('hr.administrative-orders.issue-administrative-order', $order->id) }}" method="POST">
                        @csrf

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            {{-- رقم الأمر الإداري --}}
                            <div>
                                <label for="administrative_order_number" class="block text-sm font-medium text-gray-700 mb-2">
                                    رقم الأمر الإداري <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="administrative_order_number" id="administrative_order_number" required
                                    value="{{ old('administrative_order_number') }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    placeholder="مثال: 789/2024">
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
                                    value="{{ old('administrative_order_date', now()->format('Y-m-d')) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('administrative_order_date')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- معلومات إضافية --}}
                        <div class="bg-gray-50 p-6 rounded-lg mb-6">
                            <h4 class="font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-info-circle ml-2 text-indigo-600"></i>
                                معلومات الأمر الإداري
                            </h4>
                            <div class="space-y-2 text-sm text-gray-700">
                                <p>
                                    <i class="fas fa-check-circle text-green-500 ml-2"></i>
                                    سيتم حفظ رقم وتاريخ الأمر الإداري في النظام
                                </p>
                                <p>
                                    <i class="fas fa-check-circle text-green-500 ml-2"></i>
                                    بعد إصدار الأمر الإداري، يمكنك تنفيذ الترفيعات على الموظفين
                                </p>
                                <p>
                                    <i class="fas fa-exclamation-triangle text-yellow-500 ml-2"></i>
                                    رقم الأمر الإداري يجب أن يكون فريداً ولا يتكرر
                                </p>
                            </div>
                        </div>

                        {{-- ملخص المراحل السابقة --}}
                        <div class="bg-blue-50 p-6 rounded-lg mb-6">
                            <h4 class="font-semibold text-gray-800 mb-4">ملخص المراحل السابقة</h4>
                            <div class="space-y-2 text-sm">
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-600 flex items-center">
                                        <i class="fas fa-file-alt ml-2 text-blue-600"></i>
                                        المحضر
                                    </span>
                                    <span class="font-semibold">{{ $order->protocol_number }} - {{ $order->protocol_date?->format('Y-m-d') }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-600 flex items-center">
                                        <i class="fas fa-gavel ml-2 text-purple-600"></i>
                                        القرار
                                    </span>
                                    <span class="font-semibold">{{ $order->decision_number }} - {{ $order->decision_date?->format('Y-m-d') }}</span>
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
                                <i class="fas fa-save ml-2"></i>
                                حفظ الأمر الإداري
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
