<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            تنفيذ أمر احتساب الشهادة
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">

            {{-- العنوان + زر العودة --}}
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-bold text-gray-800">
                    تنفيذ أمر احتساب الشهادة
                </h2>

                <a href="{{ route('hr.academic-placement.show', $order->id) }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-gray-700 active:bg-gray-800 focus:outline-none focus:ring ring-gray-300 transition">
                    <i class="fas fa-arrow-right ml-2"></i>
                    العودة للأمر
                </a>
            </div>

            {{-- تحذير مهم --}}
            <div class="bg-red-50 border-l-4 border-red-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center text-red-800">
                    <svg class="w-6 h-6 ml-2 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                    تحذير مهم - يرجى القراءة بعناية
                </h3>
                <div class="text-sm text-red-700 space-y-2">
                    <p class="font-semibold">⚠️ تنفيذ الأمر سيقوم بالإجراءات التالية بشكل دائم:</p>
                    <ul class="list-disc list-inside mr-4 space-y-1">
                        <li><strong>تحديث الدرجة الوظيفية والمرحلة</strong> للموظفين حسب الشهادة الجديدة</li>
                        <li><strong>تحديث الراتب الاسمي</strong> للموظفين حسب الدرجة/المرحلة الجديدة</li>
                        <li><strong>تحديث الشهادة الأكاديمية</strong> في بيانات الموظف</li>
                        <li><strong>إعادة حساب تواريخ العلاوات والترفيعات المستقبلية</strong> من تاريخ التخرج</li>
                        <li><strong>تسجيل السجل التاريخي</strong> لاحتساب الشهادة</li>
                    </ul>
                    <p class="font-bold text-red-800 mt-3">⛔ هذا الإجراء لا يمكن التراجع عنه!</p>
                </div>
            </div>

            {{-- معلومات الأمر --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="px-6 py-4 border-b bg-green-800">
                    <h5 class="font-semibold text-white">معلومات الأمر</h5>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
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
                            <span class="text-gray-600">رقم الأمر الإداري:</span>
                            <span class="font-semibold mr-2">{{ $order->administrative_order_number }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">تاريخ الأمر:</span>
                            <span class="font-semibold mr-2">{{ $order->administrative_order_date->format('Y-m-d') }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">رقم المحضر:</span>
                            <span class="font-semibold mr-2">{{ $order->protocol_number }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">رقم القرار:</span>
                            <span class="font-semibold mr-2">{{ $order->decision_number }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ملخص التأثيرات --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="px-6 py-4 border-b bg-blue-800">
                    <h5 class="font-semibold text-white">ملخص التأثيرات على الموظفين</h5>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                            <h6 class="font-semibold text-blue-800 mb-2">📊 الدرجات والمراحل</h6>
                            <p class="text-xs text-gray-700">سيتم تحديث الدرجة والمرحلة الوظيفية لجميع الموظفين حسب الحد الأدنى للشهادة الجديدة</p>
                        </div>

                        <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                            <h6 class="font-semibold text-green-800 mb-2">💰 الرواتب</h6>
                            <p class="text-xs text-gray-700">سيتم تحديث الراتب الاسمي حسب سلم الرواتب للدرجة والمرحلة الجديدة</p>
                        </div>

                        <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                            <h6 class="font-semibold text-purple-800 mb-2">📅 التواريخ المستقبلية</h6>
                            <p class="text-xs text-gray-700">سيتم إعادة حساب تواريخ العلاوات والترفيعات القادمة من تاريخ التخرج</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- نموذج التنفيذ --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="px-6 py-4 border-b bg-gray-800">
                    <h5 class="font-semibold text-white">تأكيد التنفيذ</h5>
                </div>
                <div class="p-6">
                    <form method="POST" action="{{ route('hr.academic-placement.execute', $order->id) }}"
                        onsubmit="return confirm('⚠️ هل أنت متأكد من تنفيذ هذا الأمر؟\n\nسيتم تحديث بيانات {{ $order->employee_count }} موظف وإعادة حساب تواريخ العلاوات والترفيعات.\n\nهذا الإجراء لا يمكن التراجع عنه!');">
                        @csrf

                        <div class="space-y-6">
                            {{-- تاريخ التنفيذ --}}
                            <div>
                                <label for="execution_date" class="block text-sm font-medium text-gray-700 mb-2">
                                    تاريخ التنفيذ <span class="text-red-500">*</span>
                                </label>
                                <input type="date" name="execution_date" id="execution_date" required
                                    value="{{ old('execution_date', date('Y-m-d')) }}"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500">
                                <p class="mt-1 text-xs text-gray-500">
                                    هذا التاريخ سيُسجل كتاريخ التنفيذ الفعلي للأمر (عادة يكون تاريخ اليوم)
                                </p>
                                @error('execution_date')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- تأكيد الفهم --}}
                            <div class="bg-yellow-50 border border-yellow-200 p-4 rounded-lg">
                                <label class="flex items-start">
                                    <input type="checkbox" required
                                        class="mt-1 rounded border-gray-300 text-green-600 focus:ring-green-500">
                                    <span class="mr-2 text-sm text-gray-700">
                                        <strong>أؤكد فهمي</strong> أن هذا الإجراء سيقوم بتحديث بيانات الموظفين بشكل دائم ولا يمكن التراجع عنه،
                                        وأن جميع التواريخ المستقبلية للعلاوات والترفيعات سيتم إعادة حسابها من تاريخ التخرج.
                                    </span>
                                </label>
                            </div>

                            {{-- أزرار الإجراءات --}}
                            <div class="flex justify-end gap-3">
                                <a href="{{ route('hr.academic-placement.show', $order->id) }}"
                                    class="inline-flex items-center px-4 py-2 bg-gray-300 border border-transparent rounded-md font-semibold text-xs text-gray-700 tracking-widest hover:bg-gray-400 focus:outline-none focus:ring ring-gray-300 transition">
                                    إلغاء
                                </a>

                                <button type="submit"
                                    class="inline-flex items-center px-6 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-green-700 focus:outline-none focus:ring ring-green-300 transition">
                                    <i class="fas fa-check-circle ml-2"></i>
                                    تنفيذ الأمر الآن
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- معلومات إضافية --}}
            <div class="mt-6 bg-blue-50 border border-blue-200 p-4 rounded-lg">
                <h6 class="font-semibold text-blue-800 mb-2">ℹ️ معلومات مهمة:</h6>
                <ul class="text-xs text-blue-700 space-y-1 list-disc list-inside">
                    <li>بعد التنفيذ، سيتم تحديث حالة الأمر إلى "منفذ" ولن يمكن تعديله</li>
                    <li>يمكنك عرض السجل التاريخي للتغييرات من صفحة تفاصيل الموظف</li>
                    <li>التواريخ الجديدة للعلاوات والترفيعات ستكون مبنية على تاريخ التخرج المُدخل</li>
                    <li>يُنصح بطباعة القائمة قبل التنفيذ للاحتفاظ بنسخة ورقية</li>
                </ul>
            </div>

        </div>
    </div>
</x-app-layout>
