{{--
    طباعة الأمر الإداري بشكليات الورد المعتمدة، حسب $variant:
    - allowance: "امر علاوة 2026.docx" (أمر إداري م/ العلاوات السنوية)
    - promotion: "امر ترفيع.docx" (الأمر الإداري للترفيع: م/ محضر ترقية وترفيع + تواقيع اللجنة)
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
    $preamble = strtr(e($type['preamble']), [':year' => $year, ':members' => e($members), ':range' => $range, ':protocol' => $protocolRef]);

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
        <style>
            /* هامش 7mm حتى الطابعة (اللي ما تطبع لحافة الورقة) ما تدفع الصفحة لورقة ثانية فارغة */
            @page cover {
                size: A4 portrait;
                margin: 7mm;
            }

            @page annex {
                size: A4 landscape;
                margin: 1.2cm 1.2cm 1.4cm;
            }

            * {
                box-sizing: border-box;
            }

            html {
                background: #ddd;
            }

            body {
                margin: 0;
                font-family: 'Simplified Arabic', 'Traditional Arabic', 'Times New Roman', serif;
                direction: rtl;
                color: #000;
                background: #ddd;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .sheet {
                background: #fff;
                margin: 20px auto;
                box-shadow: 0 0 8px rgba(0, 0, 0, .25);
            }

            /* ===== صفحة الأمر (عمودية) ===== */
            .cover {
                page: cover;
                position: relative;
                width: 196mm;
                height: 281mm;
                overflow: hidden;
                padding: 0.75cm 0.85cm 0.5cm;
                break-after: page;
                display: flex;
                flex-direction: column;
            }

            /* إطار الصفحة: خط رفيع-سميك-رفيع */
            .cover .frame {
                position: absolute;
                inset: 0.15cm;
                border: 5px double #000;
                outline: 1px solid #000;
                outline-offset: 3px;
                pointer-events: none;
            }

            .cover .watermark {
                position: absolute;
                top: 50%;
                left: 50%;
                width: 12.5cm;
                transform: translate(-50%, -42%);
                opacity: .13;
                pointer-events: none;
            }

            .cover>*:not(.frame):not(.watermark) {
                position: relative;
            }

            .letterhead {
                display: grid;
                grid-template-columns: 1fr 4.6cm 1fr;
                align-items: end;
                font-family: 'PT Bold Heading', 'Arial', sans-serif;
                font-weight: bold;
            }

            .letterhead .side {
                align-self: stretch;
                display: flex;
                flex-direction: column;
                /* الخط الرمادي (7px) وتحته خط أسود (1px) كخلفيات: box-shadow كان يطلع خط رفيع عمودي بحافة العمود بالطباعة */
                padding-bottom: 16px;
                background:
                    linear-gradient(#777, #777) left 0 bottom 1px / 100% 7px no-repeat,
                    linear-gradient(#000, #000) left 0 bottom 0 / 100% 1px no-repeat;
            }

            /* "وزارة التربية" بالوسط وتحتها الشعار بالوسط، والشعار يملأ المسافة لحد الخط */
            .letterhead .ministry {
                align-items: center;
                text-align: center;
                font-size: 23px;
                line-height: 1.4;
            }

            .letterhead .ministry img {
                width: 3.7cm;
                margin: auto 0;
                padding-top: 6px;
            }

            .letterhead .center {
                text-align: center;
                font-size: 12px;
                line-height: 1.5;
            }

            .letterhead .center .basmala {
                font-family: 'Diwani Bent', 'Traditional Arabic', serif;
                font-size: 13px;
            }

            .letterhead .center img {
                display: block;
                width: 3.6cm;
                margin: 2px auto 0;
            }

            .letterhead .org {
                font-size: 18px;
                line-height: 1.8;
            }

            .letterhead .org .lines {
                text-align: center;
                font-size: 21px;
                line-height: 1.7;
                margin-bottom: 4px;
            }

            .letterhead .org .division {
                font-size: 15px;
                white-space: nowrap;
                margin-bottom: 2px;
            }

            .letterhead .org .ref {
                display: grid;
                grid-template-columns: auto 1fr;
                column-gap: 8px;
            }

            .letterhead .org .ref-value {
                text-align: center;
                font-family: 'Simplified Arabic', serif;
            }

            /* literacy-logo.jpg بحافته اليسرى والعليا خط رفيع: نقص الحواف حتى ما يطلع جنب الشعار */
            .letterhead img,
            .cover .watermark {
                clip-path: inset(4px);
            }

            .title {
                text-align: center;
                font-size: 18pt;
                font-weight: bold;
                line-height: 1.35;
                margin: 26px 0 18px;
            }


            .preamble {
                font-size: 14pt;
                line-height: 2;
                text-align: justify;
                text-indent: 2em;
                margin: 0 0.25cm;
            }

            .attachments {
                margin: 34px 0 0;
                font-size: 14pt;
            }

            .attachments .label {
                font-size: 16pt;
                font-weight: bold;
            }

            .attachments b {
                font-weight: bold;
            }

            .signatory {
                align-self: flex-end;
                min-width: 7cm;
                margin: 60px 0 0 1.2cm;
                text-align: center;
                font-size: 16pt;
                font-weight: bold;
                line-height: 1.35;
            }

            .signatory .name {
                font-size: 18pt;
            }

            /* المسمى بسطر واحد (مثل "نائب رئيس مجلس محو الامية") والمربع يتوسع له */
            .signatory .sign-title {
                white-space: nowrap;
            }

            .copies {
                margin-top: auto;
                font-family: 'Arial', sans-serif;
                font-size: 10pt;
                line-height: 1.45;
            }

            .copies .label {
                font-weight: bold;
                text-decoration: underline;
            }

            .copies ul {
                margin: 0;
                padding-right: 22px;
                list-style: '❖ ';
            }

            .cover.no-frame .frame {
                display: none;
            }

            .preamble b {
                font-weight: bold;
            }

            .attachments.inline .label {
                display: inline;
                font-size: 14pt;
            }

            /* لجنة الترقية والترفيع: 4 تواقيع بصف واحد */
            .committee {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 10px;
                margin: 44px 0 0;
                text-align: center;
                line-height: 1.35;
            }

            .committee .name {
                font-size: 14pt;
                font-weight: bold;
            }

            .committee .role {
                font-size: 12pt;
            }

            td.letters.wrap {
                white-space: normal;
                text-align: right;
            }

            /* ===== الجدول المرفق (عرضي) ===== */
            .annex {
                page: annex;
                width: 297mm;
                padding: 1.2cm;
            }

            .annex-head {
                text-align: center;
                font-weight: bold;
                font-size: 15px;
                line-height: 1.7;
                margin-bottom: 8px;
            }

            table {
                width: 100%;
                border-collapse: collapse;
            }

            thead {
                display: table-header-group;
            }

            tr {
                page-break-inside: avoid;
            }

            th,
            td {
                border: 1px solid #000;
                padding: 3px 5px;
                text-align: center;
                vertical-align: middle;
                font-size: 13px;
                line-height: 1.4;
            }

            th {
                background: #e6e6e6;
                font-weight: bold;
            }

            td.name {
                text-align: right;
                white-space: nowrap;
            }

            td.letters {
                white-space: nowrap;
                font-size: 12px;
            }






            .print-meta {
                margin-top: 14px;
                font-size: 10px;
                color: #555;
                text-align: left;
            }

            /* ===== أزرار الشاشة ===== */
            .toolbar {
                position: fixed;
                top: 16px;
                left: 16px;
                display: flex;
                gap: 8px;
                z-index: 999;
            }

            .toolbar button,
            .toolbar a {
                font-family: inherit;
                font-size: 14px;
                padding: 6px 16px;
                border-radius: 4px;
                border: none;
                cursor: pointer;
                text-decoration: none;
                color: #fff;
                background: #1f5f3f;
            }

            .toolbar a {
                background: #666;
            }

            @media print {

                html,
                body {
                    background: #fff;
                }

                .toolbar {
                    display: none !important;
                }

                .sheet {
                    margin: 0;
                    box-shadow: none;
                }

                .annex {
                    width: auto;
                    padding: 0;
                    break-before: page;
                }
            }
        </style>
    </head>

    <body>
        <div class="toolbar">
            <button type="button" onclick="window.print()">طباعة</button>
            <a href="{{ route('hr.administrative-orders.show', $order->id) }}">رجوع</a>
        </div>

        {{-- ================= صفحة الأمر ================= --}}
        <div class="sheet cover {{ ($type['frame'] ?? true) ? '' : 'no-frame' }}">
            <div class="frame"></div>
            <img class="watermark" src="{{ asset('images/literacy-logo.jpg') }}" alt="">

            <div class="letterhead">
                <div class="side ministry">
                    <div>{{ $cfg['ministry'] }}</div>
                    <img src="{{ asset('images/literacy-logo.jpg') }}" alt="شعار قسم محو الأمية">
                </div>

                <div class="center">
                    <div class="basmala">بسمـــــــــه تعالى</div>
                    <div>جمهورية العراق</div>
                    <img src="{{ asset('images/iraq-emblem.jpg') }}" alt="شعار جمهورية العراق">
                </div>

                <div class="side org">
                    <div class="lines">
                        @foreach ($cfg['org_lines'] as $line)
                            <div>{{ $line }}</div>
                        @endforeach
                    </div>
                    <div class="division">الشعبة: {{ $cfg['division'] }}</div>
                    <div class="ref">
                        <span>العدد:</span>
                        <span class="ref-value">{{ $number }}</span>
                        <span>التاريخ:</span>
                        <span class="ref-value">{!! $dateHtml !!}</span>
                    </div>
                </div>
            </div>

            <div class="title">
                @if ($isAllowance)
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
                {{-- المحضر: المرافقات قبل التواقيع، الأمر: بعد توقيع المدير العام (مثل الورد) --}}
                @if ($isProtocol)
                    {!! $attachmentsHtml !!}
                @endif

                {{-- تواقيع اللجنة: أول عضو بالديباجة (مدير القسم) يطلع يسار الصف. القرار: بدون (committee_signatures = false) --}}
                @if ($type['committee_signatures'] ?? true)
                <div class="committee">
                    @foreach (array_reverse($cfg['committee'] ?? []) as $member)
                        <div>
                            <div class="name">{{ $member['sign_name'] }}</div>
                            <div class="role">{{ $member['sign_title'] }}</div>
                        </div>
                    @endforeach
                </div>
                @endif
            @endif

            <div class="signatory">
                <div class="name">{{ $cfg['signatory']['name'] }}</div>
                <div class="sign-title">{{ $cfg['signatory']['title'] }}</div>
                <div>{!! $dateHtml !!}</div>
            </div>

            @if (!$isAllowance && !$isProtocol)
                {!! $attachmentsHtml !!}
            @endif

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

        <script>
            // الأرقام والتواريخ بالأرقام العربية (٠١٢٣...) مثل الشكلية الورقية
            (function() {
                const digits = '٠١٢٣٤٥٦٧٨٩';
                const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
                let node;
                while ((node = walker.nextNode())) {
                    if (node.parentElement.closest('.toolbar, script, style')) continue;
                    if (/[0-9]/.test(node.nodeValue)) {
                        node.nodeValue = node.nodeValue.replace(/[0-9]/g, d => digits[d]);
                    }
                }
            })();
        </script>
    </body>

</html>
