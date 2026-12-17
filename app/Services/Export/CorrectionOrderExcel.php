<?php

namespace App\Services\Export;

use App\Models\Hr\CorrectionOrder;
use Carbon\Carbon;

/**
 * جدول أمر التصويب بملف Excel (نفس محتوى صفحة الطباعة hr/correction_orders/print).
 */
class CorrectionOrderExcel
{
    private const COLUMNS = 9;

    public function save(CorrectionOrder $order, string $path): void
    {
        $order->loadMissing(['employee.jobTitle', 'employee.get_academic_achievement', 'lines']);
        $employee = $order->employee;
        $fmt = fn ($date) => $date ? Carbon::parse($date)->format('Y/m/d') : '-';
        $last = self::COLUMNS;

        $x = new XlsxWriter('أمر تصويب');
        $x->setColumnWidths([5, 16, 15, 15, 17, 17, 22, 20, 26]);

        // الترويسة: الجهة يمين، العدد والتاريخ يسار
        $headerLines = config('hr.print.header_lines', []);
        $ref = [
            'العدد: ' . ($order->order_number ?: '........'),
            'التاريخ: ' . ($order->order_date ? $fmt($order->order_date) : '........'),
        ];
        foreach ($headerLines as $i => $line) {
            $row = $x->addRow([$line, null, null, null, null, null, $ref[$i] ?? null], XlsxWriter::STYLE_BOLD);
            $x->mergeRow($row, 1, 4)->mergeRow($row, 7, 9);
        }

        $x->addRow();
        $x->mergeRow($x->addRow([$order->isIssued() ? 'أمر إداري' : 'أمر تصويب (غير صادر بعد)'], XlsxWriter::STYLE_TITLE, 24), 1, $last);
        $x->mergeRow($x->addRow(['م/ تصويب تاريخ استحقاق'], XlsxWriter::STYLE_TITLE, 22), 1, $last);
        $x->addRow();

        $reason = $order->reason_label . ($order->reason_text ? ' - ' . $order->reason_text : '');
        foreach ([
            'اسم الموظف' => $employee?->full_name,
            'العنوان الوظيفي' => $employee?->jobTitle?->job_title,
            'التحصيل الدراسي' => $employee?->get_academic_achievement?->academic_achievement,
            'سبب التصويب' => $reason,
            'الكتاب المستبدَل' => $order->replaced_letter_label,
            'الأوامر اللاحقة' => $order->followingLines()->isNotEmpty()
                ? 'تُصوَّب تواريخها تبعاً للتصويب (مبيَّنة بالجدول)'
                : 'لا يترتب على التصويب تصويب أوامر لاحقة',
        ] as $label => $value) {
            if ($label === 'الكتاب المستبدَل' && !$value) {
                continue;
            }
            $row = $x->addRow([$label . ':', null, $value ?? '-'], XlsxWriter::STYLE_DEFAULT);
            $x->mergeRow($row, 1, 2)->mergeRow($row, 3, $last);
        }
        $x->addRow();

        $x->addRow([
            'ت', 'الاستحقاق', 'الدرجة / المرحلة قبل', 'الدرجة / المرحلة بعد',
            'تاريخ الاستحقاق قبل التصويب', 'تاريخ الاستحقاق بعد التصويب', 'الأمر الأصلي', 'مدة التصويب', 'الملاحظات',
        ], XlsxWriter::STYLE_HEADER, 34);
        foreach ($order->lines as $i => $line) {
            $x->addRow([
                $i + 1,
                $line->event_label,
                $line->from_label,
                $line->to_label,
                $fmt($line->old_date),
                $fmt($line->new_date),
                $line->original_order_label ?? '-',
                $line->shift_label,
                $line->note,
            ], XlsxWriter::STYLE_CELL);
        }

        $x->addRow();
        $x->mergeRow($x->addRow(['الاستحقاق القادم بعد التصويب:'], XlsxWriter::STYLE_BOLD), 1, $last);
        foreach ([
            'تاريخ الدرجة' => [$order->job_grade_date_before, $order->job_grade_date_after],
            'العلاوة السنوية' => [$order->next_allowance_date_before, $order->next_allowance_date_after],
            'الترفيع' => [$order->next_promotion_date_before, $order->next_promotion_date_after],
        ] as $label => [$before, $after]) {
            $row = $x->addRow([$label . ':', null, 'قبل التصويب: ' . $fmt($before), null, 'بعد التصويب: ' . $fmt($after)]);
            $x->mergeRow($row, 1, 2)->mergeRow($row, 3, 4)->mergeRow($row, 5, $last);
        }

        if ($order->notes) {
            $row = $x->addRow(['الملاحظات:', null, $order->notes]);
            $x->mergeRow($row, 1, 2)->mergeRow($row, 3, $last);
        }

        $x->save($path);
    }
}
