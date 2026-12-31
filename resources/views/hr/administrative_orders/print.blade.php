{{--
    طباعة الأمر الإداري بشكليات الورد المعتمدة، حسب $variant:
    - allowance: "امر علاوة 2026.docx" (أمر إداري م/ العلاوات السنوية)
    - promotion: الأمر الإداري للترفيع (أمر إداري م/ ترفيع، الديباجة تذكر القرار بـ :decision، توقيع المدير العام بس)
    - protocol:  "محضر ترفيع.docx" (المحضر: العدد والتاريخ = رقم وتاريخ المحضر، بدون إطار)
    - decision:  قرار الترقية والترفيع (العدد والتاريخ = رقم وتاريخ القرار، الديباجة تذكر المحضر بـ :protocol).
                 ⚠️ شكلية مبدئية على نمط الأمر الإداري للترفيع، بانتظار ورد القرار المعتمد.
    صفحة 1 (A4 عمودية): الترويسة والأمر. صفحة 2+ (A4 عرضية): الجدول المرفق.
    النصوص كلها من config('hr.print.order').
--}}
@php
    $cfg = config('hr.print.order');
    $type = $cfg['types'][$variant];
    $isAllowance = $variant === 'allowance';
    $isProtocol = $variant === 'protocol';
    $isDecision = $variant === 'decision';
    $copies = $type['copies_to'] ?? $cfg['copies_to'];
    [$number, $rawDate] = match ($variant) {
        'protocol' => [$order->protocol_number, $order->protocol_date],
        'decision' => [$order->decision_number, $order->decision_date],
        default => [$order->administrative_order_number, $order->administrative_order_date],
    };
    $docDate = $rawDate ? \Carbon\Carbon::parse($rawDate) : null;
    $year = ($docDate ?? now())->year;
    $fmt = fn ($date) => $date ? \Carbon\Carbon::parse($date)->format('Y/m/d') : '';
    // قبل الإصدار: اليوم والشهر فارغين للكتابة باليد، مثل الشكلية الورقية
    $blankDate = '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;/&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;/ ' . $year;
    $dateHtml = $docDate ? e($docDate->format('Y/m/d')) : $blankDate;
    $details = $order->details;
    $count = $details->count();
    $first = $details->first()?->employee;
    $last = $count > 1 ? $details->last()?->employee : null;
    // السيد / السيدة حسب الجنس (غير المحدد = السيد)
    $title = fn ($employee) => trim($employee->get_gender->gender ?? '') === 'انثى' ? 'السيدة' : 'السيد';

    // الديباجة: نص الـ config (escaped) + :year / :members / :range
    $members = collect($cfg['committee'] ?? [])->map(fn ($m) => '(' . $m['name'] . ' – ' . $m['role'] . ')')->implode(' و');
    $range = '';
    if ($first) {
        $range = $last
            ? 'تبدء بالتسلسل (1) (<b>' . e($first->full_name) . '</b>) وتنتهي بالتسلسل (' . $count . ') (<b>' . e($last->full_name) . '</b>)'
            : 'بالتسلسل (1) (<b>' . e($first->full_name) . '</b>)';
    }
    // :protocol = "رقم في تاريخ" المحضر (القرار يستند عليه)، فارغ للكتابة باليد قبل إدخاله
    $protocolRef = $order->protocol_number
        ? e($order->protocol_number) . ' في ' . e(\Carbon\Carbon::parse($order->protocol_date)->format('Y/m/d'))
        : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; في ' . $blankDate;
    // :decision = "رقم في تاريخ" القرار (الأمر الإداري للترفيع يستند عليه)
    $decisionRef = $order->decision_number
        ? e($order->decision_number) . ' في ' . e($fmt($order->decision_date))
        : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; في ' . $blankDate;
    $preamble = strtr(e($type['preamble']), [':year' => $year, ':members' => e($members), ':range' => $range, ':protocol' => $protocolRef, ':decision' => $decisionRef]);

    // الترفيع والمحضر: "المرافقات: قائمة بالأسماء تبدأ بالتسلسل (1) (..) وتنتهي بالتسلسل (N) (..)."
    $attachmentsHtml = '<div class="attachments inline"><span class="label">المرافقات:</span> قائمة بالأسماء '
        . ($first
            ? ($last
                ? 'تبدأ بالتسلسل (1) (' . e($first->full_name) . ') وتنتهي بالتسلسل (' . $count . ') (' . e($last->full_name) . ').'
                : 'بالتسلسل (1) (' . e($first->full_name) . ').')
            : '')
        . '</div>';
@endphp
<!DOCTYPE html>
<html dir="rtl" lang="ar">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ $isProtocol ? 'محضر ' : '' }}{{ $order->title }}</title>
        @include('hr.partials.order_print_styles')
    </head>

    <body>
        <div class="toolbar">
            <button type="button" onclick="window.print()">طباعة</button>
            <a href="{{ route('hr.administrative-orders.show', $order->id) }}">رجوع</a>
        </div>

        {{-- ================= صفحة الأمر ================= --}}
        <div class="sheet cover {{ ($type['frame'] ?? true) ? '' : 'no-frame' }}">
            @include('hr.partials.order_letterhead', ['number' => $number, 'dateHtml' => $dateHtml])

            <div class="title">
                @if ($isAllowance || $variant === 'promotion')
                    <div>{{ $cfg['title'] }}</div>
                @endif
                <div>م/ {{ $type['subject'] }}</div>
            </div>

            <p class="preamble">{!! $preamble !!}</p>

            @if ($isAllowance)
                <div class="attachments">
                    <div class="label">المرفقات:</div>
                    @if ($first)
                        جدول
                        @if ($last)
                            يبدأ بالتسلسل (1) {{ $title($first) }} (<b>{{ $first->full_name }}</b>)
                            وينتهي بالتسلسل ({{ $count }}) {{ $title($last) }} (<b>{{ $last->full_name }}</b>)
                        @else
                            بالتسلسل (1) {{ $title($first) }} (<b>{{ $first->full_name }}</b>)
                        @endif
                    @endif
                </div>
            @else
                {{-- المرافقات دائماً فوق التواقيع وسطر المدير العام (قرار المستخدم 2026-12-28، خلاف ورد الترفيع) --}}
                {!! $attachmentsHtml !!}

                {{-- تواقيع اللجنة: أول عضو بالديباجة (مدير القسم) يطلع يسار الصف. القرار والأمر الإداري: بدون (committee_signatures = false) --}}
                @if ($type['committee_signatures'] ?? true)
                <div class="committee{{ $isProtocol ? ' sign-space' : '' }}">
                    @foreach (array_reverse($cfg['committee'] ?? []) as $member)
                        <div>
                            <div class="name">{{ $member['sign_name'] }}</div>
                            <div class="role">{{ $member['sign_title'] }}</div>
                        </div>
                    @endforeach
                </div>
                @endif
            @endif

            <div class="signatory{{ $isProtocol || $variant === 'promotion' ? ' sign-space' : '' }}">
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
            @if ($isAllowance)
                <div class="annex-head">
                    جدول مرفق بالأمر الإداري
                    @if ($order->administrative_order_number)
                        المرقم ({{ $order->administrative_order_number }}) في {{ $fmt($order->administrative_order_date) }}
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
                            <th colspan="2">قبل العلاوة</th>
                            <th colspan="2">بعد العلاوة</th>
                            <th rowspan="2">تاريخ الاستحقاق القديم</th>
                            <th rowspan="2">تاريخ الاستحقاق الحالي</th>
                            <th colspan="2">كتب الشكر</th>
                            <th rowspan="2" style="width: 80px;">الملاحظات</th>
                        </tr>
                        <tr>
                            <th>الدرجة / المرحلة</th>
                            <th>الراتب الاسمي</th>
                            <th>الدرجة / المرحلة</th>
                            <th>الراتب الاسمي</th>
                            <th>عدد الكتب</th>
                            <th>العدد والتاريخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($details as $index => $detail)
                            @php $employee = $detail->employee; @endphp
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td class="name">{{ $employee->full_name }}</td>
                                <td>{{ $employee->jobTitle->job_title ?? '-' }}</td>
                                <td>{{ $employee->get_academic_achievement->academic_achievement ?? '-' }}</td>
                                <td>{{ $detail->from_job_grade }} / {{ $detail->from_career_stage }}</td>
                                <td>{{ number_format($detail->old_salary, 0) }}</td>
                                <td>{{ $detail->to_job_grade }} / {{ $detail->to_career_stage }}</td>
                                <td>{{ number_format($detail->new_salary, 0) }}</td>
                                {{-- القديم = دخول المرحلة الحالية (العلاوة السابقة)، الحالي = تاريخ هذي العلاوة --}}
                                <td>{{ $fmt($previousDates[$detail->id] ?? null) }}</td>
                                <td>{{ $fmt($detail->eligibility_date) }}</td>
                                @php $detailLetters = $letters[$detail->id] ?? []; @endphp
                                <td>{{ count($detailLetters) ?: '-' }}</td>
                                <td class="letters">
                                    @forelse ($detailLetters as $letter)
                                        <div>{{ $letter['number'] }} في {{ $fmt($letter['date']) }}</div>
                                    @empty
                                        -
                                    @endforelse
                                </td>
                                <td>{{ $detail->notes }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                {{-- جدول الترفيع مثل الورد: بدون عنوان، "بجانب الحذف" = قبل الترفيع، "بجانب الاحداث" = بعده --}}
                <table>
                    <thead>
                        <tr>
                            <th rowspan="2" style="width: 30px;">ت</th>
                            <th rowspan="2">الاسم الثلاثي</th>
                            <th rowspan="2">التحصيل الدراسي</th>
                            <th rowspan="2">تاريخ استحقاق الترفيع</th>
                            <th colspan="2">الدرجة والعنوان الوظيفي بجانب الحذف</th>
                            <th colspan="2">الدرجة والعنوان الوظيفي بجانب الاحداث</th>
                            <th rowspan="2">الراتب الاسمي</th>
                            <th rowspan="2">كتب الشكر</th>
                            <th rowspan="2">الدورات</th>
                        </tr>
                        <tr>
                            <th>العنوان الوظيفي</th>
                            <th>الدرجة</th>
                            <th>العنوان الوظيفي</th>
                            <th>الدرجة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($details as $index => $detail)
                            @php
                                $employee = $detail->employee;
                                $detailLetters = $letters[$detail->id] ?? [];
                            @endphp
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td class="name">{{ $employee->full_name }}</td>
                                <td>{{ $employee->get_academic_achievement->academic_achievement ?? '-' }}</td>
                                <td>{{ $fmt($detail->eligibility_date) }}</td>
                                <td>{{ $titles[$detail->id]['from'] ?? '-' }}</td>
                                <td>{{ $detail->from_job_grade }}</td>
                                <td>{{ $titles[$detail->id]['to'] ?? '-' }}</td>
                                <td>{{ $detail->to_job_grade }}</td>
                                <td>{{ number_format($detail->new_salary, 0) }}</td>
                                <td class="letters wrap">
                                    @forelse ($detailLetters as $letter)
                                        ({{ $letter['number'] }} في {{ $letter['date'] ? \Carbon\Carbon::parse($letter['date'])->format('j/n/Y') : '' }})
                                    @empty
                                        -
                                    @endforelse
                                </td>
                                {{-- رمز الدورة، فارغ للعنوان التدريسي --}}
                                <td>{{ $courses[$detail->id] ?? '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <div class="print-meta">
                {{ $isProtocol ? 'محضر ' : '' }}{{ $order->title }} | طُبعت في {{ now()->format('Y/m/d H:i') }}
            </div>
        </div>

        @include('hr.partials.order_print_digits')
    </body>

</html>
