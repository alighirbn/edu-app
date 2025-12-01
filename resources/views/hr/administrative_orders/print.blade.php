<!DOCTYPE html>
<html dir="rtl" lang="ar">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ $order->title }}</title>
        <style>
            @page {
                size: A4;
                margin: 2cm;
            }

            body {
                font-family: 'Arial', sans-serif;
                direction: rtl;
                text-align: right;
                line-height: 1.6;
                color: #333;
            }

            .header {
                text-align: center;
                margin-bottom: 30px;
                border-bottom: 3px solid #000;
                padding-bottom: 20px;
            }

            .header h1 {
                margin: 0;
                font-size: 20px;
                font-weight: bold;
            }

            .header h2 {
                margin: 10px 0;
                font-size: 18px;
            }

            .order-info {
                margin: 20px 0;
                background: #f5f5f5;
                padding: 15px;
                border-radius: 5px;
            }

            .order-info-row {
                display: flex;
                justify-content: space-between;
                margin: 5px 0;
            }

            .order-info-row strong {
                width: 150px;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
            }

            table th,
            table td {
                border: 1px solid #000;
                padding: 8px;
                text-align: center;
            }

            table th {
                background-color: #333;
                color: white;
                font-weight: bold;
            }

            table tr:nth-child(even) {
                background-color: #f9f9f9;
            }

            .footer {
                margin-top: 50px;
                border-top: 2px solid #000;
                padding-top: 20px;
            }

            .signature-section {
                display: flex;
                justify-content: space-between;
                margin-top: 30px;
            }

            .signature-box {
                width: 45%;
                text-align: center;
            }

            .signature-line {
                border-top: 1px solid #000;
                margin-top: 60px;
                padding-top: 10px;
            }

            .print-date {
                text-align: center;
                margin-top: 20px;
                font-size: 12px;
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
                padding: 10px 20px;
                border-radius: 5px;
                cursor: pointer;
                border: none;
                font-size: 16px;
                box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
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
            <h2>{{ $order->order_type === 'allowance' ? 'قائمة بأسماء المستحقين للعلاوة' : 'قائمة بأسماء المستحقين للترفيع' }}
            </h2>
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
