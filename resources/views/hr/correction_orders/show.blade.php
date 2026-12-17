@php
    $fmt = fn ($date) => $date ? \Carbon\Carbon::parse($date)->format('Y-m-d') : '-';
    $employee = $order->employee;
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('أمر تصويب') }} #{{ $order->id }} - {{ $employee?->full_name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="p-4 rounded bg-green-50 text-green-800">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-4 rounded bg-red-50 text-red-800">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="p-4 rounded bg-red-50 text-red-800">{{ $errors->first() }}</div>
            @endif

            <div class="flex flex-wrap gap-3">
                <a href="{{ route('hr.correction-orders.print', $order->id) }}" target="_blank"
                   class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-md text-sm font-semibold hover:bg-indigo-700">طباعة الأمر</a>
                <a href="{{ route('hr.correction-orders.excel', $order->id) }}"
                   class="inline-flex items-center px-4 py-2 bg-green-700 text-white rounded-md text-sm font-semibold hover:bg-green-800">تصدير Excel</a>
                @can('hr-correction-orders-index')
                    <a href="{{ route('hr.correction-orders.index', ['employee_id' => $order->employee_id]) }}" class="px-4 py-2 text-sm text-gray-600">أوامر تصويب الموظف</a>
                @endcan
                @can('hr-career-timeline-show')
                    <a href="{{ route('hr.career-timeline.show', $order->employee_id) }}" class="px-4 py-2 text-sm text-gray-600">المسار الوظيفي</a>
                @endcan
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div><span class="text-gray-500">الموظف:</span> <span class="font-semibold">{{ $employee?->full_name }}</span></div>
                    <div><span class="text-gray-500">العنوان الوظيفي:</span> <span class="font-semibold">{{ $employee?->jobTitle?->job_title ?? '-' }}</span></div>
                    <div><span class="text-gray-500">التحصيل الدراسي:</span> <span class="font-semibold">{{ $employee?->get_academic_achievement?->academic_achievement ?? '-' }}</span></div>
                    <div><span class="text-gray-500">السبب:</span> <span class="font-semibold">{{ $order->reason_label }}</span></div>
                    <div class="md:col-span-2"><span class="text-gray-500">المستند:</span> <span class="font-semibold">{{ $order->reason_text ?: '-' }}</span></div>
                    <div>
                        <span class="text-gray-500">العدد والتاريخ:</span>
                        @if ($order->isIssued())
                            <span class="font-semibold">{{ $order->order_number }} في {{ $fmt($order->order_date) }}</span>
                        @else
                            <span class="text-amber-700">غير صادر بعد</span>
                        @endif
                    </div>
                    <div><span class="text-gray-500">أنشأه:</span> {{ $order->creator?->name ?? '-' }} ({{ $order->created_at?->format('Y-m-d H:i') }})</div>
                    @if ($order->replaced_letter_label)
                        <div class="md:col-span-2"><span class="text-gray-500">الكتاب المستبدَل:</span> <span class="font-semibold">{{ $order->replaced_letter_label }}</span></div>
                    @endif
                    @if ($order->appreciationLetter)
                        <div>
                            <span class="text-gray-500">كتاب الشكر:</span>
                            <a href="{{ route('hr.appreciation-letters.show', $order->appreciation_letter_id) }}" class="text-blue-600">{{ $order->appreciationLetter->letter_number }}</a>
                        </div>
                    @endif
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 overflow-x-auto">
                <h3 class="font-semibold mb-3">الاستحقاقات المصوَّبة</h3>
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-right text-gray-500">ت</th>
                            <th class="px-3 py-2 text-right text-gray-500">الاستحقاق</th>
                            <th class="px-3 py-2 text-right text-gray-500">الدرجة / المرحلة قبل</th>
                            <th class="px-3 py-2 text-right text-gray-500">الدرجة / المرحلة بعد</th>
                            <th class="px-3 py-2 text-right text-gray-500">قبل التصويب</th>
                            <th class="px-3 py-2 text-right text-gray-500">بعد التصويب</th>
                            <th class="px-3 py-2 text-right text-gray-500">الأمر الأصلي</th>
                            <th class="px-3 py-2 text-right text-gray-500">مدة التصويب</th>
                            <th class="px-3 py-2 text-right text-gray-500">الملاحظات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($order->lines as $i => $line)
                            <tr>
                                <td class="px-3 py-2">{{ $i + 1 }}</td>
                                <td class="px-3 py-2">{{ $line->event_label }}</td>
                                <td class="px-3 py-2">{{ $line->from_label }}</td>
                                <td class="px-3 py-2">{{ $line->to_label }}</td>
                                <td class="px-3 py-2 text-gray-500">{{ $fmt($line->old_date) }}</td>
                                <td class="px-3 py-2 font-semibold text-green-700">{{ $fmt($line->new_date) }}</td>
                                <td class="px-3 py-2">{{ $line->original_order_label ?? '-' }}</td>
                                <td class="px-3 py-2">{{ $line->shift_label }}</td>
                                <td class="px-3 py-2">{{ $line->note }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold mb-3">حالة الموظف قبل التصويب وبعده</h3>
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-right text-gray-500"></th>
                            <th class="px-3 py-2 text-right text-gray-500">قبل</th>
                            <th class="px-3 py-2 text-right text-gray-500">بعد</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ([
                            'تاريخ المرحلة' => 'career_stage_date',
                            'تاريخ الدرجة' => 'job_grade_date',
                            'العلاوة القادمة' => 'next_allowance_date',
                            'الترفيع القادم' => 'next_promotion_date',
                        ] as $label => $field)
                            <tr>
                                <td class="px-3 py-2">{{ $label }}</td>
                                <td class="px-3 py-2">{{ $fmt($order->{$field . '_before'}) }}</td>
                                <td class="px-3 py-2 font-semibold">{{ $fmt($order->{$field . '_after'}) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($order->notes)
                    <p class="mt-3 text-sm"><span class="text-gray-500">ملاحظات:</span> {{ $order->notes }}</p>
                @endif
                <p class="mt-3 text-xs text-gray-500">فروقات الراتب بأثر رجعي ما يحسبها النظام. خطأ بالتواريخ يتصلّح بأمر تصويب جديد، أو بحذف الأمر إذا هو آخر أمر للموظف.</p>
            </div>

            @can('hr-correction-orders-create')
                <form method="POST" action="{{ route('hr.correction-orders.update', $order->id) }}" class="bg-white shadow-sm sm:rounded-lg p-6">
                    @csrf
                    @method('PUT')
                    <h3 class="font-semibold mb-3">بيانات الأمر (العدد والتاريخ بعد الإصدار)</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="order_number" :value="__('عدد الأمر')" />
                            <x-text-input id="order_number" name="order_number" type="text" class="block mt-1 w-full" :value="old('order_number', $order->order_number)" />
                        </div>
                        <div>
                            <x-input-label for="order_date" :value="__('تاريخ الأمر')" />
                            <x-text-input id="order_date" name="order_date" type="date" class="block mt-1 w-full" :value="old('order_date', $order->order_date?->format('Y-m-d'))" />
                        </div>
                        <div>
                            <x-input-label for="reason_text" :value="__('المستند')" />
                            <x-text-input id="reason_text" name="reason_text" type="text" class="block mt-1 w-full" :value="old('reason_text', $order->reason_text)" />
                        </div>
                        <div>
                            <x-input-label for="notes" :value="__('ملاحظات')" />
                            <x-text-input id="notes" name="notes" type="text" class="block mt-1 w-full" :value="old('notes', $order->notes)" />
                        </div>
                        <div>
                            <x-input-label for="replaced_letter_number" :value="__('عدد كتاب الشكر المستبدَل')" />
                            <x-text-input id="replaced_letter_number" name="replaced_letter_number" type="text" class="block mt-1 w-full" :value="old('replaced_letter_number', $order->replaced_letter_number)" />
                        </div>
                        <div>
                            <x-input-label for="replaced_letter_date" :value="__('تاريخ كتاب الشكر المستبدَل')" />
                            <x-text-input id="replaced_letter_date" name="replaced_letter_date" type="date" class="block mt-1 w-full" :value="old('replaced_letter_date', $order->replaced_letter_date?->format('Y-m-d'))" />
                        </div>
                    </div>

                    <h4 class="text-sm font-semibold mt-5 mb-2">الأوامر الأصلية للاستحقاقات</h4>
                    <div class="space-y-2 text-sm">
                        @foreach ($order->lines as $line)
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="w-56">{{ $line->event_label }} ({{ $line->from_label }} ← {{ $line->to_label }})</span>
                                <input type="text" name="lines[{{ $line->id }}][original_order_number]" placeholder="العدد"
                                       value="{{ old('lines.' . $line->id . '.original_order_number', $line->original_order_number) }}"
                                       class="w-32 border-gray-300 rounded-md shadow-sm text-sm">
                                <input type="date" name="lines[{{ $line->id }}][original_order_date]"
                                       value="{{ old('lines.' . $line->id . '.original_order_date', $line->original_order_date?->format('Y-m-d')) }}"
                                       class="border-gray-300 rounded-md shadow-sm text-sm">
                            </div>
                        @endforeach
                    </div>
                    <x-primary-button class="mt-4">{{ __('حفظ') }}</x-primary-button>
                </form>
            @endcan
            @can('hr-correction-orders-delete')
                <div class="bg-white shadow-sm sm:rounded-lg p-6 border border-red-200">
                    <h3 class="font-semibold mb-2 text-red-700">حذف أمر التصويب</h3>
                    <p class="text-sm text-gray-600 mb-3">
                        الحذف تراجع كامل: الاستحقاقات ترجع لتواريخها قبل التصويب، وكتب الشكر المسجّلة بالأمر ترجع غير مستعملة، وينعاد حساب الاستحقاق القادم.
                        ينسجّل الحذف بسجل تصحيح البيانات.
                    </p>
                    @if ($deletionBlocker)
                        <p class="text-sm text-amber-700">ما ينحذف: {{ $deletionBlocker }}</p>
                    @else
                        <form method="POST" action="{{ route('hr.correction-orders.destroy', $order->id) }}"
                              onsubmit="return confirm('تأكيد حذف أمر التصويب وإرجاع تواريخ الموظف لما قبله؟')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-md text-sm font-semibold hover:bg-red-700">حذف الأمر</button>
                        </form>
                    @endif
                </div>
            @endcan
        </div>
    </div>
</x-app-layout>
