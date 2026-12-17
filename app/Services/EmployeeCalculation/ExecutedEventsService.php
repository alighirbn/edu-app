<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\HR\AllowanceHistory;
use App\Models\HR\EmployeeCareerTimeline;
use App\Models\HR\JobGradeRule;
use App\Models\HR\PromotionHistory;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * الاستحقاقات المنفّذة للموظف (علاوات وترفيعات) وتزحيف تواريخها.
 * مشتركة بين كتاب الشكر المتأخر (LateAppreciationLetterService) وأمر التصويب (CorrectionOrderService).
 *
 * الحدث: type (allowance/promotion), date, grade (الدرجة أثناء الانتظار), from_stage, model, pseudo, period_start.
 * الموظف المستورد: بداية مرحلته وقت الاستيراد حدث (pseudo) بدون سجل بالنظام
 * (علاوة إذا المرحلة > 1، وإلا ترفيع).
 */
class ExecutedEventsService
{
    /** الأحداث المنفّذة بالترتيب، مع بداية فترة انتظار كل حدث */
    public function events(Employee $employee): Collection
    {
        $events = collect();

        foreach (AllowanceHistory::where('employee_id', $employee->id)->get() as $h) {
            $events->push(['type' => 'allowance', 'date' => Carbon::parse($h->allowance_date)->startOfDay(),
                'grade' => (int) $h->job_grade_id, 'from_stage' => (int) $h->from_career_stage, 'model' => $h, 'pseudo' => false]);
        }
        foreach (PromotionHistory::where('employee_id', $employee->id)->get() as $h) {
            $events->push(['type' => 'promotion', 'date' => Carbon::parse($h->promotion_date)->startOfDay(),
                'grade' => (int) $h->from_job_grade, 'from_stage' => (int) $h->from_career_stage, 'model' => $h, 'pseudo' => false]);
        }
        $events = $events->sortBy(fn ($ev) => $ev['date']->timestamp)->values();

        // بداية المرحلة وقت الاستيراد (أو المرحلة الحالية إذا ماكو سجل) = حدث سابق بدون سجل بالنظام
        $baseline = EmployeeCareerTimeline::forEmployee($employee->id)->importedBaseline()->first();
        $pseudoDate = $baseline?->imported_career_stage_date ?? $baseline?->start_date;
        $pseudoGrade = $baseline?->to_job_grade;
        $pseudoStage = $baseline?->to_career_stage;
        if (!$baseline && $events->isEmpty()) {
            $pseudoDate = $employee->career_stage_date;
            $pseudoGrade = $employee->job_grade_id;
            $pseudoStage = $employee->career_stage_id;
        }

        if ($pseudoDate && $pseudoGrade && $pseudoStage) {
            $date = Carbon::parse($pseudoDate)->startOfDay();
            if ($events->isEmpty() || $date->lt($events->first()['date'])) {
                $events->prepend($pseudoStage > 1
                    ? ['type' => 'allowance', 'date' => $date, 'grade' => (int) $pseudoGrade, 'from_stage' => (int) $pseudoStage - 1, 'model' => null, 'pseudo' => true]
                    : ['type' => 'promotion', 'date' => $date, 'grade' => (int) $pseudoGrade + 1, 'from_stage' => null, 'model' => null, 'pseudo' => true]);
            }
        }

        return $events->values()->map(function ($ev, $i) use ($events) {
            $ev['period_start'] = $i === 0
                ? $ev['date']->copy()->subMonths($ev['type'] === 'allowance' ? 12 : $this->requiredMonths($ev['grade']))
                : $events[$i - 1]['date']->copy();

            return $ev;
        });
    }

    /**
     * يكتب التواريخ الجديدة للأحداث المزحوفة: السجلات، مداخل المسار، نهاية المراحل،
     * وبالموظف تاريخ المرحلة (آخر حدث) وتاريخ الدرجة (آخر ترفيع). ما يعيد الحساب.
     *
     * @param  array<int, Carbon>  $newDates  index الحدث => تاريخه الجديد
     * @return array<string, array{0: ?string, 1: string}>  الحقول اللي تغيّرت بالموظف => [قديم، جديد]
     */
    public function shift(Employee $employee, Collection $events, array $newDates): array
    {
        foreach ($newDates as $index => $newDate) {
            $ev = $events[$index];

            if ($ev['model'] instanceof AllowanceHistory) {
                $ev['model']->update(['allowance_date' => $newDate->toDateString()]);
            } elseif ($ev['model'] instanceof PromotionHistory) {
                $ev['model']->update(['promotion_date' => $newDate->toDateString()]);
            }

            $this->shiftTimeline($employee, $ev, $newDate);
        }

        // نهاية كل مرحلة سابقة بالمسار = بداية المرحلة اللي بعدها
        $entries = EmployeeCareerTimeline::forEmployee($employee->id)->orderBy('sequence_number')->get()->values();
        foreach ($entries as $k => $entry) {
            $next = $entries[$k + 1] ?? null;
            if ($next && !$entry->is_current_stage) {
                $entry->update(['end_date' => $next->start_date]);
            }
        }

        // حالة الموظف: المرحلة الحالية = آخر حدث، والدرجة الحالية = آخر ترفيع
        $update = [];
        $lastIndex = $events->keys()->last();
        if (isset($newDates[$lastIndex])) {
            $update['career_stage_date'] = $newDates[$lastIndex]->toDateString();
        }
        $lastPromotionIndex = $events->keys()->filter(fn ($i) => $events[$i]['type'] === 'promotion')->last();
        if ($lastPromotionIndex !== null && isset($newDates[$lastPromotionIndex])) {
            $update['job_grade_date'] = $newDates[$lastPromotionIndex]->toDateString();
        }

        $changes = [];
        foreach ($update as $field => $value) {
            $old = $employee->{$field} ? Carbon::parse($employee->{$field})->toDateString() : null;
            if ($old !== $value) {
                $changes[$field] = [$old, $value];
            }
        }
        if ($update) {
            $employee->update($update);
        }

        return $changes;
    }

    /**
     * تاريخ الدرجة المحسوب من المرحلة وقت الاستيراد ينتقل لتاريخه الجديد (بالموظف ونقطة البداية).
     *
     * @return array<string, array{0: ?string, 1: string}>
     */
    public function shiftImportedGradeDate(Employee $employee, Carbon $newDate): array
    {
        $old = $employee->job_grade_date ? Carbon::parse($employee->job_grade_date)->toDateString() : null;
        $new = $newDate->toDateString();
        if ($old === $new) {
            return [];
        }

        $employee->update(['job_grade_date' => $new]);
        EmployeeCareerTimeline::forEmployee($employee->id)->importedBaseline()->update(['imported_job_grade_date' => $new]);

        return ['job_grade_date' => [$old, $new]];
    }

    /**
     * وصف الحدث للعرض وللتخزين بأمر التصويب: الدرجة والمرحلة قبل الاستحقاق وبعده.
     */
    public function describe(array $event): array
    {
        $isAllowance = $event['type'] === 'allowance';
        $model = $event['model'];

        $label = $isAllowance
            ? "علاوة الدرجة {$event['grade']} (المرحلة {$event['from_stage']} ← " . ($event['from_stage'] + 1) . ')'
            : "ترفيع من الدرجة {$event['grade']} للدرجة " . ($event['grade'] - 1);

        return [
            'type' => $event['type'],
            'label' => $label . ($event['pseudo'] ? ' (قبل الاستيراد)' : ''),
            'date' => $event['date']->toDateString(),
            'pseudo' => (bool) $event['pseudo'],
            'from_grade' => $event['grade'],
            'from_stage' => $event['from_stage'],
            'to_grade' => $isAllowance ? $event['grade'] : (int) ($model?->to_job_grade ?? $event['grade'] - 1),
            'to_stage' => $isAllowance
                ? (int) ($model?->to_career_stage ?? $event['from_stage'] + 1)
                : (int) ($model?->to_career_stage ?? 1),
            'allowance_history_id' => $model instanceof AllowanceHistory ? $model->id : null,
            'promotion_history_id' => $model instanceof PromotionHistory ? $model->id : null,
        ];
    }

    /**
     * الأمر الإداري اللي منح الاستحقاق، للذكر بأمر التصويب.
     * الترفيع: order_number/order_date بالسجل. العلاوة: الرقم بملاحظة السجل ("تنفيذ أمر إداري رقم X")
     * والتاريخ من الأمر نفسه. قبل الاستيراد: ماكو سجل، فيدوي.
     *
     * @return array{number: ?string, date: ?string}
     */
    public function originalOrder(array $event): array
    {
        $model = $event['model'] ?? null;

        if ($model instanceof PromotionHistory) {
            return [
                'number' => $model->order_number ?: null,
                'date' => $model->order_date ? Carbon::parse($model->order_date)->toDateString() : null,
            ];
        }

        if ($model instanceof AllowanceHistory && preg_match('/أمر إداري رقم\s*(\S+)/u', (string) $model->notes, $m)) {
            $date = \App\Models\HR\AdministrativeOrder::where('administrative_order_number', $m[1])->value('administrative_order_date');

            return ['number' => $m[1], 'date' => $date ? Carbon::parse($date)->toDateString() : null];
        }

        return ['number' => null, 'date' => null];
    }

    public function requiredMonths(int $grade): int
    {
        return JobGradeRule::forGrade($grade)?->required_months ?? 48;
    }

    /** نقل مدخل المسار الوظيفي للحدث (ونقطة البداية للحدث المستورد) لتاريخه الجديد */
    protected function shiftTimeline(Employee $employee, array $event, Carbon $newDate): void
    {
        if ($event['pseudo']) {
            $baseline = EmployeeCareerTimeline::forEmployee($employee->id)->importedBaseline()->first();
            if ($baseline) {
                $baseline->update(array_filter([
                    'start_date' => $newDate->toDateString(),
                    'imported_career_stage_date' => $newDate->toDateString(),
                    // ترفيع وقت الاستيراد: بداية الدرجة = بداية المرحلة
                    'imported_job_grade_date' => $event['type'] === 'promotion' ? $newDate->toDateString() : null,
                ]));
            }

            return;
        }

        EmployeeCareerTimeline::forEmployee($employee->id)
            ->where('event_type', $event['type'])
            ->whereDate('start_date', $event['date']->toDateString())
            ->update(['start_date' => $newDate->toDateString()]);
    }
}
