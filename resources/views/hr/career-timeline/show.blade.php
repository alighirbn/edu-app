<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            المسار الوظيفي: {{ $employee->full_name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- رسائل النجاح/الخطأ --}}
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

            {{-- أزرار التحكم --}}
            <div class="mb-6 flex flex-wrap gap-3">
                <a href="{{ route('hr.career-timeline.index') }}"
                   class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    العودة للقائمة
                </a>
            </div>

            {{-- معلومات الموظف --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">معلومات الموظف</h3>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <span class="block text-sm font-medium text-gray-500">الاسم الكامل</span>
                            <span class="block text-sm text-gray-900">{{ $employee->full_name }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-gray-500">الرقم الوظيفي</span>
                            <span class="block text-sm text-gray-900">{{ $employee->job_number ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-gray-500">الدرجة الحالية</span>
                            <span class="block text-sm text-gray-900">{{ $employee->get_job_grade->name ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-gray-500">المرحلة الحالية</span>
                            <span class="block text-sm text-gray-900">{{ $employee->get_career_stage->name ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-gray-500">الدائرة</span>
                            <span class="block text-sm text-gray-900">{{ $employee->facility->name ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-gray-500">تاريخ التعيين</span>
                            <span class="block text-sm text-gray-900">{{ $employee->appointment_date ? \Carbon\Carbon::parse($employee->appointment_date)->format('Y-m-d') : '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-gray-500">الراتب الاسمي</span>
                            <span class="block text-sm text-gray-900">{{ number_format($employee->nominal_salary ?? 0) }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-gray-500">تاريخ العلاوة القادمة</span>
                            <span class="block text-sm text-gray-900">{{ $employee->next_allowance_date ? \Carbon\Carbon::parse($employee->next_allowance_date)->format('Y-m-d') : '-' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ملخص المسار --}}
            @if(isset($summary) && $summary)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">ملخص المسار الوظيفي</h3>
                        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                            <div class="bg-blue-50 rounded-lg p-4 text-center">
                                <span class="block text-2xl font-bold text-blue-600">{{ $summary['total_events'] ?? 0 }}</span>
                                <span class="block text-sm text-gray-600">إجمالي الأحداث</span>
                            </div>
                            <div class="bg-green-50 rounded-lg p-4 text-center">
                                <span class="block text-2xl font-bold text-green-600">{{ $summary['allowances_count'] ?? 0 }}</span>
                                <span class="block text-sm text-gray-600">علاوات</span>
                            </div>
                            <div class="bg-purple-50 rounded-lg p-4 text-center">
                                <span class="block text-2xl font-bold text-purple-600">{{ $summary['promotions_count'] ?? 0 }}</span>
                                <span class="block text-sm text-gray-600">ترفيعات</span>
                            </div>
                            <div class="bg-yellow-50 rounded-lg p-4 text-center">
                                <span class="block text-2xl font-bold text-yellow-600">{{ $summary['total_appreciation_months'] ?? 0 }}</span>
                                <span class="block text-sm text-gray-600">أشهر كتب الشكر</span>
                            </div>
                            <div class="bg-red-50 rounded-lg p-4 text-center">
                                <span class="block text-2xl font-bold text-red-600">{{ $summary['total_delay_months'] ?? 0 }}</span>
                                <span class="block text-sm text-gray-600">أشهر التأخير</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- المسار الوظيفي --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-6">تفاصيل المسار الوظيفي</h3>

                    @if(isset($timeline) && $timeline->count() > 0)
                        <div class="relative">
                            {{-- خط الزمن --}}
                            <div class="absolute right-4 top-0 bottom-0 w-0.5 bg-gray-200"></div>

                            <div class="space-y-8">
                                @foreach($timeline as $entry)
                                    <div class="relative flex items-start">
                                        {{-- نقطة الزمن --}}
                                        <div class="absolute right-2 w-5 h-5 rounded-full border-4 border-white shadow
                                            @switch($entry->event_type)
                                                @case('appointment') bg-blue-500 @break
                                                @case('allowance') bg-green-500 @break
                                                @case('promotion') bg-purple-500 @break
                                                @case('academic_placement') bg-orange-500 @break
                                                @default bg-gray-500
                                            @endswitch
                                        "></div>

                                        {{-- محتوى الحدث --}}
                                        <div class="mr-10 flex-1 bg-gray-50 rounded-lg p-4 hover:bg-gray-100 transition">
                                            <div class="flex items-center justify-between mb-2">
                                                <div class="flex items-center gap-2">
                                                    <span class="px-2 py-1 text-xs font-semibold rounded-full
                                                        @switch($entry->event_type)
                                                            @case('appointment') bg-blue-100 text-blue-800 @break
                                                            @case('allowance') bg-green-100 text-green-800 @break
                                                            @case('promotion') bg-purple-100 text-purple-800 @break
                                                            @case('academic_placement') bg-orange-100 text-orange-800 @break
                                                            @default bg-gray-100 text-gray-800
                                                        @endswitch
                                                    ">
                                                        {{ $entry->event_type_name }}
                                                    </span>
                                                    <span class="text-sm text-gray-500">#{{ $entry->sequence_number }}</span>
                                                    @if($entry->is_current_stage)
                                                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                                            المرحلة الحالية
                                                        </span>
                                                    @endif
                                                </div>
                                                <span class="text-sm text-gray-500">
                                                    {{ $entry->start_date ? $entry->start_date->format('Y-m-d') : '-' }}
                                                </span>
                                            </div>

                                            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                                                <div>
                                                    <span class="block text-gray-500">الدرجة</span>
                                                    <span class="block text-gray-900">
                                                        @if($entry->from_job_grade)
                                                            {{ $entry->fromJobGrade->name ?? $entry->from_job_grade }}
                                                            ←
                                                        @endif
                                                        {{ $entry->toJobGrade->name ?? $entry->to_job_grade }}
                                                    </span>
                                                </div>
                                                <div>
                                                    <span class="block text-gray-500">المرحلة</span>
                                                    <span class="block text-gray-900">
                                                        @if($entry->from_career_stage)
                                                            {{ $entry->fromCareerStage->name ?? $entry->from_career_stage }}
                                                            ←
                                                        @endif
                                                        {{ $entry->toCareerStage->name ?? $entry->to_career_stage }}
                                                    </span>
                                                </div>
                                                <div>
                                                    <span class="block text-gray-500">الراتب</span>
                                                    <span class="block text-gray-900">
                                                        @if($entry->old_salary)
                                                            {{ number_format($entry->old_salary) }}
                                                            ←
                                                        @endif
                                                        {{ number_format($entry->new_salary) }}
                                                        @if($entry->salary_difference > 0)
                                                            <span class="text-green-600">(+{{ number_format($entry->salary_difference) }})</span>
                                                        @endif
                                                    </span>
                                                </div>
                                                <div>
                                                    <span class="block text-gray-500">رقم الأمر</span>
                                                    <span class="block text-gray-900">
                                                        @if($entry->administrative_order_id)
                                                            <a href="{{ route('hr.administrative-orders.show', $entry->administrative_order_id) }}"
                                                               class="text-blue-600 hover:text-blue-800 hover:underline">
                                                                {{ $entry->order_number ?? '-' }}
                                                            </a>
                                                        @else
                                                            {{ $entry->order_number ?? '-' }}
                                                        @endif
                                                    </span>
                                                </div>
                                            </div>

                                            @if($entry->appreciation_months_credited > 0 || $entry->total_delay_months > 0)
                                                <div class="mt-3 pt-3 border-t border-gray-200">
                                                    <div class="flex flex-wrap gap-4 text-sm">
                                                        @if($entry->appreciation_months_credited > 0)
                                                            <span class="text-green-600">
                                                                <svg class="w-4 h-4 inline ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                                </svg>
                                                                كتب شكر: {{ $entry->appreciation_months_credited }} شهر
                                                            </span>
                                                        @endif
                                                        @if($entry->penalty_delay_months > 0)
                                                            <span class="text-red-600">
                                                                <svg class="w-4 h-4 inline ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                                                </svg>
                                                                تأخير عقوبات: {{ $entry->penalty_delay_months }} شهر
                                                            </span>
                                                        @endif
                                                        @if($entry->leave_delay_months > 0)
                                                            <span class="text-orange-600">
                                                                <svg class="w-4 h-4 inline ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                                </svg>
                                                                تأخير إجازات: {{ $entry->leave_delay_months }} شهر
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endif

                                            @if($entry->is_corrected)
                                                <div class="mt-2 text-sm text-yellow-600">
                                                    <svg class="w-4 h-4 inline ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                    تم تصحيح هذه المرحلة
                                                    @if($entry->correction_notes)
                                                        : {{ $entry->correction_notes }}
                                                    @endif
                                                </div>
                                            @endif

                                            {{-- زر التصحيح --}}
                                            <div class="mt-3 pt-3 border-t border-gray-200">
                                                <button type="button"
                                                        onclick="openCorrectionModal({{ $entry->id }}, {{ $entry->appreciation_months_credited ?? 0 }}, {{ $entry->penalty_delay_months ?? 0 }}, {{ $entry->leave_delay_months ?? 0 }}, {{ $entry->absence_delay_days ?? 0 }}, '{{ $entry->correction_notes ?? '' }}')"
                                                        class="inline-flex items-center px-3 py-1.5 bg-yellow-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-yellow-600 transition">
                                                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                    تصحيح
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="text-center py-12">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">لا يوجد مسار وظيفي</h3>
                            <p class="mt-1 text-sm text-gray-500">سيتم إنشاء المسار الوظيفي تلقائياً عند إصدار أمر إداري للموظف</p>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>

    {{-- Modal التصحيح --}}
    <div id="correctionModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            {{-- خلفية داكنة --}}
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="closeCorrectionModal()"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            {{-- محتوى Modal --}}
            <div class="inline-block align-bottom bg-white rounded-lg text-right overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <form id="correctionForm" onsubmit="submitCorrection(event)">
                    <input type="hidden" id="entryId" name="entry_id">

                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-yellow-100 sm:mx-0 sm:h-10 sm:w-10">
                                <svg class="h-6 w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </div>
                            <div class="mt-3 text-center sm:mt-0 sm:mr-4 sm:text-right w-full">
                                <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                    تصحيح المرحلة
                                </h3>
                                <div class="mt-4 space-y-4 max-h-96 overflow-y-auto">
                                    {{-- كتب الشكر المتاحة --}}
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            كتب الشكر المتاحة
                                            <span id="lettersLoading" class="text-gray-400 text-xs mr-2 hidden">جاري التحميل...</span>
                                        </label>
                                        <div id="lettersContainer" class="border border-gray-200 rounded-md p-2 max-h-40 overflow-y-auto bg-gray-50">
                                            <p class="text-gray-500 text-sm text-center py-2">اضغط على زر التصحيح لتحميل كتب الشكر</p>
                                        </div>
                                        <div class="mt-2 flex items-center justify-between">
                                            <span class="text-sm text-gray-600">إجمالي الأشهر المحتسبة:</span>
                                            <span id="totalMonthsDisplay" class="text-sm font-bold text-green-600">0 شهر</span>
                                        </div>
                                        <input type="hidden" name="appreciation_months_credited" id="appreciation_months_credited">
                                        <input type="hidden" name="selected_letters" id="selected_letters">
                                    </div>

                                    {{-- تأخير العقوبات --}}
                                    <div>
                                        <label for="penalty_delay_months" class="block text-sm font-medium text-gray-700">
                                            أشهر تأخير العقوبات
                                        </label>
                                        <input type="number" name="penalty_delay_months" id="penalty_delay_months"
                                               min="0"
                                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-yellow-500 focus:border-yellow-500 sm:text-sm">
                                    </div>

                                    {{-- تأخير الإجازات --}}
                                    <div>
                                        <label for="leave_delay_months" class="block text-sm font-medium text-gray-700">
                                            أشهر تأخير الإجازات
                                        </label>
                                        <input type="number" name="leave_delay_months" id="leave_delay_months"
                                               min="0"
                                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-yellow-500 focus:border-yellow-500 sm:text-sm">
                                    </div>

                                    {{-- أيام الغياب --}}
                                    <div>
                                        <label for="absence_delay_days" class="block text-sm font-medium text-gray-700">
                                            أيام تأخير الغياب
                                        </label>
                                        <input type="number" name="absence_delay_days" id="absence_delay_days"
                                               min="0"
                                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-yellow-500 focus:border-yellow-500 sm:text-sm">
                                    </div>

                                    {{-- ملاحظات التصحيح --}}
                                    <div>
                                        <label for="correction_notes" class="block text-sm font-medium text-gray-700">
                                            ملاحظات التصحيح
                                        </label>
                                        <textarea name="correction_notes" id="correction_notes" rows="3"
                                                  class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-yellow-500 focus:border-yellow-500 sm:text-sm"
                                                  placeholder="سبب التصحيح..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse gap-2">
                        <button type="submit"
                                class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-yellow-600 text-base font-medium text-white hover:bg-yellow-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500 sm:ml-3 sm:w-auto sm:text-sm">
                            حفظ التصحيح
                        </button>
                        <button type="button" onclick="closeCorrectionModal()"
                                class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:w-auto sm:text-sm">
                            إلغاء
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        let availableLetters = [];
        let selectedLetterIds = [];

        function openCorrectionModal(entryId, appreciationMonths, penaltyDelay, leaveDelay, absenceDelay, notes) {
            document.getElementById('entryId').value = entryId;
            document.getElementById('appreciation_months_credited').value = appreciationMonths;
            document.getElementById('penalty_delay_months').value = penaltyDelay;
            document.getElementById('leave_delay_months').value = leaveDelay;
            document.getElementById('absence_delay_days').value = absenceDelay;
            document.getElementById('correction_notes').value = notes;
            document.getElementById('correctionModal').classList.remove('hidden');

            // تحميل كتب الشكر المتاحة
            loadAvailableLetters(entryId);
        }

        function loadAvailableLetters(entryId) {
            const container = document.getElementById('lettersContainer');
            const loading = document.getElementById('lettersLoading');

            loading.classList.remove('hidden');
            container.innerHTML = '<p class="text-gray-500 text-sm text-center py-2">جاري تحميل كتب الشكر...</p>';

            fetch(`/hr/career-timeline/entry/${entryId}/available-letters`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(response => response.json())
            .then(data => {
                loading.classList.add('hidden');
                if (data.success) {
                    availableLetters = data.letters;
                    selectedLetterIds = data.letters.filter(l => l.is_selected).map(l => l.id);
                    renderLetters();
                    updateTotalMonths();
                } else {
                    container.innerHTML = '<p class="text-red-500 text-sm text-center py-2">فشل في تحميل كتب الشكر</p>';
                }
            })
            .catch(error => {
                loading.classList.add('hidden');
                container.innerHTML = '<p class="text-red-500 text-sm text-center py-2">حدث خطأ في الاتصال</p>';
                console.error(error);
            });
        }

        function renderLetters() {
            const container = document.getElementById('lettersContainer');

            if (availableLetters.length === 0) {
                container.innerHTML = '<p class="text-gray-500 text-sm text-center py-2">لا توجد كتب شكر متاحة</p>';
                return;
            }

            let html = '';
            availableLetters.forEach(letter => {
                const isChecked = selectedLetterIds.includes(letter.id) ? 'checked' : '';
                const isDisabled = letter.is_used_elsewhere ? 'disabled' : '';
                const categoryClass = letter.letter_category === 'prime_minister' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800';
                const usedClass = letter.is_used_elsewhere ? 'opacity-50 bg-gray-100' : 'hover:bg-gray-100';
                const cursorClass = letter.is_used_elsewhere ? 'cursor-not-allowed' : 'cursor-pointer';

                html += `
                    <label class="flex items-center p-2 ${usedClass} rounded ${cursorClass} border-b border-gray-100 last:border-0">
                        <input type="checkbox" value="${letter.id}" data-months="${letter.months}"
                               onchange="toggleLetter(${letter.id}, ${letter.months})"
                               ${isChecked} ${isDisabled}
                               class="h-4 w-4 text-yellow-600 focus:ring-yellow-500 border-gray-300 rounded ${letter.is_used_elsewhere ? 'cursor-not-allowed' : ''}">
                        <div class="mr-3 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-medium ${letter.is_used_elsewhere ? 'text-gray-400' : 'text-gray-900'}">${letter.letter_number || 'بدون رقم'}</span>
                                <span class="px-1.5 py-0.5 text-xs rounded ${categoryClass}">${letter.category_name}</span>
                                <span class="text-xs text-gray-500">(${letter.months} شهر)</span>
                                ${letter.is_used_elsewhere ? '<span class="px-1.5 py-0.5 text-xs rounded bg-red-100 text-red-800">مستخدم</span>' : ''}
                            </div>
                            <div class="text-xs text-gray-500">${letter.letter_date || ''} - ${letter.title || ''}</div>
                        </div>
                    </label>
                `;
            });

            container.innerHTML = html;
        }

        function toggleLetter(letterId, months) {
            const index = selectedLetterIds.indexOf(letterId);
            if (index > -1) {
                selectedLetterIds.splice(index, 1);
            } else {
                selectedLetterIds.push(letterId);
            }
            updateTotalMonths();
        }

        function updateTotalMonths() {
            let totalMonths = 0;
            selectedLetterIds.forEach(id => {
                const letter = availableLetters.find(l => l.id === id);
                if (letter) {
                    totalMonths += letter.months;
                }
            });

            // الحد الأقصى 12 شهر
            totalMonths = Math.min(totalMonths, 12);

            document.getElementById('totalMonthsDisplay').textContent = totalMonths + ' شهر';
            document.getElementById('appreciation_months_credited').value = totalMonths;
            document.getElementById('selected_letters').value = JSON.stringify(selectedLetterIds);
        }

        function closeCorrectionModal() {
            document.getElementById('correctionModal').classList.add('hidden');
            availableLetters = [];
            selectedLetterIds = [];
        }

        function submitCorrection(event) {
            event.preventDefault();

            const entryId = document.getElementById('entryId').value;

            // بناء تفاصيل كتب الشكر المختارة
            const appreciationDetails = selectedLetterIds.map(id => {
                const letter = availableLetters.find(l => l.id === id);
                return {
                    letter_id: id,
                    letter_number: letter ? letter.letter_number : null,
                    months: letter ? letter.months : 1,
                    type: letter ? letter.letter_category : 'regular'
                };
            });

            const formData = {
                appreciation_months_credited: parseInt(document.getElementById('appreciation_months_credited').value) || 0,
                appreciation_letters_details: appreciationDetails,
                appreciation_letters_count: selectedLetterIds.length,
                penalty_delay_months: parseInt(document.getElementById('penalty_delay_months').value) || 0,
                leave_delay_months: parseInt(document.getElementById('leave_delay_months').value) || 0,
                absence_delay_days: parseInt(document.getElementById('absence_delay_days').value) || 0,
                correction_notes: document.getElementById('correction_notes').value
            };

            fetch(`/hr/career-timeline/entry/${entryId}/correct`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closeCorrectionModal();
                    location.reload();
                } else {
                    alert('حدث خطأ: ' + data.message);
                }
            })
            .catch(error => {
                alert('حدث خطأ في الاتصال');
                console.error(error);
            });
        }

        // إغلاق Modal بالضغط على Escape
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeCorrectionModal();
            }
        });
    </script>
</x-app-layout>
