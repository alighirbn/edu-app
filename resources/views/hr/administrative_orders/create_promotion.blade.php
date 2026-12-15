<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            الأوامر الإدارية
        </h2>
        <style>
            .select2-item .title {
                font-weight: 600;
                font-size: 14px;
                margin-bottom: 2px;
            }

            .select2-item .sub {
                color: #888;
                font-size: 11px;
                margin-top: -2px;
            }

            /* إصلاح عرض Select2 */
            #specific_employees .select2-container {
                width: 100% !important;
                min-width: 100% !important;
            }

            #specific_employees .select2-container .select2-selection--multiple {
                min-height: 120px;
                padding: 8px;
                border: 1px solid #d1d5db;
                border-radius: 0.375rem;
            }

            #specific_employees .select2-container .select2-selection--multiple .select2-selection__rendered {
                display: flex;
                flex-wrap: wrap;
                gap: 4px;
            }

            #specific_employees .select2-container .select2-selection--multiple .select2-selection__choice {
                background-color: #16a34a;
                color: white;
                border: none;
                border-radius: 4px;
                padding: 4px 8px;
                margin: 2px;
            }

            #specific_employees .select2-container .select2-selection--multiple .select2-selection__choice__remove {
                color: white;
                margin-left: 6px;
                margin-right: 0;
            }

            #specific_employees .select2-container .select2-search__field {
                width: 100% !important;
                min-width: 200px !important;
            }
        </style>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">

            {{-- زر العودة --}}
            <div class="mb-4">
                <x-hr-dashboard-button />
            </div>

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

            {{-- ✅ المستحقين لحد تاريخ: لتحضير القائمة مسبقاً --}}
            @php $untilDateValue = ($untilDate ?? today())->format('Y-m-d'); @endphp
            <form method="GET" action="{{ url()->current() }}"
                class="mb-4 bg-white shadow-sm sm:rounded-lg p-4 flex flex-wrap items-end gap-3">
                <div>
                    <label for="until_date_filter" class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-calendar-alt ml-1"></i>
                        عرض المستحقين لـالترفيع لحد تاريخ
                    </label>
                    <input type="date" name="until_date" id="until_date_filter" value="{{ $untilDateValue }}"
                        class="rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <button type="submit"
                    class="inline-flex items-center px-4 py-2 bg-blue-600 rounded-md font-semibold text-sm text-white hover:bg-blue-700">
                    <i class="fas fa-search ml-2"></i>
                    عرض
                </button>
                @if ($untilDateValue !== today()->format('Y-m-d'))
                    <a href="{{ url()->current() }}" class="text-sm text-gray-600 underline">رجوع لليوم</a>
                @endif
                <p class="w-full text-xs text-gray-500">
                    الافتراضي اليوم. اختر تاريخ لاحق (مثلاً نهاية الشهر القادم) حتى تحضّر القائمة قبل موعدها؛
                    تاريخ الاستحقاق لكل موظف يبقى نفسه.
                </p>
            </form>

            <form action="{{ route('hr.administrative-orders.promotions.store') }}" method="POST">
                @csrf

                <input type="hidden" name="until_date" value="{{ $untilDateValue }}">

                <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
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

                                {{-- ✅ تحذير عند وجود موظفين يفتقدون للدورات --}}
                                <div id="training-warning" class="hidden mb-3 p-3 bg-red-50 border border-red-200 rounded-md text-sm text-red-800">
                                    <i class="fas fa-exclamation-triangle ml-1"></i>
                                    <strong>تنبيه:</strong> لا يمكن إنشاء قائمة تحتوي على موظفين يفتقدون للدورات التدريبية.
                                    <br>
                                    <span class="text-xs">الرجاء استخدام فلتر "مستوفي الشروط" لإنشاء القائمة.</span>
                                </div>

                                <button type="submit" id="submit-btn"
                                    class="w-full inline-flex items-center justify-center px-4 py-3 bg-green-600 border border-transparent rounded-md font-semibold text-sm text-white tracking-widest hover:bg-green-700 active:bg-green-800 focus:outline-none focus:ring ring-green-300 transition disabled:opacity-50 disabled:cursor-not-allowed">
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
                    <div class="md:col-span-3">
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
                                        <br>
                                        <span id="training-stats" class="text-xs text-gray-600 mt-1"></span>
                                    </div>

                                    {{-- ✅ فلتر حالة الدورات التدريبية --}}
                                    <div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded-md">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            <i class="fas fa-graduation-cap ml-1"></i>
                                            فلترة حسب حالة الدورات التدريبية:
                                        </label>
                                        <div class="flex flex-wrap gap-2">
                                            <button type="button" data-training-filter="all"
                                                class="training-filter-btn active px-3 py-1 text-sm rounded-full bg-blue-600 text-white hover:bg-blue-700 transition">
                                                الكل
                                            </button>
                                            <button type="button" data-training-filter="completed"
                                                class="training-filter-btn px-3 py-1 text-sm rounded-full bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                                                مستوفي الشروط
                                            </button>
                                            <button type="button" data-training-filter="missing"
                                                class="training-filter-btn px-3 py-1 text-sm rounded-full bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                                                يفتقد للدورات
                                            </button>
                                        </div>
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
                                                        العنوان الوظيفي</th>
                                                    <th
                                                        class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                                        الشهادة</th>
                                                    <th
                                                        class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                                        الدرجة الحالية</th>
                                                    <th
                                                        class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                                        الدرجة الجديدة</th>
                                                    <th
                                                        class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">
                                                        حالة الدورات</th>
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
            let withTrainingCount = 0;
            let withoutTrainingCount = 0;

            // 📅 دالة تنسيق التاريخ
            function formatDate(dateString) {
                if (!dateString) return '-';
                try {
                    let date = new Date(dateString);
                    if (isNaN(date.getTime())) return dateString;
                    return date.toLocaleDateString('ar-EG', {
                        year: 'numeric',
                        month: '2-digit',
                        day: '2-digit'
                    });
                } catch (e) {
                    return dateString;
                }
            }

            // تحميل قائمة الموظفين المستحقين للترفيع
            loadEligibleEmployees();

            function loadEligibleEmployees() {
                $.ajax({
                    url: '{{ route('hr.administrative-orders.api.eligible-promotions') }}',
                    method: 'GET',
                    data: {
                        limit: 500, // عرض 500 موظف كحد أقصى
                        until_date: '{{ $untilDateValue }}'
                    },
                    success: function(response) {
                        if (response.success && response.employees_count > 0) {
                            allEmployees = response.employees; // ✅ حفظ جميع الموظفين
                            withTrainingCount = response.with_training_count || 0;
                            withoutTrainingCount = response.without_training_count || 0;

                            displayEligibleEmployees(response.employees, response.message);

                            // ✅ ملء Select2 بالموظفين
                            fillSelect2(response.employees);

                            // ✅ عرض إحصائيات الدورات
                            updateTrainingStats();

                            // ✅ تحديث حالة زر الإنشاء عند التحميل الأولي
                            updateSubmitButton(response.employees);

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

            function updateTrainingStats() {
                let statsText = `🟢 مستوفي الشروط: ${withTrainingCount} | 🔴 يفتقد للدورات: ${withoutTrainingCount}`;
                $('#training-stats').text(statsText);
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
                    // 🔍 Debug: عرض بيانات أول موظف للتحقق
                    if (index === 0) {
                        console.log('Employee data:', emp);
                        console.log('Job Title:', emp.job_title);
                        console.log('Academic Achievement:', emp.academic_achievement);
                    }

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

                    // ✅ تحديد لون وأيقونة حالة الدورات
                    let trainingBadge = '';
                    let rowClass = '';
                    if (emp.has_training_requirement) {
                        if (emp.training_status === 'exempt') {
                            trainingBadge = '<span class="px-2 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-700"><i class="fas fa-star ml-1"></i>' + (emp.training_status_text || 'معفى') + '</span>';
                            rowClass = 'bg-purple-50';
                        } else {
                            trainingBadge = '<span class="px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700"><i class="fas fa-check-circle ml-1"></i>مكتمل</span>';
                            rowClass = 'bg-green-50';
                        }
                    } else {
                        trainingBadge = '<span class="px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-700"><i class="fas fa-exclamation-triangle ml-1"></i>ناقص</span>';
                        rowClass = 'bg-red-50';
                    }

                    // ✅ تنبيه: ما معرّف عنوان وظيفي تالي، فما يدخل الأمر حتى يتصحح العنوان
                    let titleWarning = emp.has_next_job_title === false
                        ? `<span class="block mt-1 px-2 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800" title="${emp.next_title_status_text || ''}"><i class="fas fa-exclamation-circle ml-1"></i>لا يوجد عنوان تالي</span>`
                        : '';

                    html += `
                        <tr data-appreciation="${emp.appreciation_count || 0}"
                            data-training-status="${emp.training_status || 'unknown'}"
                            class="${rowClass}">
                            <td class="px-3 py-2 whitespace-nowrap">${index + 1}</td>
                            <td class="px-3 py-2 whitespace-nowrap">${emp.full_name}</td>
                            <td class="px-3 py-2 whitespace-nowrap">${emp.job_number}</td>
                            <td class="px-3 py-2 whitespace-nowrap text-xs">${emp.job_title || '-'}${titleWarning}</td>
                            <td class="px-3 py-2 whitespace-nowrap text-xs">${emp.academic_achievement || '-'}</td>
                            <td class="px-3 py-2 whitespace-nowrap">درجة ${emp.job_grade_id}</td>
                            <td class="px-3 py-2 whitespace-nowrap">
                                <span class="font-semibold text-green-700">درجة ${emp.new_grade}</span>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap">
                                ${trainingBadge}
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap">
                                <span class="px-2 py-1 rounded-full text-xs font-medium ${badgeClass}">
                                    ${count}
                                </span>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap">${formatDate(emp.next_promotion_date)}</td>
                        </tr>
                    `;
                });

                $('#eligible-tbody').html(html);
                $('#eligible-employees-loading').hide();
                $('#eligible-employees-content').show();
            }

            // ✅ فلترة الموظفين حسب حالة الدورات التدريبية
            $(document).on('click', '.training-filter-btn', function() {
                let trainingFilter = $(this).data('training-filter');

                // تحديث الأزرار
                $('.training-filter-btn').removeClass('active bg-blue-600 text-white').addClass('bg-gray-200 text-gray-700');
                $(this).removeClass('bg-gray-200 text-gray-700').addClass('active bg-blue-600 text-white');

                // تطبيق الفلترة
                applyFilters();
            });

            // ✅ فلترة الموظفين حسب عدد كتب الشكر
            $(document).on('click', '.filter-btn', function() {
                let filter = $(this).data('filter');

                // تحديث الأزرار
                $('.filter-btn').removeClass('active bg-green-600 text-white').addClass('bg-gray-200 text-gray-700');
                $(this).removeClass('bg-gray-200 text-gray-700').addClass('active bg-green-600 text-white');

                // تطبيق الفلترة
                applyFilters();
            });

            // ✅ دالة موحدة لتطبيق جميع الفلاتر
            function applyFilters() {
                let appreciationFilter = $('.filter-btn.active').data('filter');
                let trainingFilter = $('.training-filter-btn.active').data('training-filter');

                let filteredEmployees = allEmployees;

                // فلترة حسب حالة الدورات
                if (trainingFilter === 'completed') {
                    filteredEmployees = filteredEmployees.filter(emp => emp.has_training_requirement === true);
                } else if (trainingFilter === 'missing') {
                    filteredEmployees = filteredEmployees.filter(emp => emp.has_training_requirement === false);
                }

                // فلترة حسب كتب الشكر
                if (appreciationFilter !== 'all') {
                    if (appreciationFilter === '0' || appreciationFilter === 0) {
                        filteredEmployees = filteredEmployees.filter(emp => parseInt(emp.appreciation_count || 0) === 0);
                    } else if (appreciationFilter === '1' || appreciationFilter === 1) {
                        filteredEmployees = filteredEmployees.filter(emp => parseInt(emp.appreciation_count || 0) === 1);
                    } else if (appreciationFilter === '2' || appreciationFilter === 2) {
                        filteredEmployees = filteredEmployees.filter(emp => parseInt(emp.appreciation_count || 0) === 2);
                    } else if (appreciationFilter === '3+') {
                        filteredEmployees = filteredEmployees.filter(emp => parseInt(emp.appreciation_count || 0) >= 3);
                    }
                }

                // ✅ تحديث الحقول المخفية
                $('#appreciation_filter').val(appreciationFilter);

                // ✅ تخزين IDs الموظفين المفلترين
                let filteredIds = filteredEmployees.map(emp => emp.id);
                $('#filtered_employee_ids').val(filteredIds.join(','));

                // ✅ تحديث مؤشر الفلتر
                updateFilterIndicator(appreciationFilter, trainingFilter, filteredEmployees.length, allEmployees.length);

                // ✅ تحديث حالة زر الإنشاء
                updateSubmitButton(filteredEmployees);

                // إعادة عرض الجدول
                displayEligibleEmployees(filteredEmployees, null);
            }

            // ✅ دالة لتحديث حالة زر إنشاء القائمة
            function updateSubmitButton(filteredEmployees) {
                let submitBtn = $('#submit-btn');
                let warningDiv = $('#training-warning');

                // التحقق من وجود موظفين يفتقدون للدورات في القائمة المعروضة
                let hasEmployeesWithoutTraining = filteredEmployees.some(emp => emp.has_training_requirement === false);

                if (hasEmployeesWithoutTraining) {
                    // تعطيل الزر وعرض التحذير
                    submitBtn.prop('disabled', true);
                    submitBtn.removeClass('bg-green-600 hover:bg-green-700 active:bg-green-800');
                    submitBtn.addClass('bg-gray-400 cursor-not-allowed');
                    warningDiv.removeClass('hidden');
                } else {
                    // تفعيل الزر وإخفاء التحذير
                    submitBtn.prop('disabled', false);
                    submitBtn.removeClass('bg-gray-400 cursor-not-allowed');
                    submitBtn.addClass('bg-green-600 hover:bg-green-700 active:bg-green-800');
                    warningDiv.addClass('hidden');
                }
            }

            // ✅ دالة لتحديث مؤشر الفلتر
            function updateFilterIndicator(appreciationFilter, trainingFilter, filteredCount, totalCount) {
                let indicator = $('#filter-indicator');
                let text = $('#filter-indicator-text');
                let count = $('#filter-indicator-count');

                if (appreciationFilter === 'all' && trainingFilter === 'all') {
                    indicator.addClass('hidden');
                } else {
                    let filters = [];

                    // إضافة فلتر الدورات
                    if (trainingFilter === 'completed') {
                        filters.push('مستوفي شرط الدورات');
                    } else if (trainingFilter === 'missing') {
                        filters.push('يفتقد للدورات');
                    }

                    // إضافة فلتر كتب الشكر
                    if (appreciationFilter !== 'all') {
                        let filterName = '';
                        switch (appreciationFilter) {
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
                        filters.push(filterName);
                    }

                    text.text('سيتم إنشاء القائمة للموظفين: ' + filters.join(' و '));
                    count.text('عدد الموظفين: ' + filteredCount + ' من أصل ' + totalCount);
                    indicator.removeClass('hidden');
                }
            }

            function showError(message) {
                $('#error-message').text(message);
                $('#eligible-employees-loading').hide();
                $('#eligible-employees-error').show();
            }

            // 📌 تعبئة Select2 بالموظفين المستحقين
            function fillSelect2(employees) {
                let select = $('select[name="employee_ids[]"]');
                select.empty();

                employees.forEach(emp => {
                    let option = new Option(emp.full_name, emp.id, false, false);
                    $(option).attr('data-subtext', emp.job_number);
                    select.append(option);
                });

                select.trigger('change');
            }

            // تفعيل Select2 للاختيار المتعدد
            $('.select2').select2({
                dir: 'rtl',
                width: '100%',
                placeholder: 'ابدأ بكتابة اسم الموظف للبحث...',
                allowClear: true,

                templateResult: function(data) {
                    if (!data.id) return data.text;

                    let sub = $(data.element).data('subtext');
                    return $(`
                    <div class="select2-item">
                        <div class="title">${data.text}</div>
                        <div class="sub">${sub || ''}</div>
                    </div>
                `);
                },

                templateSelection: function(data) {
                    if (!data.id) return data.text;
                    let sub = $(data.element).data('subtext');
                    return data.text + (sub ? " — " + sub : '');
                }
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
                            width: '100%',
                            placeholder: 'ابدأ بكتابة اسم الموظف للبحث...',
                            allowClear: true,
                            dropdownParent: $('#specific_employees'),
                            templateResult: function(data) {
                                if (!data.id) return data.text;
                                let sub = $(data.element).data('subtext');
                                return $(`<div class="select2-item"><div class="title">${data.text}</div><div class="sub">${sub || ''}</div></div>`);
                            },
                            templateSelection: function(data) {
                                if (!data.id) return data.text;
                                let sub = $(data.element).data('subtext');
                                return data.text + (sub ? " — " + sub : '');
                            }
                        });
                    }, 100);
                }
            });
        });
    </script>
</x-app-layout>
