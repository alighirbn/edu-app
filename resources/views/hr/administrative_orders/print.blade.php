<!DOCTYPE html>
<html dir="rtl" lang="ar">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ $order->title }}</title>
        <style>
            @page {
                size: A4 landscape;
                margin: 1.5cm;
            }

            body {
                font-family: 'Arial', sans-serif;
                direction: rtl;
                text-align: right;
                line-height: 1.6;
                color: #333;
                font-size: 13px;
            }

            .header {
                text-align: center;
                margin-bottom: 25px;
                border-bottom: 2px solid #000;
                padding-bottom: 10px;
            }

            .header h1 {
                margin: 0;
                font-size: 18px;
                font-weight: bold;
            }

            .header h2 {
                margin: 8px 0;
                font-size: 16px;
            }

            .header h3 {
                margin: 4px 0;
                font-size: 14px;
                font-weight: normal;
            }

            .order-title {
                text-align: center;
                margin: 10px 0 5px 0;
                font-size: 15px;
                font-weight: bold;
                text-decoration: underline;
            }

            .order-info {
                margin: 15px 0 10px 0;
                background: #f5f5f5;
                padding: 12px 15px;
                border-radius: 5px;
                border: 1px solid #ddd;
            }

            .order-info-row {
                display: flex;
                justify-content: space-between;
                margin: 3px 0;
            }

            .order-info-row strong {
                min-width: 150px;
                display: inline-block;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin: 15px 0;
                page-break-inside: auto;
            }

            table th,
            table td {
                border: 1px solid #000;
                padding: 5px 4px;
                text-align: center;
                vertical-align: middle;
            }

            table th {
                background-color: #e0e0e0;
                font-weight: bold;
                font-size: 12px;
            }

            table td {
                font-size: 12px;
            }

            table tr:nth-child(even) td {
                background-color: #f9f9f9;
            }

            table tfoot th {
                background-color: #f0f0f0;
            }

            .footer {
                margin-top: 35px;
                border-top: 1px solid #000;
                padding-top: 15px;
            }

            .signature-section {
                display: flex;
                justify-content: space-between;
                margin-top: 25px;
            }

            .signature-box {
                width: 45%;
                text-align: center;
                font-size: 13px;
            }

            .signature-line {
                border-top: 1px solid #000;
                margin-top: 50px;
                padding-top: 8px;
            }

            .print-date {
                text-align: center;
                margin-top: 15px;
                font-size: 11px;
                color: #666;
            }

            @media print {
                .no-print {
                    display: none !important;
                }

                body {
                    margin: 0;
                    padding: 0;
                }
            }

            .no-print {
                position: fixed;
                top: 20px;
                left: 20px;
                background: #4CAF50;
                color: white;
                padding: 8px 18px;
                border-radius: 5px;
                cursor: pointer;
                border: none;
                font-size: 14px;
                box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
                z-index: 999;
            }

            .no-print:hover {
                background: #45a049;
            }
        </style>
    </head>

    <body>
        <button class="no-print" onclick="window.print()">طباعة</button>

        <div class="header">
            <h1>الجمهورية العراقية</h1>
            <h1>وزارة التربية</h1>
            {{-- تقدر تضيف هنا اسم المديرية / القسم إذا حاب --}}
            {{-- <h3>المديرية العامة لتربية ....</h3> --}}
        </div>

        <div class="order-title">
            {{ $order->title }}
        </div>

        <div style="text-align: center; font-size: 14px; margin-bottom: 10px;">
            {{ $order->order_type === 'allowance' ? 'قائمة بأسماء المستحقين للعلاوة' : 'قائمة بأسماء المستحقين للترفيع' }}
        </div>

        <div class="order-info">
            @if ($order->order_number)
                <div class="order-info-row">
                    <strong>رقم الأمر:</strong>
                    <span>{{ $order->order_number }}</span>
                </div>
            @endif

            @if ($order->order_date)
                <div class="order-info-row">
                    <strong>تاريخ الأمر:</strong>
                    <span>{{ $order->order_date->format('Y-m-d') }}</span>
                </div>
            @endif

            <div class="order-info-row">
                <strong>تاريخ إنشاء القائمة:</strong>
                <span>{{ $order->created_date->format('Y-m-d') }}</span>
            </div>

            <div class="order-info-row">
                <strong>عدد الموظفين:</strong>
                <span>{{ $order->details->count() }} موظف</span>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ت</th>
                    <th>الاسم الكامل</th>
                    <th>رقم الموظف</th>
                    <th>الدائرة</th>
                    <th>الدرجة الحالية</th>
                    <th>المرحلة الحالية</th>
                    @if ($order->order_type === 'allowance')
                        <th>المرحلة الجديدة</th>
                    @else
                        <th>الدرجة الجديدة</th>
                    @endif
                    <th>الراتب القديم</th>
                    <th>الراتب الجديد</th>
                    <th>الفرق</th>
                    <th>تاريخ الاستحقاق</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->details as $index => $detail)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $detail->employee->full_name }}</td>
                        <td>{{ $detail->employee->job_number }}</td>
                        <td>{{ $detail->employee->facility->name ?? '-' }}</td>
                        <td>{{ $detail->employee->jobGrade->name ?? $detail->from_job_grade }}</td>
                        <td>{{ $detail->from_career_stage }}</td>

                        @if ($order->order_type === 'allowance')
                            <td>{{ $detail->to_career_stage }}</td>
                        @else
                            <td>{{ $detail->to_job_grade }}</td>
                        @endif

                        <td>{{ number_format($detail->old_salary, 0) }}</td>
                        <td>{{ number_format($detail->new_salary, 0) }}</td>
                        <td>{{ number_format($detail->salary_difference, 0) }}</td>
                        <td>{{ $detail->eligibility_date ? $detail->eligibility_date->format('Y-m-d') : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="7">المجموع</th>
                    <th>{{ number_format($order->details->sum('old_salary'), 0) }}</th>
                    <th>{{ number_format($order->details->sum('new_salary'), 0) }}</th>
                    <th>{{ number_format($order->details->sum('salary_difference'), 0) }}</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>

        <div class="footer">
            <div class="signature-section">
                <div class="signature-box">
                    <div>المُعِد</div>
                    <div class="signature-line">
                        {{ $order->creator->name ?? '' }}
                    </div>
                </div>

                <div class="signature-box">
                    <div>المدير</div>
                    <div class="signature-line">
                        التوقيع
                    </div>
                </div>
            </div>
        </div>

        <div class="print-date">
            طُبعت في: {{ now()->format('Y-m-d H:i') }}
        </div>
    </body>

</html>
