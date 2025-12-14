<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ملخص الرواتب</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background-color: #f5f5f5;
        }

        .container {
            max-width: 100%;
            margin: 0 auto;
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .print-button {
            background-color: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            margin-bottom: 20px;
        }

        .print-button:hover {
            background-color: #45a049;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
            table-layout: auto;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 4px 8px;
            text-align: center;
        }

        th {
            background-color: #f3f4f6;
            font-weight: bold;
        }

        td {
            padding: 2px 4px;
        }

        .text-right {
            text-align: right;
        }

        .font-bold {
            font-weight: bold;
        }

        .rotate-header {
            writing-mode: vertical-rl;
            text-orientation: mixed;
            white-space: nowrap;
            height: 120px;
            vertical-align: bottom;
        }

        @media print {
            @page {
                size: A4 landscape;
                margin: 0.3cm;
            }

            body {
                background-color: white;
                padding: 0;
            }

            .container {
                box-shadow: none;
                padding: 0;
            }

            .print-button {
                display: none;
            }

            table {
                font-size: 7px !important;
            }

            th, td {
                padding: 1px 2px !important;
                white-space: nowrap;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <button class="print-button" onclick="window.print();">{{ __('word.print') }}</button>
        <div class="print-container">

            <table>
                <thead>
                    <tr>
                        {{-- Basic Info --}}
                        <th style="min-width: 100px;">{{ __('word.name') }}</th>
                        <th class="rotate-header">{{ __('word.nominal_salary') }}</th>

                        {{-- Allowances --}}
                        <th class="rotate-header">{{ __('word.Fixed_allowances_amount') }}</th>
                        <th class="rotate-header">{{ __('word.transportation_allowances_amount') }}</th>
                        <th class="rotate-header">{{ __('word.Certificate_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.Position_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.danager_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.electric_shock_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.University_service_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.Scientific_title_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.Marital_Status_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.number_of_children_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.Night_watchman_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.Security_guard_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.driver_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.agricultural_risk_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.currency_difference_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.Debit_increases_1_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.Debit_increases_2_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.Previous_salary_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.Tuition_expenses_allowance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.Trustees_amount') }}</th>

                        {{-- Deductions --}}
                        <th class="rotate-header">{{ __('word.retirement_contributions_amount') }}</th>
                        <th class="rotate-header">{{ __('word.retirement_amount') }}</th>
                        <th class="rotate-header">{{ __('word.tax_deduction_amount') }}</th>
                        <th class="rotate-header">{{ __('word.Social_Welfare_Fund_amount') }}</th>
                        <th class="rotate-header">{{ __('word.Medical_Insurance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.life_insurance_amount') }}</th>
                        <th class="rotate-header">{{ __('word.stamp_fee_amount') }}</th>
                        <th class="rotate-header">{{ __('word.support_fund_amount') }}</th>
                        <th class="rotate-header">{{ __('word.central_Statistical_Organization_amount') }}</th>

                        {{-- Total --}}
                        <th class="rotate-header">{{ __('word.total_salary_amount') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payrolls as $payroll)
                        <tr>
                            {{-- Basic Info --}}
                            <td>{{ $payroll->get_facility->name }}</td>
                            <td class="text-right">{{ number_format($payroll->nominal_salary_total, 0) }}</td>

                            {{-- Allowances --}}
                            <td class="text-right">{{ number_format($payroll->Fixed_allowances_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->transportation_allowances_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->Certificate_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->Position_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->danager_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->electric_shock_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->University_service_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->Scientific_title_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->Marital_Status_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->number_of_children_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->Night_watchman_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->Security_guard_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->driver_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->agricultural_risk_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->currency_difference_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->Debit_increases_1_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->Debit_increases_2_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->Previous_salary_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->Tuition_expenses_allowance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->Trustees_total ?? 0, 0) }}</td>

                            {{-- Deductions --}}
                            <td class="text-right">{{ number_format($payroll->retirement_contributions_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->retirement_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->tax_deduction_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->Social_Welfare_Fund_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->Medical_Insurance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->life_insurance_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->stamp_fee_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->support_fund_total ?? 0, 0) }}</td>
                            <td class="text-right">{{ number_format($payroll->central_Statistical_Organization_total ?? 0, 0) }}</td>

                            {{-- Total --}}
                            <td class="text-right font-bold">{{ number_format($payroll->total_salary_total ?? 0, 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

        </div>
    </div>
</body>
</html>
