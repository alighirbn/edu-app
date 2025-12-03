<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            الأوامر الإدارية
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- العنوان + المسار --}}
            <div class="mb-4">
                <h2 class="text-2xl font-bold text-gray-800 mb-2">
                    إنشاء قائمة علاوات جديدة
                </h2>
                <nav class="text-sm text-gray-600" aria-label="breadcrumb">
                    <ol class="flex items-center space-x-1 space-x-reverse">
                        <li>
                            <a href="{{ route('hr.administrative-orders.index') }}"
                                class="text-blue-600 hover:underline">
                                الأوامر الإدارية
                            </a>
                        </li>
                        <li class="mx-1 text-gray-400">/</li>
                        <li class="text-gray-700">
                            إنشاء قائمة علاوات
                        </li>
                    </ol>
                </nav>
            </div>

            {{-- بانر علوي بنفس ستايل الشاشات الأخرى --}}
            <div
                class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    إنشاء قائمة جديدة للعلاوات السنوية
                </h3>
                <p class="text-sm text-gray-700">
                    سيتم تجميع الموظفين المستحقين للعلاوة تلقائياً وفق قواعد الاستحقاق (التاريخ، كتب الشكر، العقوبات،
                    وعدم تجاوز الحد الأقصى للمراحل).
                </p>
            </div>

            <form action="{{ route('hr.administrative-orders.allowances.store') }}" method="POST">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    {{-- معلومات القائمة --}}
                    <div class="md:col-span-1 space-y-4">

                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="px-6 py-4 border-b bg-blue-50 flex items-center">
                                <h5 class="font-semibold text-blue-800 flex items-center">
                                    <i class="fas fa-info-circle ml-2"></i>
                                    معلومات القائمة
                                </h5>
                            </div>
                            <div class="p-6 space-y-4">
                                <div class="p-4 bg-blue-50 border border-blue-100 rounded-md text-sm text-gray-700">
                                    <h6 class="font-semibold mb-1 flex items-center text-blue-800">
                                        <i class="fas fa-lightbulb ml-2"></i>
                                        ملاحظة:
                                    </h6>
                                    <p class="mb-2">سيتم جمع جميع الموظفين المستحقين للعلاوة تلقائياً بناءً على:</p>
                                    <ul class="list-disc list-inside space-y-1 text-xs text-gray-700">
                                        <li>تاريخ الاستحقاق</li>
                                        <li>كتب الشكر المتاحة (القدم)</li>
                                        <li>العقوبات (التأخير)</li>
                                        <li>عدم تجاوز الحد الأقصى للمراحل في الدرجة الحالية</li>
                                    </ul>
                                </div>

                                {{-- خيار جمع جميع المستحقين --}}
                                <div class="flex items-center space-x-2 space-x-reverse text-sm">
                                    <input type="checkbox" name="all_eligible" value="1" checked id="all_eligible"
                                        class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    <label for="all_eligible" class="text-gray-800">
                                        جمع جميع المستحقين تلقائياً
                                    </label>
                                </div>

                                <hr class="border-gray-200">

                                {{-- اختيار موظفين محددين (اختياري) --}}
                                <div id="specific_employees" style="display: none;">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        اختيار موظفين محددين (اختياري)
                                    </label>
                                    <select name="employee_ids[]" class="select2 w-full text-sm" multiple>
                                        {{-- يتم ملء القائمة ديناميكياً من AJAX --}}
                                    </select>
                                    <p class="mt-1 text-xs text-gray-500">
                                        اترك الحقل فارغاً لجمع جميع الموظفين المستحقين حسب القواعد.
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- أزرار الإجراء --}}
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6 text-center space-y-3">
                                <button type="submit"
                                    class="w-full inline-flex items-center justify-center px-4 py-3 bg-blue-600 border border-transparent rounded-md font-semibold text-sm text-white tracking-widest hover:bg-blue-700 active:bg-blue-800 focus:outline-none focus:ring ring-blue-300 transition">
                                    <i class="fas fa-check-circle ml-2"></i>
                                    إنشاء القائمة
                                </button>

                                <a href="{{ route('hr.administrative-orders.index') }}"
                                    class="w-full inline-flex items-center justify-center px-4 py-3 bg-gray-500 border border-transparent rounded-md font-semibold text-sm text-white tracking-widest hover:bg-gray-600 active:bg-gray-700 focus:outline-none focus:ring ring-gray-300 transition">
                                    <i class="fas fa-times ml-2"></i>
                                    إلغاء
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- معاينة الموظفين المستحقين --}}
                    <div class="md:col-span-2">
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="px-6 py-4 border-b bg-gray-800">
                                <h5 class="mb-0 text-white font-semibold flex items-center">
                                    <i class="fas fa-users ml-2"></i>
                                    الموظفون المستحقون للعلاوة
                                </h5>
                            </div>
                            <div class="p-6">
                                {{-- تحميل --}}
                                <div id="eligible-employees-loading" class="text-center py-10">
                                    <i class="fas fa-spinner fa-spin fa-3x text-blue-500"></i>
                                    <p class="mt-3 text-sm text-gray-700">
                                        جارِ تحميل قائمة الموظفين المستحقين...
                                    </p>
                                </div>

                                {{-- المحتوى --}}
                                <div id="eligible-employees-content" style="display: none;">
                                    <div
                                        class="mb-4 p-3 rounded-md bg-green-50 border border-green-200 text-sm text-gray-800">
                                        <strong>عدد المستحقين:</strong>
                                        <span id="eligible-count" class="font-bold text-green-700">0</span> موظف
                                    </div>

                                    <div class="overflow-x-auto">
                                        <table class="min-w-full divide-y divide-gray-200 text-sm" id="eligible-table">
                                            <thead class="bg-gray-50">
                                                <tr>
                                                    <th
                                                        class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                                        ت</th>
                                                    <th
                                                        class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                                        الاسم</th>
                                                    <th
                                                        class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                                        رقم الموظف</th>
                                                    <th
                                                        class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                                        الدرجة</th>
                                                    <th
                                                        class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                                        المرحلة الحالية</th>
                                                    <th
                                                        class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                                        المرحلة الجديدة</th>
                                                    <th
                                                        class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                                        تاريخ الاستحقاق</th>
                                                </tr>
                                            </thead>
                                            <tbody id="eligible-tbody" class="bg-white divide-y divide-gray-200">
                                                {{-- يتم ملؤها بـ JavaScript --}}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                {{-- رسالة خطأ / لا يوجد --}}
                                <div id="eligible-employees-error"
                                    class="mt-4 p-4 rounded-md bg-yellow-50 border border-yellow-200 text-sm text-yellow-800 flex items-start space-x-2 space-x-reverse"
                                    style="display: none;">
                                    <i class="fas fa-exclamation-triangle mt-1"></i>
                                    <span id="error-message">لا يوجد موظفين مستحقين للعلاوة حالياً</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div> {{-- /grid --}}
            </form>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            // تحميل قائمة الموظفين المستحقين
            loadEligibleEmployees();

            function loadEligibleEmployees() {
                $.ajax({
                    url: '{{ route('hr.administrative-orders.api.eligible-allowances') }}',
                    method: 'GET',
                    success: function(response) {
                        if (response.success && response.employees_count > 0) {
                            displayEligibleEmployees(response.employees);
                        } else {
                            showError(response.message || 'لا يوجد موظفين مستحقين');
                        }
                    },
                    error: function() {
                        showError('حدث خطأ في تحميل القائمة');
                    }
                });
            }

            function displayEligibleEmployees(employees) {
                $('#eligible-count').text(employees.length);

                let html = '';
                employees.forEach(function(emp, index) {
                    html += `
                        <tr>
                            <td class="px-3 py-2 whitespace-nowrap">${index + 1}</td>
                            <td class="px-3 py-2 whitespace-nowrap">${emp.full_name}</td>
                            <td class="px-3 py-2 whitespace-nowrap">${emp.job_number}</td>
                            <td class="px-3 py-2 whitespace-nowrap">درجة ${emp.job_grade_id}</td>
                            <td class="px-3 py-2 whitespace-nowrap">${emp.career_stage_id}</td>
                            <td class="px-3 py-2 whitespace-nowrap">
                                <span class="font-semibold text-green-700">${emp.career_stage_id + 1}</span>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap">${emp.next_allowance_date || '-'}</td>
                        </tr>
                    `;
                });

                $('#eligible-tbody').html(html);
                $('#eligible-employees-loading').hide();
                $('#eligible-employees-content').show();
            }

            function showError(message) {
                $('#error-message').text(message);
                $('#eligible-employees-loading').hide();
                $('#eligible-employees-error').show();
            }

            // تفعيل Select2 للاختيار المتعدد
            $('.select2').select2({
                placeholder: 'اختر الموظفين',
                dir: 'rtl'
            });

            // إظهار/إخفاء حقل موظفين محددين حسب حالة checkbox
            $('#all_eligible').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#specific_employees').hide();
                } else {
                    $('#specific_employees').show();
                }
            });
        });
    </script>

</x-app-layout>
