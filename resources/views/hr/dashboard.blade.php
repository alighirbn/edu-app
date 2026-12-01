<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            لوحة تحكم الموارد البشرية
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- تنبيهات النجاح و الأخطاء (اختياري) --}}
            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
                    {{ session('error') }}
                </div>
            @endif

            {{-- بانر علوي بنفس ستايل "آخر العمليات المنفذة" --}}
            <div class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    نظرة عامة على وحدات الموارد البشرية
                </h3>
                <p class="text-sm text-gray-700 mb-3">
                    من هذه اللوحة يمكنك الوصول إلى جميع وحدات نظام الموارد البشرية: الإجازات، الغيابات، الأوامر الإدارية،
                    العلاوات والترفيعات، كتب الشكر، العقوبات، قواعد المسميات الوظيفية، والبحث عن الموظفين.
                </p>
                <div class="flex flex-wrap gap-2 text-xs">
                    <span class="px-3 py-1 rounded-full bg-blue-100 text-blue-800 font-semibold">الموظفون</span>
                    <span class="px-3 py-1 rounded-full bg-green-100 text-green-800 font-semibold">القرارات</span>
                    <span class="px-3 py-1 rounded-full bg-yellow-100 text-yellow-800 font-semibold">التقارير</span>
                </div>
            </div>

            {{-- شبكة كروت الوحدات - بنفس ستايل الكروت البيضاء في صفحة الاستحقاق --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">

                {{-- الإجازات --}}
                <a href="{{ route('hr.leaves.index') }}"
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            📅 إدارة الإجازات
                        </h3>
                        <div class="space-y-2 text-sm text-gray-700">
                            <p>• عرض قائمة الإجازات لجميع الموظفين.</p>
                            <p>• إضافة إجازة جديدة.</p>
                            <p>• إدارة أنواع الإجازات.</p>
                            <p>• تقارير إجازات موظف محدد.</p>
                        </div>
                    </div>
                </a>

                {{-- الغيابات --}}
                <a href="{{ route('hr.absences.index') }}"
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            ⏰ إدارة الغيابات
                        </h3>
                        <div class="space-y-2 text-sm text-gray-700">
                            <p>• عرض قائمة الغيابات لجميع الموظفين.</p>
                            <p>• إضافة غياب جديد.</p>
                            <p>• إنهاء أو إلغاء الغيابات.</p>
                            <p>• تقارير غيابات موظف محدد.</p>
                        </div>
                    </div>
                </a>

                {{-- الأوامر الإدارية --}}
                <a href="{{ route('hr.administrative-orders.index') }}"
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            🧾 الأوامر الإدارية (قوائم العلاوات والترفيعات)
                        </h3>
                        <div class="space-y-2 text-sm text-gray-700">
                            <p>• عرض جميع قوائم الأوامر الإدارية.</p>
                            <p>• إنشاء قوائم علاوات جديدة.</p>
                            <p>• إنشاء قوائم ترفيعات جديدة.</p>
                            <p>• إصدار، تنفيذ، وطباعة الأوامر الإدارية.</p>
                        </div>
                    </div>
                </a>

                {{-- لجان احتساب الشهادات --}}
                <a href="{{ route('hr.academic-placement.index') }}"
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            🎓 لجان احتساب الشهادات
                        </h3>
                        <div class="space-y-2 text-sm text-gray-700">
                            <p>• عرض جميع قوائم احتساب الشهادات.</p>
                            <p>• إنشاء قائمة احتساب شهادة جديدة.</p>
                            <p>• إدارة المحاضر والقرارات.</p>
                            <p>• إصدار وتنفيذ أوامر احتساب الشهادات.</p>
                        </div>
                    </div>
                </a>

                {{-- البحث التفصيلي عن الموظف --}}
                <a href="{{ route('hr.employee-details.index') }}"
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            👤 البحث التفصيلي عن موظف
                        </h3>
                        <div class="space-y-2 text-sm text-gray-700">
                            <p>• البحث باسم الموظف، الرقم الوظيفي، أو الرقم الوطني (إن وجد).</p>
                            <p>• عرض ملف الموظف الكامل.</p>
                            <p>• طباعة تقرير تفصيلي للموظف.</p>
                            <p>• تصدير بيانات الموظف (JSON) للاستخدام في أنظمة أخرى.</p>
                        </div>
                    </div>
                </a>

                {{-- تصحيح بيانات الموظفين --}}
                <a href="{{ route('hr.employee-data-correction.index') }}"
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            ✏️ تصحيح بيانات الموظفين
                        </h3>
                        <div class="space-y-2 text-sm text-gray-700">
                            <p>• تعديل بيانات الموظفين بشكل مباشر.</p>
                            <p>• تصحيح الدرجة والمرحلة والعنوان الوظيفي.</p>
                            <p>• تحديث تواريخ الدرجة والمرحلة.</p>
                            <p>• إعادة حساب تلقائي للعلاوات والترفيعات.</p>
                        </div>
                    </div>
                </a>

                {{-- أوامر التصويب --}}
                @can('hr-correction-orders-index')
                    <a href="{{ route('hr.correction-orders.index') }}"
                        class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                                📝 أوامر التصويب
                            </h3>
                            <div class="space-y-2 text-sm text-gray-700">
                                <p>• تصويب تاريخ استحقاق علاوة أو ترفيع منفّذ (كتاب شكر، إجازة، خطأ أو نقص).</p>
                                <p>• زحف العلاوات والترفيعات المنفّذة اللاحقة تلقائياً.</p>
                                <p>• الدرجة والمرحلة وتاريخ الاستحقاق قبل التصويب وبعده.</p>
                                <p>• طباعة الأمر وتصديره Excel.</p>
                            </div>
                        </div>
                    </a>
                @endcan

                {{-- كتب الشكر --}}
                <a href="{{ route('hr.appreciation-letters.index') }}"
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            🏅 كتب الشكر
                        </h3>
                        <div class="space-y-2 text-sm text-gray-700">
                            <p>• إنشاء كتب شكر فردية.</p>
                            <p>• إنشاء كتب شكر جماعية.</p>
                            <p>• إدارة سجل كتب الشكر لجميع الموظفين.</p>
                            <p>• عرض كتب الشكر الخاصة بموظف معيّن.</p>
                        </div>
                    </div>
                </a>

                {{-- العقوبات --}}
                <a href="{{ route('hr.penalties.index') }}"
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            ⚠️ العقوبات
                        </h3>
                        <div class="space-y-2 text-sm text-gray-700">
                            <p>• تسجيل العقوبات الجديدة.</p>
                            <p>• إلغاء العقوبات (تغيير الحالة فقط).</p>
                            <p>• عرض سجل العقوبات لجميع الموظفين.</p>
                            <p>• متابعة عقوبات موظف معيّن.</p>
                        </div>
                    </div>
                </a>

                {{-- الوصف الوظيفي --}}
                <a href="{{ route('hr.job-categories.index') }}"
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            🗂️ الوصف الوظيفي
                        </h3>
                        <div class="space-y-2 text-sm text-gray-700">
                            <p>• إدارة الفئات الوظيفية (تعليمي، إداري، قانوني...).</p>
                            <p>• إضافة وربط العناوين الوظيفية بكل فئة.</p>
                            <p>• متابعة تسلسل العناوين داخل الفئة.</p>
                            <p>• إحصائيات وتحقق المسارات الوظيفية.</p>
                        </div>
                    </div>
                </a>

                {{-- مراقبة Jobs وإعادة الحساب --}}
                <a href="{{ route('hr.monitor.recalculation') }}"
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            📊 مراقبة Jobs وإعادة الحساب
                        </h3>
                        <div class="space-y-2 text-sm text-gray-700">
                            <p>• مراقبة حالة Jobs (المعلقة، الجارية، الفاشلة).</p>
                            <p>• عرض إحصائيات الأداء والموظفين المحدثين.</p>
                            <p>• إدارة Jobs الفاشلة وإعادة محاولتها.</p>
                            <p>• إعادة حساب يدوية للموظفين والدوائر.</p>
                        </div>
                    </div>
                </a>

                {{-- إدارة التسريع --}}
                <a href="{{ route('hr.acceleration.index') }}"
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            🚀 إدارة التسريع
                        </h3>
                        <div class="space-y-2 text-sm text-gray-700">
                            <p>• إدارة ترقيات التسريع وفق قرار (103).</p>
                            <p>• متابعة الموظفين المشمولين بآلية التسريع.</p>
                            <p>• تسجيل إكمال الدورات التدريبية المطلوبة.</p>
                            <p>• تنفيذ الترقيات المستحقة كل سنتين.</p>
                        </div>
                    </div>
                </a>

                {{-- الدورات التدريبية --}}
                <a href="{{ route('hr.training-courses.index') }}"
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            📚 الدورات التدريبية
                        </h3>
                        <div class="space-y-2 text-sm text-gray-700">
                            <p>• إدارة الدورات التدريبية الأصولية.</p>
                            <p>• إضافة دورات تدريبية جديدة.</p>
                            <p>• متابعة الموظفين المسجلين في الدورات.</p>
                            <p>• ربط الدورات بآلية التسريع الوظيفي.</p>
                        </div>
                    </div>
                </a>

                {{-- السلم الوظيفي --}}
                <a href="{{ route('hr.salary-scale.index') }}"
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                            📈 السلم الوظيفي
                        </h3>
                        <div class="space-y-2 text-sm text-gray-700">
                            <p>• عرض سلم رواتب موظفي الدولة 2025.</p>
                            <p>• الدرجات الوظيفية من 1 إلى 10.</p>
                            <p>• المراحل الوظيفية ومقدار العلاوات.</p>
                            <p>• قواعد الترفيع وسنوات الخدمة المطلوبة.</p>
                        </div>
                    </div>
                </a>

                {{-- الإعدادات --}}
                @can('hr-settings-edit')
                    <a href="{{ route('hr.settings.edit') }}"
                        class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                                ⚙️ الإعدادات
                            </h3>
                            <div class="space-y-2 text-sm text-gray-700">
                                <p>• قواعد العلاوات والترفيع وحدود الشهادة.</p>
                                <p>• طريقة تاريخ الدرجة والمرحلة عند تنفيذ الأوامر.</p>
                                <p>• نصوص الطباعة: الترويسة، الديباجات، اللجنة، الموقّع، النسخ.</p>
                                <p>• إعدادات تقنية (Queue وأحجام الدفعات).</p>
                            </div>
                        </div>
                    </a>
                @endcan

            </div>

        </div>
    </div>
</x-app-layout>
