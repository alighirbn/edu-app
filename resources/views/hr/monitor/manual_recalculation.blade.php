<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            إعادة حساب يدوية
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="flex gap-2 p-6 mb-6 ">
                <x-hr-dashboard-button class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition" />

                <a href="{{ route('hr.monitor.recalculation') }}"
                    class="px-4 py-2 bg-white text-gray-700 hover:bg-gray-100 border border-gray-300 rounded transition font-semibold">
                    ← رجوع
                </a>

            </div>
            {{-- بانر علوي --}}
            <div class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <div class="flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-semibold mb-2 flex items-center">
                            <svg class="w-6 h-6 mr-2 text-blue-600" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z">
                                </path>
                            </svg>
                            إعادة حساب تواريخ الاستحقاق
                        </h3>
                        <p class="text-sm text-gray-700">
                            إعادة الحساب ستتم في الخلفية. يمكنك متابعة التقدم من صفحة المراقبة.
                        </p>
                    </div>

                </div>
            </div>

            {{-- إحصائيات سريعة --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-center">
                        <h3 class="text-3xl font-bold text-blue-600">{{ number_format($stats['total']) }}</h3>
                        <p class="text-sm text-gray-600 mt-2">إجمالي الموظفين</p>
                    </div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-center">
                        <h3 class="text-3xl font-bold text-green-600">
                            {{ number_format($stats['with_allowance_date']) }}</h3>
                        <p class="text-sm text-gray-600 mt-2">لديهم تاريخ علاوة</p>
                    </div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-center">
                        <h3 class="text-3xl font-bold text-purple-600">
                            {{ number_format($stats['with_promotion_date']) }}</h3>
                        <p class="text-sm text-gray-600 mt-2">لديهم تاريخ ترفيع</p>
                    </div>
                </div>
            </div>

            {{-- النموذج --}}
            <form method="POST" action="{{ route('hr.monitor.execute-manual-recalculation') }}"
                id="recalculation-form">
                @csrf

                {{-- خيارات إعادة الحساب --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            ⚙️ خيارات إعادة الحساب
                        </h3>

                        <div class="space-y-4">
                            <label class="font-semibold text-gray-700">اختر نطاق إعادة الحساب:</label>

                            {{-- جميع الموظفين --}}
                            <div class="flex items-start border rounded-lg p-4 hover:bg-gray-50 cursor-pointer">
                                <input type="radio" id="type-all" name="type" value="all" class="mt-1 mr-3"
                                    checked>
                                <label for="type-all" class="flex-1 cursor-pointer">
                                    <div class="font-semibold text-gray-900">👥 جميع الموظفين</div>
                                    <div class="text-sm text-gray-600 mt-1">
                                        إعادة حساب جميع الموظفين ({{ number_format($stats['total']) }} موظف)
                                    </div>
                                </label>
                            </div>

                            {{-- دائرة محددة --}}
                            <div class="flex items-start border rounded-lg p-4 hover:bg-gray-50 cursor-pointer">
                                <input type="radio" id="type-facility" name="type" value="facility"
                                    class="mt-1 mr-3">
                                <label for="type-facility" class="flex-1 cursor-pointer">
                                    <div class="font-semibold text-gray-900">🏢 دائرة/منشأة محددة</div>
                                    <div class="text-sm text-gray-600 mt-1">
                                        إعادة حساب موظفي دائرة معينة فقط
                                    </div>
                                </label>
                            </div>

                            {{-- موظفين محددين --}}
                            <div class="flex items-start border rounded-lg p-4 hover:bg-gray-50 cursor-pointer">
                                <input type="radio" id="type-employees" name="type" value="employees"
                                    class="mt-1 mr-3">
                                <label for="type-employees" class="flex-1 cursor-pointer">
                                    <div class="font-semibold text-gray-900">✅ موظفين محددين</div>
                                    <div class="text-sm text-gray-600 mt-1">
                                        إعادة حساب موظفين معينين بالاسم
                                    </div>
                                </label>
                            </div>
                        </div>

                        {{-- اختيار الدائرة --}}
                        <div id="facility-section" class="mt-4" style="display: none;">
                            <label for="facility_id" class="block text-sm font-semibold text-gray-700 mb-2">اختر
                                الدائرة:</label>
                            <select name="facility_id" id="facility_id"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">-- اختر الدائرة --</option>
                                @foreach ($facilities as $facility)
                                    <option value="{{ $facility->id }}">{{ $facility->facility_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- اختيار الموظفين --}}
                        <div id="employees-section" class="mt-4" style="display: none;">
                            <label for="employee_ids" class="block text-sm font-semibold text-gray-700 mb-2">اختر
                                الموظفين:</label>
                            <select name="employee_ids[]" id="employee_ids"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg" multiple></select>
                            <p class="text-xs text-gray-500 mt-2">ابحث عن الموظفين بالاسم أو رقم الموظف</p>
                        </div>
                    </div>
                </div>

                {{-- معلومات مهمة --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            ℹ️ معلومات مهمة
                        </h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <h4 class="font-semibold text-green-600 mb-3 flex items-center">
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    ما الذي سيحدث؟
                                </h4>
                                <ul class="space-y-2 text-sm text-gray-700">
                                    <li>• سيتم إرسال Jobs للمعالجة في الخلفية</li>
                                    <li>• كل Job يعالج 100 موظف</li>
                                    <li>• لن يتأثر أداء النظام</li>
                                    <li>• يمكنك متابعة العمل بشكل طبيعي</li>
                                </ul>
                            </div>

                            <div>
                                <h4 class="font-semibold text-blue-600 mb-3 flex items-center">
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    الوقت المتوقع
                                </h4>
                                <ul class="space-y-2 text-sm text-gray-700">
                                    <li>• جميع الموظفين: ~14-20 ساعة</li>
                                    <li>• دائرة واحدة: حسب عدد الموظفين</li>
                                    <li>• موظفين محددين: دقائق معدودة</li>
                                </ul>
                            </div>
                        </div>

                        <div class="mt-4 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                            <p class="text-sm text-yellow-800">
                                ⚠️ <strong>تنبيه:</strong> تأكد من تشغيل Queue Worker قبل البدء.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- أزرار الإجراءات --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6 text-center">
                        <button type="submit" id="submit-btn"
                            class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-semibold text-lg">
                            ▶️ بدء إعادة الحساب
                        </button>
                        <a href="{{ route('hr.monitor.recalculation') }}"
                            class="px-6 py-3 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition font-semibold text-lg ml-3">
                            ❌ إلغاء
                        </a>
                    </div>
                </div>
            </form>

        </div>
    </div>

    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container--default .select2-selection--multiple {
            border: 1px solid #ced4da;
            border-radius: 0.25rem;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            // Initialize Select2
            $('#employee_ids').select2({
                placeholder: 'ابحث عن موظف...',
                ajax: {
                    url: '{{ route('hr.employees.search') }}',
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return {
                            q: params.term
                        };
                    },
                    processResults: function(data) {
                        return {
                            results: data
                        };
                    },
                    cache: true
                },
                minimumInputLength: 2
            });

            // Toggle sections based on radio selection
            $('input[name="type"]').change(function() {
                const type = $(this).val();

                $('#facility-section').hide();
                $('#employees-section').hide();

                if (type === 'facility') {
                    $('#facility-section').show();
                } else if (type === 'employees') {
                    $('#employees-section').show();
                }
            });

            // Form validation
            $('#recalculation-form').submit(function(e) {
                const type = $('input[name="type"]:checked').val();

                if (type === 'facility' && !$('#facility_id').val()) {
                    e.preventDefault();
                    alert('يرجى اختيار الدائرة');
                    return false;
                }

                if (type === 'employees' && $('#employee_ids').val().length === 0) {
                    e.preventDefault();
                    alert('يرجى اختيار موظف واحد على الأقل');
                    return false;
                }

                // Confirm
                const confirmMsg = type === 'all' ?
                    'هل أنت متأكد من إعادة حساب جميع الموظفين ({{ number_format($stats['total']) }} موظف)؟' :
                    'هل أنت متأكد من المتابعة؟';

                if (!confirm(confirmMsg)) {
                    e.preventDefault();
                    return false;
                }

                // Disable button
                $('#submit-btn').prop('disabled', true)
                    .html('⏳ جاري الإرسال...');
            });
        });
    </script>

</x-app-layout>
