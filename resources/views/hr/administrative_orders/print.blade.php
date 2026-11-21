@php
    $print = config('hr.print');
    $isAllowance = $order->order_type === 'allowance';
    $isIssued = (bool) $order->administrative_order_number;
    $fmt = fn ($date) => $date ? \Carbon\Carbon::parse($date)->format('Y/m/d') : '';
    $subject = $isAllowance ? 'العلاوة السنوية' : 'الترفيع';
@endphp
<!DOCTYPE html>
<html dir="rtl" lang="ar">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ $order->title }}</title>
        @include('hr.partials.print_styles')
    </head>

    <body>
        <div class="toolbar">
            <button type="button" onclick="window.print()">طباعة</button>
            <a href="{{ route('hr.administrative-orders.show', $order->id) }}">رجوع</a>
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
                    <span class="value">{{ $order->administrative_order_number }}</span>
                </div>
                <div>
                    <span class="label">التاريخ:</span>
                    <span class="value">{{ $fmt($order->administrative_order_date) }}</span>
                </div>
            </div>
        </div>

        {{-- ===== نوع الوثيقة والموضوع ===== --}}
        <div class="doc-kind">
            {{ $isIssued ? 'أمر إداري' : 'قائمة بأسماء المستحقين' }}
            @unless ($isIssued)
                <span class="draft-badge">غير نافذة: لم يصدر الأمر بعد</span>
            @endunless
        </div>

        <div class="subject">م/ <span>{{ $subject }}</span></div>

        <p class="preamble">
            استناداً إلى أحكام قانون رواتب موظفي الدولة والقطاع العام رقم (22) لسنة 2008 المعدَّل،
            @if (!$isAllowance && $order->protocol_number)
                وإلى محضر لجنة الترفيعات المرقَّم ({{ $order->protocol_number }}) في {{ $fmt($order->protocol_date) }}،
            @endif
            @if (!$isAllowance && $order->decision_number)
                والقرار المرقَّم ({{ $order->decision_number }}) في {{ $fmt($order->decision_date) }}،
            @endif
            وبناءً على الصلاحيات المخوَّلة إلينا،
            @if ($isAllowance)
                تقرَّر منح الموظفين المدرجة أسماؤهم في الجدول أدناه العلاوة السنوية المستحقة لكلٍّ منهم
                وفقاً للمرحلة والراتب الاسمي المؤشَّرين إزاء اسمه،
            @else
                تقرَّر ترفيع الموظفين المدرجة أسماؤهم في الجدول أدناه إلى الدرجة الوظيفية
                والراتب الاسمي المؤشَّرين إزاء اسم كلٍّ منهم،
            @endif
            اعتباراً من تاريخ الاستحقاق المثبَّت في الجدول.
        </p>

        {{-- ===== الجدول ===== --}}
        <table>
            <thead>
                <tr>
                    <th rowspan="2" style="width: 28px;">ت</th>
                    <th rowspan="2">الاسم</th>
                    <th rowspan="2">العنوان الوظيفي</th>
                    <th rowspan="2">التحصيل الدراسي</th>
                    <th colspan="2">قبل {{ $isAllowance ? 'العلاوة' : 'الترفيع' }}</th>
                    <th colspan="2">بعد {{ $isAllowance ? 'العلاوة' : 'الترفيع' }}</th>
                    <th rowspan="2">تاريخ الاستحقاق</th>
                    <th rowspan="2" style="width: 70px;">الملاحظات</th>
                </tr>
                <tr>
                    <th>الدرجة / المرحلة</th>
                    <th>الراتب الاسمي</th>
                    <th>الدرجة / المرحلة</th>
                    <th>الراتب الاسمي</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->details as $index => $detail)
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
                        <td>{{ $fmt($detail->eligibility_date) }}</td>
                        <td>{{ $detail->notes }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="count-line">
            عدد الموظفين المشمولين: ({{ $order->details->count() }}) موظفاً فقط.
        </div>

        {{-- ===== التواقيع ===== --}}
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

        {{-- ===== صورة منه إلى ===== --}}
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
            {{ $order->title }} | طُبعت في {{ now()->format('Y/m/d H:i') }}
        </div>
    </body>

</html>
