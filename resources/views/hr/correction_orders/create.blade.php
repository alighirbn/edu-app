@php
    $fmt = fn ($date) => $date ? \Carbon\Carbon::parse($date)->format('Y-m-d') : '-';
    $q = fn ($key, $default = null) => request()->query($key, $default);
    $ok = $preview && $preview['success'];
    $selectedIndex = $q('event_index');
    $selectedLetters = array_map('intval', (array) $q('letter_ids', []));
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('أمر تصويب جديد') }}@if ($employee) - {{ $employee->full_name }}@endif
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('error'))
                <div class="p-4 rounded bg-red-50 text-red-800">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="p-4 rounded bg-red-50 text-red-800">
                    <ul class="list-disc pr-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- 1. الموظف --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="GET" action="{{ route('hr.correction-orders.create') }}" id="employee-form">
                    <x-input-label for="employee_id" :value="__('الموظف')" />
                    <select id="employee_id" name="employee_id" class="block mt-1 w-full select2-employee">
                        @if ($employee)
                            <option value="{{ $employee->id }}" selected>{{ $employee->full_name }} ({{ $employee->job_number }})</option>
                        @endif
                    </select>
                </form>

                @if ($employee)
                    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mt-4 text-sm">
                        <div><span class="text-gray-500">الدرجة / المرحلة:</span> <span class="font-semibold">{{ $employee->job_grade_id }} / {{ $employee->career_stage_id }}</span></div>
                        <div><span class="text-gray-500">تاريخ الدرجة:</span> <span class="font-semibold">{{ $fmt($employee->job_grade_date) }}</span></div>
                        <div><span class="text-gray-500">تاريخ المرحلة:</span> <span class="font-semibold">{{ $fmt($employee->career_stage_date) }}</span></div>
                        <div><span class="text-gray-500">العلاوة القادمة:</span> <span class="font-semibold">{{ $fmt($employee->next_allowance_date) }}</span></div>
                        <div><span class="text-gray-500">الترفيع القادم:</span> <span class="font-semibold">{{ $fmt($employee->next_promotion_date) }}</span></div>
                    </div>
                @endif
            </div>

            @if ($employee && empty($timeline))
                <div class="bg-white shadow-sm sm:rounded-lg p-6 text-gray-600">
                    ماكو استحقاقات منفّذة لهذا الموظف (ولا تاريخ مرحلة). الاستحقاق القادم ينحسب تلقائياً من الإجازات والكتب والعقوبات المسجلة.
                </div>
            @elseif ($employee)
                {{-- 2. التصويب --}}
                <form method="GET" action="{{ route('hr.correction-orders.create') }}" id="preview-form" class="space-y-6">
                    <input type="hidden" name="employee_id" value="{{ $employee->id }}">
                    <input type="hidden" name="preview" value="1">
                    @if ($ok)
                        <input type="hidden" name="planned_index" value="{{ $input['event_index'] }}">
                        <input type="hidden" name="planned_date" value="{{ $input['new_date'] }}">
                    @endif

                    <div class="bg-white shadow-sm sm:rounded-lg p-6">
                        <h3 class="font-semibold mb-1">الاستحقاقات المنفّذة</h3>
                        <p class="text-xs text-gray-500 mb-3">اختار الاستحقاق اللي تاريخه غلط. كل استحقاق منفّذ بعده يزحف بنفس المدة، وتگدر تعدّل تاريخ أي واحد منهم بالمعاينة.</p>
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-right text-gray-500 w-10"></th>
                                    <th class="px-3 py-2 text-right text-gray-500">الاستحقاق</th>
                                    <th class="px-3 py-2 text-right text-gray-500">الدرجة / المرحلة قبل</th>
                                    <th class="px-3 py-2 text-right text-gray-500">الدرجة / المرحلة بعد</th>
                                    <th class="px-3 py-2 text-right text-gray-500">تاريخ الاستحقاق</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($timeline as $event)
                                    <tr>
                                        <td class="px-3 py-2">
                                            <input type="radio" name="event_index" value="{{ $event['index'] }}" id="event-{{ $event['index'] }}"
                                                   @checked((string) $selectedIndex === (string) $event['index'] || ($selectedIndex === null && $loop->last))>
                                        </td>
                                        <td class="px-3 py-2"><label for="event-{{ $event['index'] }}">{{ $event['label'] }}</label></td>
                                        <td class="px-3 py-2">{{ $event['from_grade'] }} / {{ $event['from_stage'] ?? '-' }}</td>
                                        <td class="px-3 py-2">{{ $event['to_grade'] }} / {{ $event['to_stage'] }}</td>
                                        <td class="px-3 py-2 font-semibold">{{ $event['date'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="bg-white shadow-sm sm:rounded-lg p-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <x-input-label for="new_date" :value="__('تاريخ الاستحقاق الصحيح')" />
                                <x-text-input id="new_date" name="new_date" type="date" class="block mt-1 w-full" :value="$q('new_date')" required />
                            </div>
                            <div>
                                <x-input-label for="reason_type" :value="__('سبب التصويب')" />
                                <select id="reason_type" name="reason_type" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm" required>
                                    @foreach ($reasons as $key => $label)
                                        <option value="{{ $key }}" @selected($q('reason_type') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <x-input-label for="reason_text" :value="__('المستند (رقم الكتاب أو الأمر وتاريخه)')" />
                                <x-text-input id="reason_text" name="reason_text" type="text" class="block mt-1 w-full" :value="$q('reason_text')" />
                            </div>
                            <div>
                                <x-input-label for="order_number" :value="__('عدد أمر التصويب (اختياري)')" />
                                <x-text-input id="order_number" name="order_number" type="text" class="block mt-1 w-full" :value="$q('order_number')" />
                            </div>
                            <div>
                                <x-input-label for="order_date" :value="__('تاريخ أمر التصويب (اختياري)')" />
                                <x-text-input id="order_date" name="order_date" type="date" class="block mt-1 w-full" :value="$q('order_date')" />
                            </div>
                            <div>
                                <x-input-label for="notes" :value="__('ملاحظات')" />
                                <x-text-input id="notes" name="notes" type="text" class="block mt-1 w-full" :value="$q('notes')" />
                            </div>
                            <div>
                                <x-input-label for="replaced_letter_number" :value="__('عدد كتاب الشكر المستبدَل (اختياري)')" />
                                <x-text-input id="replaced_letter_number" name="replaced_letter_number" type="text" class="block mt-1 w-full" :value="$q('replaced_letter_number')" />
                            </div>
                            <div>
                                <x-input-label for="replaced_letter_date" :value="__('تاريخ كتاب الشكر المستبدَل')" />
                                <x-text-input id="replaced_letter_date" name="replaced_letter_date" type="date" class="block mt-1 w-full" :value="$q('replaced_letter_date')" />
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">
                            الكتاب المستبدَل: كتاب اعتيادي انحسب سابقاً بالاستحقاق وانشال بدال الكتاب الجديد (مثلاً 3 كتب اعتيادية صارت كتاب رئيس وزراء + 2، فالفرق 5 أشهر). ينذكر بالأمر المطبوع.
                        </p>
                        <p class="text-xs text-gray-500 mt-3">
                            التصويب يغيّر تواريخ الاستحقاقات المنفّذة. إذا السبب إجازة أو عقوبة، سجّلها هم بصفحتها حتى تنحسب للترفيع القادم.
                            كتاب شكر مسجّل بالنظام ويعود لاستحقاق منفّذ: الأفضل تطبيقه من صفحة كتب الموظف ("تطبيق على حدث سابق") لأن النظام يحسب مدته وسقفه، وينخلق إله أمر تصويب تلقائياً.
                        </p>

                        @if ($letters)
                            <div class="mt-4">
                                <h4 class="text-sm font-semibold mb-1">كتب شكر يشملها التصويب (اختياري)</h4>
                                <p class="text-xs text-gray-500 mb-2">الكتاب المختار ينسجّل مستعمل لهذا الاستحقاق، حتى ما ينحسب مرة ثانية، ويدخل بقدم الترفيع بنفس الدرجة.</p>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-sm">
                                    @foreach ($letters as $letter)
                                        <label class="flex items-center gap-2">
                                            <input type="checkbox" name="letter_ids[]" value="{{ $letter['id'] }}" @checked(in_array($letter['id'], $selectedLetters))>
                                            <span>{{ $letter['letter_number'] }} في {{ $fmt($letter['letter_date']) }} - {{ $letter['category'] }} ({{ $letter['credit_months'] }} شهر)</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- 3. المعاينة --}}
                    @if ($preview && !$ok)
                        <div class="p-4 rounded bg-red-50 text-red-800">{{ $preview['message'] }}</div>
                    @endif

                    @if ($ok)
                        @php
                            $order = $preview['order'];
                            // الأمر الأصلي لكل سطر: المدخل بالمعاينة السابقة، وإلا من السجل
                            $enteredOrders = (array) $q('original_orders', []);
                            $originals = collect($preview['rows'])->mapWithKeys(fn ($row) => [$row['index'] => array_key_exists($row['index'], $enteredOrders)
                                ? ['number' => $enteredOrders[$row['index']]['number'] ?? '', 'date' => $enteredOrders[$row['index']]['date'] ?? '']
                                : ['number' => $row['original_order']['number'] ?? '', 'date' => $row['original_order']['date'] ?? '']])->all();
                        @endphp
                        <div class="bg-white shadow-sm sm:rounded-lg p-6">
                            <div class="mb-4 p-4 rounded bg-blue-50 text-blue-900">{{ $preview['message'] }}</div>

                            <h3 class="font-semibold mb-3">التواريخ بعد التصويب</h3>
                            <table class="min-w-full divide-y divide-gray-200 text-sm mb-2">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-2 text-right text-gray-500">الاستحقاق</th>
                                        <th class="px-3 py-2 text-right text-gray-500">التاريخ الحالي</th>
                                        <th class="px-3 py-2 text-right text-gray-500">التاريخ بعد التصويب</th>
                                        <th class="px-3 py-2 text-right text-gray-500">مدة التصويب</th>
                                        <th class="px-3 py-2 text-right text-gray-500">الأمر الأصلي (العدد / التاريخ)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($preview['rows'] as $row)
                                        <tr>
                                            <td class="px-3 py-2">{{ $row['label'] }}@if ($row['is_anchor']) <span class="text-xs text-blue-700">(المصوَّب)</span>@endif</td>
                                            <td class="px-3 py-2 text-gray-500">{{ $row['old']->format('Y-m-d') }}</td>
                                            <td class="px-3 py-2">
                                                @if ($row['is_anchor'])
                                                    <span class="font-semibold text-green-700">{{ $row['new']->format('Y-m-d') }}</span>
                                                @else
                                                    <input type="date" name="overrides[{{ $row['index'] }}]" value="{{ $row['new']->format('Y-m-d') }}"
                                                           class="border-gray-300 rounded-md shadow-sm text-sm">
                                                @endif
                                            </td>
                                            <td class="px-3 py-2">{{ \App\Models\Hr\CorrectionOrderLine::shiftLabel($row['old'], $row['new']) }}</td>
                                            <td class="px-3 py-2">
                                                @unless ($row['old']->equalTo($row['new']))
                                                    <div class="flex gap-1">
                                                        <input type="text" name="original_orders[{{ $row['index'] }}][number]" value="{{ $originals[$row['index']]['number'] }}"
                                                               placeholder="العدد" class="w-24 border-gray-300 rounded-md shadow-sm text-sm">
                                                        <input type="date" name="original_orders[{{ $row['index'] }}][date]" value="{{ $originals[$row['index']]['date'] }}"
                                                               class="border-gray-300 rounded-md shadow-sm text-sm">
                                                    </div>
                                                @endunless
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <p class="text-xs text-gray-500 mb-6">
                                الزحف المقترح = نفس مدة التصويب. عدّل التاريخ إذا الاستحقاق ما يتأثر بنفس المدة (مثلاً الترفيع واصل سقف الشكر)، وبعدها "إعادة المعاينة".
                                الأمر الأصلي = الأمر الإداري اللي منح الاستحقاق، ينذكر بالأمر المطبوع. ينملأ من السجل إذا موجود، واكتبه يدوياً للاستحقاق قبل الاستيراد.
                            </p>

                            @if ($preview['grade_date'])
                                <div class="mb-6 p-4 rounded border border-amber-200 bg-amber-50 text-sm">
                                    <input type="hidden" name="shift_grade_date" value="0">
                                    <label class="flex items-start gap-2">
                                        <input type="checkbox" name="shift_grade_date" value="1" id="shift_grade_date" class="mt-1" @checked($preview['shift_grade_date'])>
                                        <span>
                                            <span class="font-semibold">تصويب تاريخ الدرجة بنفس المدة</span>
                                            ({{ $preview['grade_date']['old']->format('Y-m-d') }} ← {{ $preview['grade_date']['new']->format('Y-m-d') }})
                                            <span class="block text-xs text-gray-600 mt-1">
                                                تاريخ الدرجة محسوب وقت الاستيراد من تاريخ المرحلة، فأي خطأ بتاريخ المرحلة داخل بيه وبالترفيع.
                                                فعّله إذا السبب انحسب أصلاً بتاريخ المرحلة (مثلاً كتاب انحسب خطأ).
                                                لا تفعّله لكتاب شكر أو إجازة مسجّلة بالنظام: سجلها يأثر على الترفيع بنفسه، وينحسب مرتين.
                                            </span>
                                        </span>
                                    </label>
                                </div>
                            @endif

                            <h3 class="font-semibold mb-3">الاستحقاق القادم (بعد إعادة الحساب)</h3>
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-2 text-right text-gray-500"></th>
                                        <th class="px-3 py-2 text-right text-gray-500">قبل التصويب</th>
                                        <th class="px-3 py-2 text-right text-gray-500">بعد التصويب</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <tr>
                                        <td class="px-3 py-2">تاريخ المرحلة</td>
                                        <td class="px-3 py-2">{{ $fmt($order->career_stage_date_before) }}</td>
                                        <td class="px-3 py-2 font-semibold">{{ $fmt($order->career_stage_date_after) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-3 py-2">تاريخ الدرجة</td>
                                        <td class="px-3 py-2">{{ $fmt($order->job_grade_date_before) }}</td>
                                        <td class="px-3 py-2 font-semibold">{{ $fmt($order->job_grade_date_after) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-3 py-2">العلاوة القادمة</td>
                                        <td class="px-3 py-2">{{ $fmt($order->next_allowance_date_before) }}</td>
                                        <td class="px-3 py-2 font-semibold">{{ $fmt($order->next_allowance_date_after) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-3 py-2">الترفيع القادم</td>
                                        <td class="px-3 py-2">{{ $fmt($order->next_promotion_date_before) }}</td>
                                        <td class="px-3 py-2 font-semibold">{{ $fmt($order->next_promotion_date_after) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <div class="flex gap-3">
                        <x-secondary-button type="submit">{{ $ok ? __('إعادة المعاينة') : __('معاينة') }}</x-secondary-button>
                        <a href="{{ route('hr.correction-orders.index') }}" class="px-4 py-2 text-sm text-gray-600">رجوع</a>
                    </div>
                </form>

                {{-- 4. الحفظ: نفس مدخلات المعاينة بالضبط --}}
                @if ($ok)
                    <form method="POST" action="{{ route('hr.correction-orders.store') }}" id="store-form" class="bg-white shadow-sm sm:rounded-lg p-6">
                        @csrf
                        @foreach (collect($input)->except(['overrides', 'letter_ids', 'shift_grade_date', 'original_orders']) as $key => $value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endforeach
                        <input type="hidden" name="shift_grade_date" value="{{ $preview['shift_grade_date'] ? 1 : 0 }}">
                        @foreach ($preview['rows'] as $row)
                            @unless ($row['is_anchor'])
                                <input type="hidden" name="overrides[{{ $row['index'] }}]" value="{{ $row['new']->format('Y-m-d') }}">
                            @endunless
                        @endforeach
                        @foreach ($originals as $index => $original)
                            <input type="hidden" name="original_orders[{{ $index }}][number]" value="{{ $original['number'] }}">
                            <input type="hidden" name="original_orders[{{ $index }}][date]" value="{{ $original['date'] }}">
                        @endforeach
                        @foreach ($input['letter_ids'] ?? [] as $letterId)
                            <input type="hidden" name="letter_ids[]" value="{{ $letterId }}">
                        @endforeach
                        <p id="store-stale" class="hidden mb-3 text-sm text-amber-700">عدّلت المدخلات بعد المعاينة: اضغط "إعادة المعاينة" قبل الحفظ.</p>
                        <x-primary-button id="store-button" onclick="return confirm('تأكيد حفظ أمر التصويب وتصويب تواريخ الموظف؟')">{{ __('حفظ أمر التصويب') }}</x-primary-button>
                    </form>
                @endif
            @endif
        </div>
    </div>

    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container { width: 100% !important; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(function () {
            $('.select2-employee').select2({
                placeholder: 'ابحث عن الموظف بالاسم أو الرقم الوظيفي...',
                dir: 'rtl',
                minimumInputLength: 2,
                ajax: {
                    url: '{{ route('hr.employees.search') }}',
                    dataType: 'json',
                    delay: 250,
                    data: params => ({ q: params.term }),
                    processResults: data => ({ results: data }),
                    cache: true,
                },
            }).on('select2:select', () => $('#employee-form').submit());

            // تغيير السبب يرجّع تصويب تاريخ الدرجة لافتراضي السبب الجديد
            $('#reason_type').on('change', function () {
                $('#shift_grade_date').prop('checked', this.value === 'wrong_credit');
            });

            // أي تعديل بعد المعاينة يوقف الحفظ لحد إعادة المعاينة
            $('#preview-form').on('change input', 'input, select', function () {
                $('#store-button').prop('disabled', true).addClass('opacity-50');
                $('#store-stale').removeClass('hidden');
            });
        });
    </script>
</x-app-layout>
