{{--
    طباعة أمر التصويب على نموذج أمر العلاوة ("امر علاوة 2026.docx"):
    صفحة 1 (A4 عمودية): الترويسة، "أمر إداري / م/ تصويب تاريخ استحقاق"، الديباجة، المرفقات، توقيع المدير العام، نسخة منه.
    صفحة 2 (A4 عرضية): جدول الاستحقاقات المصوَّبة.
    الشكلية مشتركة مع الأمر الإداري (hr.partials.order_*)، والنصوص من config('hr.print.order').
--}}
@php
    $cfg = config('hr.print.order');
    $type = $cfg['types']['correction'];
    $employee = $order->employee;
    $anchor = $order->anchorLine();
    $fmt = fn ($date) => $date ? \Carbon\Carbon::parse($date)->format('Y/m/d') : '';
    $docDate = $order->order_date;
    $year = ($docDate ?? now())->year;
    // قبل الإصدار: اليوم والشهر فارغين للكتابة باليد، مثل الأمر الإداري
    $dateHtml = $docDate
        ? e($docDate->format('Y/m/d'))
        : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;/&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;/ ' . $year;

    // السيد / السيدة والضمير حسب الجنس (غير المحدد = مذكر)
    $female = trim($employee?->get_gender->gender ?? '') === 'انثى';
    $title = $female ? 'السيدة' : 'السيد';
    $forTitle = $female ? 'للسيدة' : 'للسيد';
    $his = $female ? 'ها' : 'ه';

    // عبارات السبب (CorrectionOrder::REASONS) مكتوبة بالمذكر
    $phrase = $female ? strtr((string) $order->reason_phrase, ['حصوله' => 'حصولها', 'يُحتسب له' => 'يُحتسب لها']) : $order->reason_phrase;
    $reason = $phrase
        ? $phrase . ($order->reason_text ? " ({$order->reason_text})" : '')
        : $order->reason_text;
    $following = $order->followingLines();
    $followingOrders = $following->map(fn ($line) => $line->original_order_label)->filter()->values();

    // :body = الاستحقاق المصوَّب وأمره الأصلي، السبب والكتاب المستبدَل، ومصير الأوامر اللاحقة (escaped، والاسم bold)
    $body = implode(' ', array_filter([
        'تقرَّر تصويب تاريخ استحقاق ' . e($anchor?->event_label) . ' ' . $forTitle . ' (<b>' . e($employee?->full_name) . '</b>)',
        $anchor?->original_order_phrase ? 'الممنوح بموجب ' . e($anchor->original_order_phrase) : null,
        'من (' . $fmt($anchor?->old_date) . ') إلى (' . $fmt($anchor?->new_date) . ')',
    ])) . implode('', array_map(fn ($part) => '، ' . $part, array_filter([
        $reason ? 'بسبب ' . e($reason) : null,
        $order->replaced_letter_label ? 'واحتسابه بدلاً من ' . e($order->replaced_letter_label) . ' المحتسب سابقاً' : null,
        $following->isNotEmpty()
            ? 'وتصويب تواريخ استحقاق العلاوات والترفيعات اللاحقة المنفَّذة تبعاً لذلك'
                . ($followingOrders->isNotEmpty() ? ' (الأوامر الإدارية ' . e($followingOrders->implode('، و')) . ')' : '')
            : 'ولا يترتب عليه تصويب أوامر لاحقة',
        'وكما مبيَّن في الجدول المرفق.',
    ])));
    $preamble = strtr(e($type['preamble']), [':year' => $year, ':body' => $body]);

    $gradeDateChanged = $order->job_grade_date_before && $order->job_grade_date_after
        && !$order->job_grade_date_before->equalTo($order->job_grade_date_after);
    $nextDue = array_filter([
        $order->next_allowance_date_after ? 'العلاوة السنوية في (' . $fmt($order->next_allowance_date_after) . ')' : null,
        $order->next_promotion_date_after ? 'الترفيع في (' . $fmt($order->next_promotion_date_after) . ')' : null,
    ]);
    $lineCount = $order->lines->count();
    $copies = $type['copies_to'] ?? $cfg['copies_to'];
@endphp
<!DOCTYPE html>
<html dir="rtl" lang="ar">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>أمر تصويب - {{ $employee?->full_name }}</title>
        @include('hr.partials.order_print_styles')
        <style>
            .after-preamble {
                font-size: 14pt;
                line-height: 2;
                text-align: justify;
                text-indent: 2em;
                margin: 0 0.25cm;
            }

            .sign-gap {
                flex: 0 1 3cm;
                min-height: 60px;
            }

            .signatory {
                margin-top: 0;
            }
        </style>
    </head>

    <body>
        <div class="toolbar">
            <button type="button" onclick="window.print()">طباعة</button>
            <a href="{{ route('hr.correction-orders.excel', $order->id) }}" style="background: #1d6f42;">Excel</a>
            <a href="{{ route('hr.correction-orders.show', $order->id) }}">رجوع</a>
        </div>

        {{-- ================= صفحة الأمر ================= --}}
        <div class="sheet cover">
            @include('hr.partials.order_letterhead', ['number' => $order->order_number, 'dateHtml' => $dateHtml])

            <div class="title">
                <div>{{ $cfg['title'] }}</div>
                <div>م/ {{ $type['subject'] }}</div>
            </div>

            <p class="preamble">{!! $preamble !!}</p>

            @if ($gradeDateChanged)
                <p class="after-preamble">ويُصوَّب تاريخ حصول{{ $his }} على الدرجة من ({{ $fmt($order->job_grade_date_before) }}) إلى ({{ $fmt($order->job_grade_date_after) }}).</p>
            @endif

            @if ($nextDue)
                <p class="after-preamble">ويصبح استحقاق{{ $his }} القادم: {{ implode('، و', $nextDue) }}.</p>
            @endif

            @if ($order->notes)
                <p class="after-preamble">ملاحظة: {{ $order->notes }}</p>
            @endif

            <div class="attachments">
                <div class="label">المرفقات:</div>
                جدول تصويب تاريخ الاستحقاق {{ $title }} (<b>{{ $employee?->full_name }}</b>)
            </div>

            {{-- مجال توقيع 3 سم، يتقلّص إذا نص الأمر طويل حتى ما تنقص الصفحة --}}
            <div class="sign-gap"></div>
            <div class="signatory">
                <div class="name">{{ $cfg['signatory']['name'] }}</div>
                <div class="sign-title">{{ $cfg['signatory']['title'] }}</div>
                <div>{!! $dateHtml !!}</div>
            </div>

            @if (!empty($copies))
                <div class="copies">
                    <div class="label">نسخة منه إلى:</div>
                    <ul>
                        @foreach ($copies as $copy)
                            <li>{{ $copy }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        {{-- ================= الجدول المرفق ================= --}}
        <div class="sheet annex">
            <div class="annex-head">
                جدول مرفق بالأمر الإداري
                @if ($order->order_number)
                    المرقم ({{ $order->order_number }}) في {{ $fmt($order->order_date) }}
                @endif
                <br>م/ {{ $type['subject'] }}
            </div>

            <table>
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 30px;">ت</th>
                        <th rowspan="2">الاسم</th>
                        <th rowspan="2">العنوان الوظيفي</th>
                        <th rowspan="2">التحصيل الدراسي</th>
                        <th rowspan="2">الاستحقاق</th>
                        <th colspan="2">الدرجة / المرحلة</th>
                        <th rowspan="2">الأمر الأصلي</th>
                        <th colspan="2">تاريخ الاستحقاق</th>
                        <th rowspan="2">مدة التصويب</th>
                        <th rowspan="2" style="width: 110px;">الملاحظات</th>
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
                            @if ($index === 0)
                                {{-- موظف واحد بالأمر: الاسم والعنوان والتحصيل مرة وحدة --}}
                                <td class="name" rowspan="{{ $lineCount }}">{{ $employee?->full_name }}</td>
                                <td rowspan="{{ $lineCount }}">{{ $employee?->jobTitle->job_title ?? '-' }}</td>
                                <td rowspan="{{ $lineCount }}">{{ $employee?->get_academic_achievement->academic_achievement ?? '-' }}</td>
                            @endif
                            <td>{{ $line->event_label }}</td>
                            <td>{{ $line->from_label }}</td>
                            <td>{{ $line->to_label }}</td>
                            <td>{{ $line->original_order_label ?? '-' }}</td>
                            <td>{{ $fmt($line->old_date) }}</td>
                            <td>{{ $fmt($line->new_date) }}</td>
                            <td>{{ $line->shift_label }}</td>
                            <td>{{ $line->note }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="print-meta">
                أمر تصويب #{{ $order->id }} | طُبع في {{ now()->format('Y/m/d H:i') }}
            </div>
        </div>

        @include('hr.partials.order_print_digits')
        {{-- النص الطويل: نقرّب الأسطر (2 ← 1.3) لحد ما يبقى مجال التوقيع 3 سم وما ينقص آخر الصفحة --}}
        <script>
            (function () {
                const gap = document.querySelector('.sign-gap');
                const wanted = parseFloat(getComputedStyle(gap).flexBasis) - 1;
                const texts = document.querySelectorAll('.preamble, .after-preamble');
                for (let height = 1.9; gap.offsetHeight < wanted && height >= 1.3; height -= 0.1) {
                    texts.forEach((p) => p.style.lineHeight = height);
                }
            })();
        </script>
    </body>

</html>
