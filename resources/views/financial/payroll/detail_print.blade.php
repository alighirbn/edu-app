@php
    $P = \App\Models\Financial\Payroll::class;
    $mailFields = $P::mailAmountFields();
    // كل الأعمدة اللي إلها قيمة بالنتائج
    $columns = array_values(array_filter(
        array_merge($P::allowanceFields(), $P::deductionFields()),
        fn ($f) => (int) $totals->{$f} !== 0
    ));
    $mailSum = fn ($p) => array_sum(array_map(fn ($f) => (int) $p->{$f}, $mailFields));
    $groups = $payrolls->groupBy('facility_id');
    $colCount = 4 + count($columns) + 2;
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>كشف الرواتب {{ $month->label }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, .1); }
        h1 { font-size: 16px; margin-bottom: 4px; }
        .meta { font-size: 12px; color: #555; margin-bottom: 12px; }
        .print-button { background: #2563eb; color: #fff; padding: 8px 18px; border: 0; border-radius: 4px; cursor: pointer; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; font-size: 9px; }
        th, td { border: 1px solid #ccc; padding: 2px 4px; text-align: center; }
        th { background: #f3f4f6; }
        td.name { text-align: right; white-space: nowrap; }
        .rotate { writing-mode: vertical-rl; white-space: nowrap; height: 120px; vertical-align: bottom; }
        tr.group td { background: #e0ecff; font-weight: bold; text-align: right; }
        tr.subtotal td { background: #f3f4f6; font-weight: bold; }
        tr.total td { background: #dbeafe; font-weight: bold; }
        .signatures { display: flex; justify-content: space-around; margin-top: 40px; font-size: 12px; }
        @media print {
            @page { size: A4 landscape; margin: .3cm; }
            body { background: #fff; padding: 0; }
            .container { box-shadow: none; padding: 0; }
            .print-button { display: none; }
            table { font-size: 7px; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>

<body>
    <div class="container">
        <button class="print-button" onclick="window.print()">طباعة</button>
        <h1>كشف الرواتب المفصّل — الشهر {{ $month->label }} — {{ $facility->name ?? 'كل الجهات' }}</h1>
        <div class="meta">المحاسب: {{ $accountant->name }} · عدد الرواتب: {{ number_format($payrolls->count()) }} · تاريخ الطباعة: {{ now()->format('Y-m-d') }}</div>

        <table>
            <thead>
                <tr>
                    <th>ت</th>
                    <th style="min-width:130px">الموظف</th>
                    <th>الرقم الوظيفي</th>
                    <th class="rotate">{{ __('word.nominal_salary_amount') }}</th>
                    @foreach ($columns as $field)
                        <th class="rotate">{{ __('word.' . $field) }}</th>
                    @endforeach
                    <th class="rotate">كتب التنفيذ</th>
                    <th class="rotate">الصافي</th>
                </tr>
            </thead>
            <tbody>
                @php $n = 0; @endphp
                @foreach ($groups as $group)
                    @if (!$facility)
                        <tr class="group"><td colspan="{{ $colCount }}">{{ $group->first()->get_facility->name ?? '—' }} ({{ $group->count() }})</td></tr>
                    @endif
                    @foreach ($group as $payroll)
                        <tr>
                            <td>{{ ++$n }}</td>
                            <td class="name">{{ $payroll->get_employee->full_name ?? '' }}</td>
                            <td>{{ $payroll->get_employee->job_number ?? '' }}</td>
                            <td>{{ number_format($payroll->nominal_salary_amount) }}</td>
                            @foreach ($columns as $field)
                                <td>{{ $payroll->{$field} ? number_format($payroll->{$field}) : '' }}</td>
                            @endforeach
                            <td>{{ $mailSum($payroll) ? number_format($mailSum($payroll)) : '' }}</td>
                            <td><strong>{{ number_format($payroll->total_salary_amount) }}</strong></td>
                        </tr>
                    @endforeach
                    @if (!$facility && $groups->count() > 1)
                        <tr class="subtotal">
                            <td colspan="3">مجموع الجهة</td>
                            <td>{{ number_format($group->sum('nominal_salary_amount')) }}</td>
                            @foreach ($columns as $field)
                                <td>{{ number_format($group->sum($field)) }}</td>
                            @endforeach
                            <td>{{ number_format($group->sum($mailSum)) }}</td>
                            <td>{{ number_format($group->sum('total_salary_amount')) }}</td>
                        </tr>
                    @endif
                @endforeach
                <tr class="total">
                    <td colspan="3">المجموع الكلي</td>
                    <td>{{ number_format((int) $totals->nominal_salary_amount) }}</td>
                    @foreach ($columns as $field)
                        <td>{{ number_format((int) $totals->{$field}) }}</td>
                    @endforeach
                    <td>{{ number_format(array_sum(array_map(fn ($f) => (int) $totals->{$f}, $mailFields))) }}</td>
                    <td>{{ number_format((int) $totals->total_salary_amount) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="signatures">
            <div>المحاسب</div>
            <div>المدقق</div>
            <div>مدير الحسابات</div>
        </div>
    </div>
</body>

</html>
