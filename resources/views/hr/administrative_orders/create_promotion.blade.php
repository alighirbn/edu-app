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
                    إنشاء قائمة ترفيعات جديدة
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
                            إنشاء قائمة ترفيعات
                        </li>
                    </ol>
                </nav>
            </div>

            {{-- ✅ تحذير إعادة الحساب --}}
            <x-recalculation-warning />

            {{-- بانر علوي بنفس ستايل الشاشات الأخرى --}}
            <div
                class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M5 10l7-7m0 0l7 7m-7-7v18"></path>
                    </svg>
                    إنشاء قائمة جديدة للترفيعات
                </h3>
                <p class="text-sm text-gray-700">
                    سيتم تجميع الموظفين المستحقين للترفيع تلقائياً وفق قواعد الترفيع: مدة الخدمة في الدرجة، كتب الشكر،
                    القدم الأكاديمي، العقوبات، وإكمال عدد العلاوات المطلوبة في الدرجة.
                </p>
            </div>

            <form action="{{ route('hr.administrative-orders.promotions.store') }}" method="POST">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    {{-- معلومات القائمة --}}
                    <div class="md:col-span-1 space-y-4">

                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="px-6 py-4 border-b bg-green-50 flex items-center">
                                <h5 class="font-semibold text-green-800 flex items-center">
                                    <i class="fas fa-info-circle ml-2"></i>
                                    معلومات القائمة
                                </h5>
                            </div>
                            <div class="p-6 space-y-4">
                                <div class="p-4 bg-green-50 border border-green-100 rounded-md text-sm text-gray-700">
                                    <h6 class="font-semibold mb-1 flex items-center text-green-800">
                                        <i class="fas fa-lightbulb ml-2"></i>
                                        ملاحظة:
                                    </h6>
                                    <p class="mb-2">سيتم جمع جميع الموظفين المستحقين للترفيع تلقائياً بناءً على:</p>
                                    <ul class="list-disc list-inside space-y-1 text-xs text-gray-700">
                                        <li>مدة الخدمة في الدرجة الحالية</li>
                                        <li>كتب الشكر (القدم الزمني)</li>
                                        <li>القدم الأكاديمي</li>
                                        <li>العقوبات (التأخير)</li>
                                        <li>إكمال عدد العلاوات المطلوبة في الدرجة</li>
                                    </ul>
                                </div>

                                {{-- خيار جمع جميع المستحقين --}}
                                <div class="flex items-center space-x-2 space-x-reverse text-sm">
                                    <input type="checkbox" name="all_eligible" value="1" checked id="all_eligible"
                                        class="rounded border-gray-300 text-green-600 shadow-sm focus:border-green-500 focus:ring-green-500">
                                    <label for="all_eligible" class="text-gray-800">
                                        جمع جميع المستحقين تلقائياً
                                    </label>
                                </div>

                                {{-- ✅ حقل مخفي لتخزين الفلتر الحالي --}}
                                <input type="hidden" name="appreciation_filter" id="appreciation_filter" value="all">

                                {{-- ✅ حقل مخفي لتخزين IDs الموظفين المفلترين --}}
                                <input type="hidden" name="filtered_employee_ids" id="filtered_employee_ids" value="">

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
                                {{-- ✅ مؤشر الفلتر المطبق --}}
                                <div id="filter-indicator" class="hidden mb-3 p-2 bg-yellow-50 border border-yellow-200 rounded-md text-sm text-yellow-800">
                                    <i class="fas fa-filter ml-1"></i>
                                    <span id="filter-indicator-text">سيتم إنشاء القائمة للموظفين المفلترين فقط</span>
                                    <br>
                                    <span id="filter-indicator-count" class="font-bold"></span>
                                </div>

                                <button type="submit"
                                    class="w-full inline-flex items-center justify-center px-4 py-3 bg-green-600 border border-transparent rounded-md font-semibold text-sm text-white tracking-widest hover:bg-green-700 active:bg-green-800 focus:outline-none focus:ring ring-green-300 transition">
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

                    {{-- معاينة الموظفين المستحقين للترفيع --}}
                    <div class="md:col-span-2">
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="px-6 py-4 border-b bg-gray-800">
                                <h5 class="mb-0 text-white font-semibold flex items-center">
                                    <i class="fas fa-users ml-2"></i>
                                    الموظفون المستحقون للترفيع
                                </h5>
                            </div>
                            <div class="p-6">
                                {{-- تحميل --}}
                                <div id="eligible-employees-loading" class="text-center py-10">
                                    <i class="fas fa-spinner fa-spin fa-3x text-green-500"></i>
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
                                        <span id="filtered-count" class="text-gray-600 mr-2"></span>
                                    </div>

                                    {{-- ✅ فلتر كتب الشكر --}}
                                    <div class="mb-4 p-3 bg-yellow-50 border border-yellow-200 rounded-md">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            <i class="fas fa-filter ml-1"></i>
                                            فلترة حسب عدد كتب الشكر غير المستخدمة:
                                        </label>
                                        <div class="flex flex-wrap gap-2">
                                            <button type="button" data-filter="all"
                                                class="filter-btn active px-3 py-1 text-sm rounded-full bg-green-600 text-white hover:bg-green-700 transition">
                                                الكل
                                            </button>
                                            <button type="button" data-filter="0"
                                                class="filter-btn px-3 py-1 text-sm rounded-full bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                                                عدم وجود
                                            </button>
                                            <button type="button" data-filter="1"
                                                class="filter-btn px-3 py-1 text-sm rounded-full bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                                                كتاب واحد
                                            </button>
                                            <button type="button" data-filter="2"
                                                class="filter-btn px-3 py-1 text-sm rounded-full bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                                                كتابان
                                            </button>
                                            <button type="button" data-filter="3+"
                                                class="filter-btn px-3 py-1 text-sm rounded-full bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                                                ثلاثة أو أكثر
                                            </button>
                                        </div>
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
                                                        الدرجة الحالية</th>
                                                    <th
                                                        class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                                        الدرجة الجديدة</th>
                                                    <th
                                                        class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                                        كتب الشكر</th>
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
                                    <span id="error-message">لا يوجد موظفين مستحقين للترفيع حالياً</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div> {{-- /grid --}}
            </form>
        </div>
    </div>

    {{-- jQuery يجب أن يكون قبل كل شيء --}}
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    {{-- Select2 CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    {{-- Select2 JS --}}
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // ✅ متغير لحفظ جميع الموظفين
            let allEmployees = [];

            // تحميل قائمة الموظفين المستحقين للترفيع
            loadEligibleEmployees();

            function loadEligibleEmployees() {
                $.ajax({
                    url: '{{ route('hr.administrative-orders.api.eligible-promotions') }}',
                    method: 'GET',
                    data: {
                        limit: 500 // عرض 500 موظف كحد أقصى
                    },
                    success: function(response) {
                        if (response.success && response.employees_count > 0) {
                            allEmployees = response.employees; // ✅ حفظ جميع الموظفين
                            displayEligibleEmployees(response.employees, response.message);

                            // ✅ تحديث الحقول المخفية بجميع IDs عند التحميل الأولي
                            let allIds = response.employees.map(emp => emp.id);
                            $('#filtered_employee_ids').val(allIds.join(','));
                        } else {
                            showError(response.message || 'لا يوجد موظفين مستحقين');
                        }
                    },
                    error: function() {
                        showError('حدث خطأ في تحميل القائمة');
                    }
                });
            }

            function displayEligibleEmployees(employees, message) {
                $('#eligible-count').text(allEmployees.length);

                // ✅ عرض عدد الموظفين المفلترين
                if (employees.length !== allEmployees.length) {
                    $('#filtered-count').text(`(عرض ${employees.length} من ${allEmployees.length})`);
                } else {
                    $('#filtered-count').text('');
                }

                // إضافة رسالة إذا كان هناك تحديد للعدد المعروض
                if (message && !$('#info-message').length) {
                    const infoHtml = `
                        <div id="info-message" class="mb-4 p-3 rounded-md bg-blue-50 border border-blue-200 text-sm text-blue-800">
                            <i class="fas fa-info-circle ml-2"></i>
                            ${message}
                        </div>
                    `;
                    $('#eligible-employees-content').prepend(infoHtml);
                }

                let html = '';
                employees.forEach(function(emp, index) {
                    // ✅ تحديد لون badge كتب الشكر
                    let count = parseInt(emp.appreciation_count || 0);
                    let badgeClass = 'bg-gray-100 text-gray-700';
                    if (count >= 3) {
                        badgeClass = 'bg-green-100 text-green-700';
                    } else if (count === 2) {
                        badgeClass = 'bg-blue-100 text-blue-700';
                    } else if (count === 1) {
                        badgeClass = 'bg-yellow-100 text-yellow-700';
                    }

                    html += `
                        <tr data-appreciation="${emp.appreciation_count || 0}">
                            <td class="px-3 py-2 whitespace-nowrap">${index + 1}</td>
                            <td class="px-3 py-2 whitespace-nowrap">${emp.full_name}</td>
                            <td class="px-3 py-2 whitespace-nowrap">${emp.job_number}</td>
                            <td class="px-3 py-2 whitespace-nowrap">درجة ${emp.job_grade_id}</td>
                            <td class="px-3 py-2 whitespace-nowrap">
                                <span class="font-semibold text-green-700">درجة ${emp.new_grade}</span>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap">
                                <span class="px-2 py-1 rounded-full text-xs font-medium ${badgeClass}">
                                    ${count}
                                </span>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap">${emp.next_promotion_date || '-'}</td>
                        </tr>
                    `;
                });

                $('#eligible-tbody').html(html);
                $('#eligible-employees-loading').hide();
                $('#eligible-employees-content').show();
            }

            // ✅ فلترة الموظفين حسب عدد كتب الشكر
            $(document).on('click', '.filter-btn', function() {
                let filter = $(this).data('filter');

                // تحديث الأزرار
                $('.filter-btn').removeClass('active bg-green-600 text-white').addClass('bg-gray-200 text-gray-700');
                $(this).removeClass('bg-gray-200 text-gray-700').addClass('active bg-green-600 text-white');

                // فلترة الموظفين
                let filteredEmployees = [];

                if (filter === 'all') {
                    filteredEmployees = allEmployees;
                } else if (filter === '0' || filter === 0) {
                    filteredEmployees = allEmployees.filter(emp => parseInt(emp.appreciation_count || 0) === 0);
                } else if (filter === '1' || filter === 1) {
                    filteredEmployees = allEmployees.filter(emp => parseInt(emp.appreciation_count || 0) === 1);
                } else if (filter === '2' || filter === 2) {
                    filteredEmployees = allEmployees.filter(emp => parseInt(emp.appreciation_count || 0) === 2);
                } else if (filter === '3+') {
                    filteredEmployees = allEmployees.filter(emp => parseInt(emp.appreciation_count || 0) >= 3);
                }

                // ✅ تحديث الحقول المخفية
                $('#appreciation_filter').val(filter);

                // ✅ تخزين IDs الموظفين المفلترين
                let filteredIds = filteredEmployees.map(emp => emp.id);
                $('#filtered_employee_ids').val(filteredIds.join(','));

                // ✅ تحديث مؤشر الفلتر
                updateFilterIndicator(filter, filteredEmployees.length, allEmployees.length);

                // إعادة عرض الجدول
                displayEligibleEmployees(filteredEmployees, null);
            });

            // ✅ دالة لتحديث مؤشر الفلتر
            function updateFilterIndicator(filter, filteredCount, totalCount) {
                let indicator = $('#filter-indicator');
                let text = $('#filter-indicator-text');
                let count = $('#filter-indicator-count');

                if (filter === 'all') {
                    indicator.addClass('hidden');
                } else {
                    let filterName = '';
                    switch (filter) {
                        case '0':
                            filterName = 'بدون كتب شكر';
                            break;
                        case '1':
                            filterName = 'كتاب شكر واحد';
                            break;
                        case '2':
                            filterName = 'كتابان شكر';
                            break;
                        case '3+':
                            filterName = 'ثلاثة كتب شكر أو أكثر';
                            break;
                    }

                    text.text('سيتم إنشاء القائمة للموظفين الذين لديهم: ' + filterName);
                    count.text('عدد الموظفين: ' + filteredCount + ' من أصل ' + totalCount);
                    indicator.removeClass('hidden');
                }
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
                    // ✅ إعادة تهيئة Select2 بعد الإظهار
                    setTimeout(function() {
                        $('select[name="employee_ids[]"]').select2('destroy').select2({
                            dir: 'rtl',
                            placeholder: 'اختر الموظفين'
                        });
                    }, 100);
                }
            });
        });
    </script>
</x-app-layout>
