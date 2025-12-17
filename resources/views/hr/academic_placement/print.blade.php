<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@if($order->placement_type === 'higher_only')لجنة الشهادات العليا@elseلجنة الشهادات الأولية@endif - {{ $order->administrative_order_number ?? 'بدون رقم' }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            direction: rtl;
            text-align: right;
            padding: 20px;
            font-size: 12px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #333;
            padding-bottom: 20px;
        }

        .header h1 {
            font-size: 24px;
            margin-bottom: 10px;
            color: #2c3e50;
        }

        .header h2 {
            font-size: 18px;
            color: #7c3aed;
            margin-bottom: 5px;
        }

        .order-info {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #ddd;
        }

        .order-info h3 {
            font-size: 16px;
            margin-bottom: 10px;
            color: #2c3e50;
            border-bottom: 2px solid #7c3aed;
            padding-bottom: 5px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-top: 10px;
        }

        .info-item {
            display: flex;
            gap: 5px;
        }

        .info-label {
            font-weight: bold;
            color: #555;
        }

        .info-value {
            color: #000;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 11px;
        }

        table thead {
            background-color: #7c3aed;
            color: white;
        }

        table th,
        table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: center;
        }

        table tbody tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        table tbody tr:hover {
            background-color: #e9ecef;
        }

        .total-row {
            background-color: #e9ecef !important;
            font-weight: bold;
        }

        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #333;
        }

        .signatures {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 40px;
            margin-top: 30px;
        }

        .signature-box {
            text-align: center;
        }

        .signature-line {
            border-top: 1px solid #000;
            margin-top: 60px;
            padding-top: 5px;
            font-weight: bold;
        }

        @media print {
            body {
                padding: 0;
            }

            .no-print {
                display: none;
            }

            @page {
                margin: 15mm;
            }
        }

        .print-button {
            position: fixed;
            top: 20px;
            left: 20px;
            padding: 10px 20px;
            background-color: #7c3aed;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            z-index: 1000;
        }

        .print-button:hover {
            background-color: #6d28d9;
        }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
        }

        .badge-success {
            background-color: #d1fae5;
            color: #065f46;
        }

        .badge-info {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .badge-warning {
            background-color: #fef3c7;
            color: #92400e;
        }
    </style>
</head>

<body>
    {{-- زر الطباعة --}}
    <button onclick="window.print()" class="print-button no-print">
        🖨️ طباعة
    </button>

    {{-- الترويسة --}}
    <div class="header">
        <h1>الجمهورية العراقية</h1>
        <h2>وزارة التربية</h2>
        <h2>مديرية التربية / الرصافة الثالثة</h2>
        @if($order->placement_type === 'higher_only')
            <h2 style="margin-top: 15px; color: #6366f1;">لجنة احتساب الشهادات العليا (ماجستير ودكتوراه)</h2>
        @else
            <h2 style="margin-top: 15px; color: #7c3aed;">لجنة احتساب الشهادات الأولية (بكالوريوس، دبلوم، إعدادية، متوسطة)</h2>
        @endif
    </div>

    {{-- معلومات الأمر --}}
    <div class="order-info">
        <h3>معلومات الأمر</h3>
        <div class="info-grid">
            @if($order->administrative_order_number)
                <div class="info-item">
                    <span class="info-label">رقم الأمر الإداري:</span>
                    <span class="info-value">{{ $order->administrative_order_number }}</span>
                </div>
            @endif

            @if($order->administrative_order_date)
                <div class="info-item">
                    <span class="info-label">تاريخ الأمر الإداري:</span>
                    <span class="info-value">{{ $order->administrative_order_date->format('Y-m-d') }}</span>
                </div>
            @endif

            @if($order->protocol_number)
                <div class="info-item">
                    <span class="info-label">رقم المحضر:</span>
                    <span class="info-value">{{ $order->protocol_number }}</span>
                </div>
            @endif

            @if($order->protocol_date)
                <div class="info-item">
                    <span class="info-label">تاريخ المحضر:</span>
                    <span class="info-value">{{ $order->protocol_date->format('Y-m-d') }}</span>
                </div>
            @endif

            @if($order->decision_number)
                <div class="info-item">
                    <span class="info-label">رقم القرار:</span>
                    <span class="info-value">{{ $order->decision_number }}</span>
                </div>
            @endif

            @if($order->decision_date)
                <div class="info-item">
                    <span class="info-label">تاريخ القرار:</span>
                    <span class="info-value">{{ $order->decision_date->format('Y-m-d') }}</span>
                </div>
            @endif

            <div class="info-item">
                <span class="info-label">نوع الاحتساب:</span>
                <span class="info-value">{{ $order->placement_type === 'all' ? 'جميع الشهادات' : 'الشهادات العليا فقط' }}</span>
            </div>

            <div class="info-item">
                <span class="info-label">عدد الموظفين:</span>
                <span class="info-value">{{ $order->employee_count }} موظف</span>
            </div>

            <div class="info-item">
                <span class="info-label">تاريخ الإنشاء:</span>
                <span class="info-value">{{ $order->created_date->format('Y-m-d') }}</span>
            </div>

            @if($order->execution_date)
                <div class="info-item">
                    <span class="info-label">تاريخ التنفيذ:</span>
                    <span class="info-value">{{ $order->execution_date->format('Y-m-d') }}</span>
                </div>
            @endif

            <div class="info-item">
                <span class="info-label">الحالة:</span>
                <span class="info-value">
                    @if($order->isExecuted())
                        <span class="badge badge-success">منفذ</span>
                    @elseif($order->isIssued())
                        <span class="badge badge-info">صادر</span>
                    @else
                        <span class="badge badge-warning">قيد الإجراء</span>
                    @endif
                </span>
            </div>
        </div>
    </div>

    {{-- جدول الموظفين --}}
    <table>
        <thead>
            <tr>
                <th style="width: 3%;">ت</th>
                <th style="width: 12%;">الاسم الكامل</th>
                <th style="width: 6%;">رقم الموظف</th>
                <th style="width: 10%;">الدائرة</th>
                <th style="width: 5%;">الدرجة القديمة</th>
                <th style="width: 5%;">المرحلة القديمة</th>
                <th style="width: 10%;">العنوان الوظيفي القديم</th>
                <th style="width: 5%;">الدرجة الجديدة</th>
                <th style="width: 5%;">المرحلة الجديدة</th>
                <th style="width: 10%;">العنوان الوظيفي الجديد</th>
                <th style="width: 10%;">الشهادة الجديدة</th>
                <th style="width: 6%;">تاريخ التخرج</th>
                <th style="width: 6%;">الراتب القديم</th>
                <th style="width: 6%;">الراتب الجديد</th>
                <th style="width: 6%;">الزيادة</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalOldSalary = 0;
                $totalNewSalary = 0;
            @endphp

            @foreach($order->details as $index => $detail)
                @php
                    $totalOldSalary += $detail->old_salary;
                    $totalNewSalary += $detail->new_salary;
                @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td style="text-align: right; padding-right: 5px; font-size: 9px;">{{ $detail->employee->full_name }}</td>
                    <td>{{ $detail->employee->job_number }}</td>
                    <td style="text-align: right; padding-right: 5px; font-size: 8px;">
                        {{ $detail->employee->facility->name ?? '-' }}
                    </td>
                    <td>{{ $detail->from_job_grade }}</td>
                    <td>{{ $detail->from_career_stage }}</td>
                    <td style="text-align: right; padding-right: 5px; font-size: 8px;">
                        {{ $detail->fromJobTitle->job_title ?? '-' }}
                    </td>
                    <td style="font-weight: bold; color: #059669;">{{ $detail->to_job_grade }}</td>
                    <td style="font-weight: bold; color: #059669;">{{ $detail->to_career_stage }}</td>
                    <td style="text-align: right; padding-right: 5px; font-size: 8px; font-weight: bold; color: #059669;">
                        {{ $detail->toJobTitle->job_title ?? '-' }}
                    </td>
                    <td style="text-align: right; padding-right: 5px; font-size: 8px;">
                        {{ $detail->academicAchievement->academic_achievement ?? '-' }}
                    </td>
                    <td style="font-size: 9px;">{{ $detail->graduation_date ? $detail->graduation_date->format('Y-m-d') : '-' }}</td>
                    <td>{{ number_format($detail->old_salary, 0) }}</td>
                    <td style="font-weight: bold;">{{ number_format($detail->new_salary, 0) }}</td>
                    <td style="color: #059669; font-weight: bold;">
                        +{{ number_format($detail->new_salary - $detail->old_salary, 0) }}
                    </td>
                </tr>
            @endforeach

            {{-- صف المجموع --}}
            <tr class="total-row">
                <td colspan="12" style="text-align: center;">المجموع الكلي</td>
                <td>{{ number_format($totalOldSalary, 0) }}</td>
                <td>{{ number_format($totalNewSalary, 0) }}</td>
                <td style="color: #059669;">+{{ number_format($totalNewSalary - $totalOldSalary, 0) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- التوقيعات --}}
    <div class="footer">
        <div class="signatures">
            <div class="signature-box">
                <div class="signature-line">رئيس اللجنة</div>
            </div>

            <div class="signature-box">
                <div class="signature-line">مدير الحسابات</div>
            </div>

            <div class="signature-box">
                <div class="signature-line">مدير شؤون الموظفين</div>
            </div>
        </div>

        <div style="text-align: center; margin-top: 40px;">
            <div class="signature-line" style="display: inline-block; width: 200px;">
                المدير العام
            </div>
        </div>

        {{-- تاريخ الطباعة --}}
        <div style="text-align: center; margin-top: 30px; font-size: 10px; color: #666;">
            تاريخ الطباعة: {{ now()->format('Y-m-d H:i') }}
        </div>
    </div>

    <script>
        // طباعة تلقائية عند فتح الصفحة (اختياري)
        // window.onload = function() {
        //     window.print();
        // };
    </script>
</body>

</html>
