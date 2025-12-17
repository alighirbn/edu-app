<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            إنشاء محضر لجنة احتساب الشهادة
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            {{-- العنوان + زر العودة --}}
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-bold text-gray-800">
                    إنشاء محضر اللجنة
                </h2>

                <a href="{{ route('hr.academic-placement.show', $order->id) }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-gray-700 active:bg-gray-800 focus:outline-none focus:ring ring-gray-300 transition">
                    <i class="fas fa-arrow-right ml-2"></i>
                    العودة للأمر
                </a>
            </div>

            {{-- البانر التوضيحي --}}
            <div class="bg-gradient-to-r from-blue-50 to-purple-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    إنشاء محضر اللجنة
                </h3>
                <p class="text-sm text-gray-700">
                    المحضر هو وثيقة رسمية تُثبت موافقة لجنة احتساب الشهادة على القائمة. يجب إدخال رقم المحضر وتاريخه.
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
                            <span class="text-gray-600">تاريخ الإنشاء:</span>
                            <span class="font-semibold mr-2">{{ $order->created_date->format('Y-m-d') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- نموذج إنشاء المحضر --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="px-6 py-4 border-b bg-gray-800">
                    <h5 class="font-semibold text-white">بيانات المحضر</h5>
                </div>
                <div class="p-6">
                    <form method="POST" action="{{ route('hr.academic-placement.create-protocol', $order->id) }}">
                        @csrf

                        <div class="space-y-6">
                            {{-- رقم المحضر --}}
                            <div>
                                <label for="protocol_number" class="block text-sm font-medium text-gray-700 mb-2">
                                    رقم المحضر <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="protocol_number" id="protocol_number" required
                                    value="{{ old('protocol_number') }}"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    placeholder="مثال: 123/2025">
                                @error('protocol_number')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- تاريخ المحضر --}}
                            <div>
                                <label for="protocol_date" class="block text-sm font-medium text-gray-700 mb-2">
                                    تاريخ المحضر <span class="text-red-500">*</span>
                                </label>
                                <input type="date" name="protocol_date" id="protocol_date" required
                                    value="{{ old('protocol_date', date('Y-m-d')) }}"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                @error('protocol_date')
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
                                    class="inline-flex items-center px-6 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-blue-700 focus:outline-none focus:ring ring-blue-300 transition">
                                    <i class="fas fa-check-circle ml-2"></i>
                                    إنشاء المحضر
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
