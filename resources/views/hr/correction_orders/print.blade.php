@php
    $print = config('hr.print');
    $employee = $order->employee;
    $anchor = $order->anchorLine();
    $fmt = fn ($date) => $date ? \Carbon\Carbon::parse($date)->format('Y/m/d') : '';
    $reason = $order->reason_phrase
        ? $order->reason_phrase . ($order->reason_text ? " ({$order->reason_text})" : '')
        : $order->reason_text;
    $nextDue = array_filter([
        $order->next_allowance_date_after ? 'العلاوة السنوية في (' . $fmt($order->next_allowance_date_after) . ')' : null,
        $order->next_promotion_date_after ? 'الترفيع في (' . $fmt($order->next_promotion_date_after) . ')' : null,
    ]);
@endphp
<!DOCTYPE html>
<html dir="rtl" lang="ar">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>أمر تصويب - {{ $employee?->full_name }}</title>
        @include('hr.partials.print_styles')
        <style>
            .employee-info td {
                text-align: right;
            }

            .employee-info th {
                width: 16%;
            }

            .next-due {
                margin: 6px 0 0;
                font-size: 14px;
            }
        </style>
    </head>

    <body>
        <div class="toolbar">
            <button type="button" onclick="window.print()">طباعة</button>
            <a href="{{ route('hr.correction-orders.excel', $order->id) }}" style="background: #1d6f42;">Excel</a>
            <a href="{{ route('hr.correction-orders.show', $order->id) }}">رجوع</a>
        </div>

        {{-- ===== الترويسة الرسمية ===== --}}
        <div class="letterhead">
            <div class="org">
                @foreach ($print['header_lines'] as $line)
                    <div>{{ $line }}</div>
                @endforeach
            </div>

            <div class="logo">
                <img src="{{ asset('images/logo.png') }}" alt="شعار وزارة التربية">
            </div>

            <div class="ref">
                <div>
                    <span class="label">العدد:</span>
                    <span class="value">{{ $order->order_number }}</span>
                </div>
                <div>
                    <span class="label">التاريخ:</span>
                    <span class="value">{{ $fmt($order->order_date) }}</span>
                </div>
            </div>
        </div>

        <div class="doc-kind">
            أمر إداري
            @unless ($order->isIssued())
                <span class="draft-badge">غير نافذ: لم يصدر الأمر بعد</span>
            @endunless
        </div>

        <div class="subject">م/ <span>تصويب تاريخ استحقاق</span></div>

        <p class="preamble">
            استناداً إلى أحكام قانون رواتب موظفي الدولة والقطاع العام رقم (22) لسنة 2008 المعدَّل،
            وبناءً على الصلاحيات المخوَّلة إلينا،
            تقرَّر تصويب تاريخ استحقاق {{ $anchor?->event_label }} للموظف المذكور أدناه
            من ({{ $fmt($anchor?->old_date) }}) إلى ({{ $fmt($anchor?->new_date) }})
            @if ($reason)
                بسبب {{ $reason }}،
            @endif
            @if ($order->lines->count() > 1)
                وتزحيف العلاوات والترفيعات اللاحقة المنفَّذة تبعاً لذلك،
            @endif
            وكما مبيَّن في الجدول أدناه.
        </p>

        <table class="employee-info">
            <tr>
                <th>الاسم</th>
                <td>{{ $employee?->full_name }}</td>
                <th>العنوان الوظيفي</th>
                <td>{{ $employee?->jobTitle->job_title ?? '-' }}</td>
            </tr>
            <tr>
                <th>التحصيل الدراسي</th>
                <td>{{ $employee?->get_academic_achievement->academic_achievement ?? '-' }}</td>
                <th>الرقم الوظيفي</th>
                <td>{{ $employee?->job_number ?? '-' }}</td>
            </tr>
        </table>

        <table>
            <thead>
                <tr>
                    <th rowspan="2" style="width: 28px;">ت</th>
                    <th rowspan="2">الاستحقاق</th>
                    <th colspan="2">الدرجة / المرحلة</th>
                    <th colspan="2">تاريخ الاستحقاق</th>
                    <th rowspan="2">مدة التصويب</th>
                    <th rowspan="2">الملاحظات</th>
                </tr>
                <tr>
                    <th>قبل</th>
                    <th>بعد</th>
                    <th>قبل التصويب</th>
                    <th>بعد التصويب</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->lines as $index => $line)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $line->event_label }}</td>
                        <td>{{ $line->from_label }}</td>
                        <td>{{ $line->to_label }}</td>
                        <td>{{ $fmt($line->old_date) }}</td>
                        <td>{{ $fmt($line->new_date) }}</td>
                        <td>{{ $line->shift_label }}</td>
                        <td>{{ $line->note }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($order->job_grade_date_before && $order->job_grade_date_after
            && !$order->job_grade_date_before->equalTo($order->job_grade_date_after))
            <p class="next-due">ويُصوَّب تاريخ حصوله على الدرجة من ({{ $fmt($order->job_grade_date_before) }}) إلى ({{ $fmt($order->job_grade_date_after) }}).</p>
        @endif

        @if ($nextDue)
            <p class="next-due">ويصبح استحقاقه القادم: {{ implode('، و', $nextDue) }}.</p>
        @endif

        @if ($order->notes)
            <p class="next-due">ملاحظة: {{ $order->notes }}</p>
        @endif

        <div class="signatures">
            @foreach ($print['signatures'] as $signature)
                <div class="signature">
                    <div class="space"></div>
                    <div class="name">
                        {{ $signature['name'] === 'creator' ? ($order->creator->name ?? '') : $signature['name'] }}
                    </div>
                    <div>{{ $signature['title'] }}</div>
                </div>
            @endforeach
        </div>

        @if (!empty($print['copies_to']))
            <div class="copies">
                <div class="title">صورة منه إلى:</div>
                <ul>
                    @foreach ($print['copies_to'] as $copy)
                        <li>{{ $copy }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="print-meta">
            أمر تصويب #{{ $order->id }} | طُبع في {{ now()->format('Y/m/d H:i') }}
        </div>
    </body>

</html>
