<!DOCTYPE html>
<html lang="ar" dir="rtl">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>تقرير موظف - {{ $employee->full_name }}</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                direction: rtl;
                padding: 20px;
                line-height: 1.6;
            }

            .header {
                text-align: center;
                border-bottom: 3px solid #333;
                padding-bottom: 20px;
                margin-bottom: 30px;
            }

            .header h1 {
                font-size: 24px;
                margin-bottom: 10px;
            }

            .header p {
                color: #666;
            }

            .section {
                margin-bottom: 30px;
                page-break-inside: avoid;
            }

            .section-title {
                background: #f0f0f0;
                padding: 10px;
                font-weight: bold;
                font-size: 18px;
                border-right: 4px solid #333;
                margin-bottom: 15px;
            }

            .info-grid {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
                margin-bottom: 15px;
            }

            .info-item {
                padding: 10px;
                border: 1px solid #ddd;
            }

            .info-item .label {
                font-weight: bold;
                color: #555;
                font-size: 12px;
                margin-bottom: 5px;
            }

            .info-item .value {
                font-size: 14px;
                color: #000;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 10px;
            }

            table th,
            table td {
                border: 1px solid #ddd;
                padding: 8px;
                text-align: right;
            }

            table th {
                background: #f5f5f5;
                font-weight: bold;
            }

            .calculation-box {
                background: #f9f9f9;
                border: 1px solid #ddd;
                padding: 15px;
                margin-top: 10px;
            }

            .calculation-box .formula {
                background: #fff;
                padding: 10px;
                border-right: 3px solid #007bff;
                margin-top: 10px;
                font-family: monospace;
            }

            .status-badge {
                display: inline-block;
                padding: 5px 10px;
                border-radius: 3px;
                font-size: 12px;
                font-weight: bold;
            }

            .status-eligible {
                background: #d4edda;
                color: #155724;
            }

            .status-not-eligible {
                background: #f8d7da;
                color: #721c24;
            }

            .footer {
                margin-top: 50px;
                text-align: center;
                font-size: 12px;
                color: #666;
                border-top: 1px solid #ddd;
                padding-top: 20px;
            }

            @media print {
                .no-print {
                    display: none;
                }

                body {
                    padding: 0;
                }

                .section {
                    page-break-inside: avoid;
                }
            }
        </style>
    </head>

    <body>

        <!-- زر الطباعة -->
        <div class="no-print" style="text-align: left; margin-bottom: 20px;">
            <button onclick="window.print()"
                style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">
                طباعة التقرير
            </button>
        </div>

        <!-- الترويسة -->
        <div class="header">
            <h1>تقرير موظف</h1>
            <p>تاريخ الإصدار: {{ now()->format('Y-m-d H:i') }}</p>
        </div>

        <!-- المعلومات الأساسية -->
        <div class="section">
            <div class="section-title">المعلومات الأساسية</div>
            <div class="info-grid">
                <div class="info-item">
                    <div class="label">الاسم الكامل</div>
                    <div class="value">{{ $employee->full_name }}</div>
                </div>
                <div class="info-item">
                    <div class="label">الرقم الوظيفي</div>
                    <div class="value">{{ $employee->job_number }}</div>
                </div>
                <div class="info-item">
                    <div class="label">المسمى الوظيفي</div>
                    <div class="value">{{ $employee->get_job_title?->job_title ?? 'غير محدد' }}</div>
                </div>
                <div class="info-item">
                    <div class="label">الدائرة/المنشأة</div>
                    <div class="value">{{ $employee->get_facility?->facility_name ?? 'غير محدد' }}</div>
                </div>
                <div class="info-item">
                    <div class="label">الدرجة الحالية</div>
                    <div class="value">{{ $employee->get_job_grade?->job_grade ?? 'غير محدد' }}</div>
                </div>
                <div class="info-item">
                    <div class="label">المرحلة الحالية</div>
                    <div class="value">{{ $employee->get_career_stage?->career_stage ?? 'غير محدد' }}</div>
                </div>
                <div class="info-item">
                    <div class="label">الشهادة الأكاديمية</div>
                    <div class="value">{{ $employee->get_academic_achievement?->name ?? 'غير محدد' }}</div>
                </div>
                <div class="info-item">
                    <div class="label">تاريخ التعيين</div>
                    <div class="value">{{ $employee->hiring_date ?? 'غير محدد' }}</div>
                </div>
            </div>
        </div>

        <!-- حالة الاستحقاق -->
        <div class="section">
            <div class="section-title">حالة الاستحقاق</div>
            <div class="info-grid">
                <div class="info-item">
                    <div class="label">استحقاق العلاوة</div>
                    <div class="value">
                        @if(isset($allowanceDetails['has_missing_data']) && $allowanceDetails['has_missing_data'])
                            <span class="status-badge" style="background: #fff3cd; color: #856404;">بيانات ناقصة</span>
                            <div style="margin-top: 5px; font-size: 12px; color: #856404;">
                                يرجى إكمال البيانات المطلوبة
                            </div>
                        @elseif (isset($allowanceDetails['next_allowance_date']) && \Carbon\Carbon::parse($allowanceDetails['next_allowance_date'])->lte(now()))
                            <span class="status-badge status-eligible">مستحق</span>
                            <div style="margin-top: 5px; font-size: 12px;">
                                التاريخ: {{ $allowanceDetails['next_allowance_date'] ?? 'غير محدد' }}
                            </div>
                        @else
                            <span class="status-badge status-not-eligible">غير مستحق</span>
                            <div style="margin-top: 5px; font-size: 12px;">
                                التاريخ: {{ $allowanceDetails['next_allowance_date'] ?? 'غير محدد' }}
                            </div>
                        @endif
                    </div>
                </div>
                <div class="info-item">
                    <div class="label">استحقاق الترفيع</div>
                    <div class="value">
                        @if(isset($promotionDetails['has_missing_data']) && $promotionDetails['has_missing_data'])
                            <span class="status-badge" style="background: #fff3cd; color: #856404;">بيانات ناقصة</span>
                            <div style="margin-top: 5px; font-size: 12px; color: #856404;">
                                يرجى إكمال البيانات المطلوبة
                            </div>
                        @elseif (isset($promotionDetails['next_promotion_date']) && \Carbon\Carbon::parse($promotionDetails['next_promotion_date'])->lte(now()))
                            <span class="status-badge status-eligible">مستحق</span>
                            <div style="margin-top: 5px; font-size: 12px;">
                                التاريخ: {{ $promotionDetails['next_promotion_date'] ?? 'غير محدد' }}
                            </div>
                        @else
                            <span class="status-badge status-not-eligible">غير مستحق</span>
                            <div style="margin-top: 5px; font-size: 12px;">
                                التاريخ: {{ $promotionDetails['next_promotion_date'] ?? 'غير محدد' }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- تفاصيل حساب العلاوة -->
        <div class="section">
            <div class="section-title">تفاصيل حساب العلاوة</div>
            <div class="calculation-box">
                <table>
                    <tr>
                        <td>المدة الأساسية</td>
                        <td>{{ $allowanceDetails['base_months'] ?? 0 }} شهر</td>
                    </tr>
                    <tr>
                        <td>القدم (كتب الشكر)</td>
                        <td style="color: green;">-{{ $allowanceDetails['advancement_months'] ?? 0 }} شهر</td>
                    </tr>
                    <tr>
                        <td>التأخير (عقوبات)</td>
                        <td style="color: red;">+{{ $allowanceDetails['delay_months'] ?? 0 }} شهر</td>
                    </tr>
                    <tr style="font-weight: bold;">
                        <td>الإجمالي</td>
                        <td>{{ $allowanceDetails['total_required_months'] ?? 0 }} شهر</td>
                    </tr>
                </table>
                <div class="formula">
                    <strong>المعادلة:</strong> {{ $allowanceDetails['calculation_formula'] ?? '-' }}
                </div>
                <div style="margin-top: 10px; font-size: 12px;">
                    <strong>مصدر التاريخ:</strong> {{ $allowanceDetails['start_date_source'] ?? '-' }}
                </div>
            </div>
        </div>

        <!-- تفاصيل حساب الترفيع -->
        <div class="section">
            <div class="section-title">تفاصيل حساب الترفيع</div>
            <div class="calculation-box">
                <table>
                    <tr>
                        <td>المدة المطلوبة</td>
                        <td>{{ $promotionDetails['required_base_months'] ?? 0 }} شهر</td>
                    </tr>
                    <tr>
                        <td>القدم (كتب الشكر)</td>
                        <td style="color: green;">-{{ $promotionDetails['appreciation_credit_months'] ?? 0 }} شهر</td>
                    </tr>
                    <tr>
                        <td>التأخير (عقوبات)</td>
                        <td style="color: red;">+{{ $promotionDetails['penalty_delay_months'] ?? 0 }} شهر</td>
                    </tr>
                    <tr style="font-weight: bold;">
                        <td>الإجمالي</td>
                        <td>{{ $promotionDetails['total_required_months'] ?? 0 }} شهر</td>
                    </tr>
                </table>
                <div class="formula">
                    <strong>المعادلة:</strong> {{ $promotionDetails['calculation_formula'] ?? '-' }}
                </div>
                <div style="margin-top: 10px; font-size: 12px;">
                    <strong>مصدر التاريخ:</strong> {{ $promotionDetails['grade_start_date_source'] ?? '-' }}
                </div>
            </div>
        </div>

        <!-- سجل العلاوات -->
        @if ($allowanceHistory->count() > 0)
            <div class="section">
                <div class="section-title">سجل العلاوات</div>
                <table>
                    <thead>
                        <tr>
                            <th>التاريخ</th>
                            <th>من مرحلة</th>
                            <th>إلى مرحلة</th>
                            <th>الراتب القديم</th>
                            <th>الراتب الجديد</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($allowanceHistory as $record)
                            <tr>
                                <td>{{ $record->allowance_date }}</td>
                                <td>{{ $record->from_career_stage }}</td>
                                <td>{{ $record->to_career_stage }}</td>
                                <td>{{ number_format($record->old_salary) }}</td>
                                <td>{{ number_format($record->new_salary) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <!-- سجل الترفيعات -->
        @if ($promotionHistory->count() > 0)
            <div class="section">
                <div class="section-title">سجل الترفيعات</div>
                <table>
                    <thead>
                        <tr>
                            <th>التاريخ</th>
                            <th>من درجة</th>
                            <th>إلى درجة</th>
                            <th>رقم الأمر</th>
                            <th>الراتب الجديد</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($promotionHistory as $record)
                            <tr>
                                <td>{{ $record->promotion_date }}</td>
                                <td>{{ $record->from_job_grade }}</td>
                                <td>{{ $record->to_job_grade }}</td>
                                <td>{{ $record->order_number ?? '-' }}</td>
                                <td>{{ number_format($record->new_salary) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <!-- سجل التسريعات -->
        @if (isset($accelerationSteps) && $accelerationSteps['has_acceleration'] && count($accelerationSteps['accelerations']) > 0)
            <div class="section">
                <div class="section-title">سجل التسريعات (القرار 103)</div>
                <table>
                    <thead>
                        <tr>
                            <th>رقم الخطوة</th>
                            <th>تاريخ الاستحقاق</th>
                            <th>من درجة</th>
                            <th>إلى درجة</th>
                            <th>الدورة التدريبية</th>
                            <th>الحالة</th>
                            <th>تاريخ التنفيذ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($accelerationSteps['accelerations'] as $record)
                            @php
                                $statusText = match($record->status) {
                                    'executed' => 'تم التنفيذ',
                                    'eligible' => 'مستحق',
                                    'pending' => 'قيد الانتظار',
                                    'cancelled' => 'ملغي',
                                    default => 'غير معروف'
                                };
                                $trainingText = $record->training_course_completed ? '✓ مكتملة' : '✗ غير مكتملة';
                            @endphp
                            <tr>
                                <td>الخطوة {{ $record->acceleration_step }}</td>
                                <td>{{ \Carbon\Carbon::parse($record->eligibility_date)->format('Y-m-d') }}</td>
                                <td>{{ $record->from_job_grade }}</td>
                                <td>{{ $record->to_job_grade }}</td>
                                <td>{{ $trainingText }}</td>
                                <td>{{ $statusText }}</td>
                                <td>{{ $record->execution_date ? \Carbon\Carbon::parse($record->execution_date)->format('Y-m-d') : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <!-- كتب الشكر -->
        @if (count($appreciationLetters) > 0)
            <div class="section">
                <div class="section-title">كتب الشكر ({{ count($appreciationLetters) }} كتاب)</div>
                <table>
                    <thead>
                        <tr>
                            <th>العنوان</th>
                            <th>رقم الكتاب</th>
                            <th>التاريخ</th>
                            <th>السنة</th>
                            <th>النوع</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($appreciationLetters as $letter)
                            <tr>
                                <td>{{ $letter['title'] }}</td>
                                <td>{{ $letter['letter_number'] }}</td>
                                <td>{{ $letter['letter_date'] }}</td>
                                <td>{{ $letter['year'] }}</td>
                                <td>{{ $letter['type'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <!-- العقوبات -->
        @if ($penalties->count() > 0)
            <div class="section">
                <div class="section-title">العقوبات ({{ $penalties->count() }} عقوبة)</div>
                <table>
                    <thead>
                        <tr>
                            <th>النوع</th>
                            <th>التاريخ</th>
                            <th>التأخير</th>
                            <th>الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($penalties as $penalty)
                            <tr>
                                <td>{{ $penalty->penaltyType?->name ?? 'عقوبة' }}</td>
                                <td>{{ $penalty->penalty_date }}</td>
                                <td>{{ $penalty->delay_months }} شهر</td>
                                <td>{{ $penalty->is_cancelled ? 'ملغاة' : 'نافذة' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <!-- التذييل -->
        <div class="footer">
            <p>تم إنشاء هذا التقرير بواسطة نظام إدارة الموارد البشرية</p>
            <p>{{ now()->format('Y-m-d H:i:s') }}</p>
        </div>

    </body>

</html>
