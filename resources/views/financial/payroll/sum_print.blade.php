@php
    $P = \App\Models\Financial\Payroll::class;
    $columns = array_merge(['nominal_salary_amount'], $P::allowanceFields(), $P::deductionFields());
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>خلاصة الرواتب {{ $month->label ?? '' }}</title>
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
        .rotate { writing-mode: vertical-rl; white-space: nowrap; height: 130px; vertical-align: bottom; }
        tfoot td { font-weight: bold; background: #f3f4f6; }
        @media print {
            @page { size: A4 landscape; margin: .3cm; }
            body { background: #fff; padding: 0; }
            .container { box-shadow: none; padding: 0; }
            .print-button { display: none; }
            table { font-size: 7px; }
        }
    </style>
</head>

<body>
    <div class="container">
        <button class="print-button" onclick="window.print()">طباعة</button>
        <h1>خلاصة الرواتب حسب الجهة — الشهر {{ $month->label ?? '' }}</h1>
        <div class="meta">المحاسب: {{ $accountant->name }} · تاريخ الطباعة: {{ now()->format('Y-m-d') }}</div>

        <table>
            <thead>
                <tr>
                    <th style="min-width:110px">الجهة</th>
                    <th class="rotate">عدد الموظفين</th>
                    @foreach ($columns as $column)
                        <th class="rotate">{{ __('word.' . $column) }}</th>
                    @endforeach
                    <th class="rotate">كتب التنفيذ</th>
                    <th class="rotate">الصافي</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sums as $row)
                    <tr>
                        <td>{{ $row->get_facility->name ?? '—' }}</td>
                        <td>{{ number_format($row->employees_count) }}</td>
                        @foreach ($columns as $column)
                            <td>{{ number_format((int) $row->{$column}) }}</td>
                        @endforeach
                        <td>{{ number_format(collect($P::mailAmountFields())->sum(fn ($f) => (int) $row->{$f})) }}</td>
                        <td><strong>{{ number_format($row->total_salary_amount) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>المجموع</td>
                    <td>{{ number_format($sums->sum('employees_count')) }}</td>
                    @foreach ($columns as $column)
                        <td>{{ number_format($sums->sum(fn ($r) => (int) $r->{$column})) }}</td>
                    @endforeach
                    <td>{{ number_format($sums->sum(fn ($r) => collect($P::mailAmountFields())->sum(fn ($f) => (int) $r->{$f}))) }}</td>
                    <td>{{ number_format($sums->sum('total_salary_amount')) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</body>

</html>
