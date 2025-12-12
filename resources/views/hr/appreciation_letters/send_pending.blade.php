<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            كتب الشكر
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">

            {{-- العنوان الأساسي --}}
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-bold text-gray-800">
                    إرسال الكتاب إلى الصادرة
                </h2>

                <a href="{{ route('hr.appreciation-letters.show', $letter->id) }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-gray-700 active:bg-gray-800 focus:outline-none focus:ring ring-gray-300 transition">
                    <i class="fas fa-arrow-right ml-2"></i>
                    العودة لتفاصيل الكتاب
                </a>
            </div>

            {{-- بانر علوي يشرح الخطوة --}}
            <div
                class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16.072 11.000A4 4 0 1 0 8 9m8.072 2.000A4 4 0 1 1 8 9m8.072 2.000H21m-13 0H3"></path>
                    </svg>
                    ما معنى إرسال الكتاب إلى الصادرة؟
                </h3>
                <p class="text-sm text-gray-700 mb-2">
                    عند إرسال الكتاب إلى الصادرة، يتم تجميد التعديلات على القائمة وتحويلها إلى حالة
                    <strong>معلق</strong>،
                    لتقوم شعبة الصادرة بمنحها رقم وتاريخ رسميين قبل إصدار الكتاب النهائي في النظام.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- الكارد الرئيسي: معلومات الكتاب + نموذج الإرسال --}}
                <div class="lg:col-span-2 space-y-4">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="px-6 py-4 border-b bg-yellow-50 flex items-center">
                            <h4 class="font-semibold text-yellow-800 flex items-center">
                                <i class="fas fa-paper-plane ml-2"></i>
                                إرسال الكتاب إلى الصادرة
                            </h4>
                        </div>

                        <div class="p-6 space-y-4">

                            {{-- معلومات الكتاب --}}
                            <div class="p-4 bg-blue-50 border border-blue-100 rounded-md text-sm text-gray-800">
                                <h5 class="font-semibold mb-2 flex items-center text-blue-800">
                                    <i class="fas fa-info-circle ml-2"></i>
                                    معلومات الكتاب:
                                </h5>
                                <ul class="list-disc list-inside space-y-1">
                                    <li>
                                        <strong>العنوان:</strong>
                                        {{ $letter->title }}
                                    </li>
                                    <li>
                                        <strong>النوع:</strong>
                                        {{ $letter->type === 'individual' ? 'فردي' : 'جماعي' }}
                                    </li>
                                    <li>
                                        <strong>التصنيف:</strong>
                                        {{ $letter->letter_category === 'regular' ? 'اعتيادي' : 'رئيس الوزراء' }}
                                    </li>
                                    <li>
                                        <strong>السنة:</strong>
                                        {{ $letter->year }}
                                    </li>
                                    @if($letter->type === 'individual')
                                        <li>
                                            <strong>عدد الموظفين:</strong>
                                            {{ $letter->employees->count() }}
                                        </li>
                                    @endif
                                    <li>
                                        <strong>الحالة الحالية:</strong>
                                        <span
                                            class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-200 text-gray-800">
                                            مسودة
                                        </span>
                                    </li>
                                </ul>
                            </div>

                            {{-- ماذا سيحدث بعد الإرسال --}}
                            <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-md text-sm text-gray-800">
                                <h6 class="font-semibold mb-2 flex items-center text-yellow-800">
                                    <i class="fas fa-exclamation-triangle ml-2"></i>
                                    ما هي الخطوة التالية؟
                                </h6>
                                <p class="mb-2">عند إرسال الكتاب إلى الصادرة:</p>
                                <ul class="list-disc list-inside space-y-1">
                                    <li>سيتحول من حالة <strong>مسودة</strong> إلى حالة <strong>معلق</strong>.</li>
                                    <li>سيتم اعتماد القائمة النهائية وإرسالها إلى قسم الصادرة.</li>
                                    <li>قسم الصادرة سيمنحك رقم وتاريخ الكتاب الرسمي.</li>
                                    <li>بعد الحصول على الرقم والتاريخ، تقوم بإدخالهما في النظام من شاشة
                                        <strong>إصدار الكتاب</strong>.
                                    </li>
                                </ul>
                            </div>

                            <form action="{{ route('hr.appreciation-letters.send-pending', $letter->id) }}"
                                method="POST" id="send-form" class="space-y-4">
                                @csrf

                                {{-- checkbox التأكيد --}}
                                <div>
                                    <label class="inline-flex items-start text-sm text-gray-800 cursor-pointer">
                                        <input type="checkbox"
                                            class="mt-1 rounded border-gray-300 text-yellow-600 shadow-sm focus:border-yellow-500 focus:ring-yellow-500"
                                            id="confirm_send" required>
                                        <span class="mr-2">
                                            <strong>أؤكد أنني راجعت القائمة وجاهز لإرسالها إلى الصادرة.</strong>
                                        </span>
                                    </label>
                                </div>

                                {{-- الأزرار --}}
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-2">
                                    <button type="submit"
                                        class="inline-flex items-center justify-center px-4 py-3 bg-yellow-500 border border-transparent rounded-md font-semibold text-sm text-white tracking-widest hover:bg-yellow-600 active:bg-yellow-700 focus:outline-none focus:ring ring-yellow-300 transition disabled:opacity-50 disabled:cursor-not-allowed"
                                        id="send-btn" disabled>
                                        <i class="fas fa-paper-plane ml-2"></i>
                                        إرسال إلى الصادرة
                                    </button>

                                    <a href="{{ route('hr.appreciation-letters.show', $letter->id) }}"
                                        class="inline-flex items-center justify-center px-4 py-3 bg-gray-500 border border-transparent rounded-md font-semibold text-sm text-white tracking-widest hover:bg-gray-600 active:bg-gray-700 focus:outline-none focus:ring ring-gray-300 transition">
                                        <i class="fas fa-times ml-2"></i>
                                        إلغاء والعودة
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- قائمة الموظفين المختصرة (للكتب الفردية فقط) --}}
                @if($letter->type === 'individual')
                    <div class="lg:col-span-1">
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="px-6 py-4 border-b bg-gray-100 flex items-center justify-between">
                                <h5 class="font-semibold text-gray-800 flex items-center">
                                    <i class="fas fa-users ml-2"></i>
                                    الموظفون في الكتاب
                                </h5>
                                <span class="text-xs text-gray-500">
                                    {{ $letter->employees->count() }} موظف
                                </span>
                            </div>
                            <div class="p-4">
                                @if($letter->employees->count() > 100)
                                    <div class="mb-3 p-2 bg-yellow-50 border border-yellow-200 rounded text-xs text-yellow-800">
                                        <i class="fas fa-info-circle"></i>
                                        يتم عرض أول 100 موظف فقط. للاطلاع على القائمة الكاملة، راجع صفحة التفاصيل.
                                    </div>
                                @endif
                                <div class="space-y-2 max-h-80 overflow-y-auto">
                                    @foreach ($letter->employees as $employee)
                                        <div
                                            class="border border-gray-200 rounded-md px-3 py-2 text-sm hover:bg-gray-50 transition">
                                            <div class="flex items-center justify-between mb-1">
                                                <h6 class="font-semibold text-gray-800">
                                                    {{ $employee->full_name }}
                                                </h6>
                                                <small class="text-gray-500">
                                                    {{ $employee->job_number }}
                                                </small>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

            </div> {{-- /grid --}}
        </div>
    </div>

    <script>
        $(document).ready(function() {
            // تفعيل زر الإرسال عند التأكيد
            $('#confirm_send').change(function() {
                $('#send-btn').prop('disabled', !this.checked);
            });

            // تأكيد قبل الإرسال
            $('#send-form').submit(function(e) {
                if (!$('#confirm_send').is(':checked')) {
                    e.preventDefault();
                    alert('يجب تأكيد الإرسال أولاً');
                    return false;
                }

                const confirmed = confirm(
                    'هل أنت متأكد من إرسال الكتاب إلى الصادرة؟\n\n' +
                    'سيتغير حالة الكتاب إلى "معلق" ولن يمكن التعديل عليه.'
                );

                if (!confirmed) {
                    e.preventDefault();
                    return false;
                }

                // تعطيل الزر لمنع النقر المزدوج
                $('#send-btn')
                    .prop('disabled', true)
                    .html('<i class="fas fa-spinner fa-spin ml-2"></i> جارِ الإرسال...');
            });
        });
    </script>
</x-app-layout>
