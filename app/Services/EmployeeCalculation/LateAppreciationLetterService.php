<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\HR\AppreciationLetter;
use App\Models\HR\AppreciationLetterUsage;
use App\Models\HR\EmployeeDataCorrection;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * كتاب شكر وصل متأخر ويعود لحدث منفّذ (علاوة أو ترفيع).
 *
 * القواعد (2026-11-17):
 * 1. الكتاب يتطبق على أول حدث فترة انتظاره تحتوي تاريخ الكتاب، بحدود سقفه (3 اعتيادية، أو 6+2، أو 12).
 *    إذا السقف واصل: الكتاب ما يتطبق، يبقى غير مستعمل ويضيع (ما ينتقل للعلاوة الجاية).
 * 2. الكتاب اللي ينصرف لعلاوة يقدّم الترفيع اللي بعدها بنفس الدرجة (لحد 12 شهر).
 * 3. كل حدث بعد الحدث المصوَّب ينزاح: علاوات نفس الدرجة بأشهر العلاوة، والترفيع وكل اللي بعده بأشهر الترفيع.
 * 4. الموظف المستورد: بداية مرحلته وقت الاستيراد تُعامل كحدث (علاوة إذا المرحلة > 1، وإلا ترفيع).
 *
 * plan() معاينة بدون أي كتابة. apply() ينفّذ نفس الخطة داخل transaction عبر CorrectionOrderService::execute،
 * فكل كتاب متأخر مطبّق إله أمر تصويب ينطبع.
 */
class LateAppreciationLetterService
{
    protected ExecutedEventsService $events;

    public function __construct()
    {
        $this->events = new ExecutedEventsService();
    }

    public function plan(Employee $employee, AppreciationLetter $letter): array
    {
        if ($letter->status !== 'issued') {
            return $this->status('not_issued', 'الكتاب غير صادر (مسودة)');
        }
        if (!$letter->appliesToEmployee($employee)) {
            return $this->status('not_linked', 'الكتاب لا يشمل هذا الموظف');
        }
        if (AppreciationLetterUsage::where('appreciation_letter_id', $letter->id)->where('employee_id', $employee->id)->exists()) {
            return $this->status('already_used', 'الكتاب مستعمل مسبقاً لهذا الموظف');
        }
        if (\App\Models\HR\EmployeeLeave::blocksAppreciationCredit($employee->id, $letter->letter_date)) {
            return $this->status('no_credit_leave', 'الكتاب صادر خلال إجازة لا تمنح قدم');
        }

        $letterDate = Carbon::parse($letter->letter_date)->startOfDay();
        $events = $this->events->events($employee);

        if ($events->isEmpty() || $letterDate->gte($events->last()['date'])) {
            return $this->status('not_late', 'الكتاب ضمن المرحلة الحالية وينحسب تلقائياً للاستحقاق القادم');
        }

        $index = $events->search(fn ($ev) => $letterDate->gte($ev['period_start']) && $letterDate->lt($ev['date']));
        if ($index === false) {
            return $this->status('no_event', 'تاريخ الكتاب أقدم من الأحداث المسجلة لهذا الموظف');
        }

        $event = $events[$index];
        // كتاب رئيس وزراء بعد أول كتابين بالخدمة = شهر
        $letterMonths = $letter->creditMonthsFor($employee);

        // سقف الحدث نفسه
        $eventUsages = $this->eventUsages($employee, $event);
        $pm = $eventUsages->where('months_credited', 6)->count();
        $regular = $eventUsages->count() - $pm;
        $before = $this->monthsFor($pm, $regular);
        $after = $letterMonths === 6 ? $this->monthsFor($pm + 1, $regular) : $this->monthsFor($pm, $regular + 1);
        $eventDelta = $after - $before;

        // الترفيع من الدرجة (حد 12 شهر لكل ما انصرف بالدرجة)
        $gradeRaw = (int) AppreciationLetterUsage::where('employee_id', $employee->id)
            ->where('used_at_grade', $event['grade'])
            ->whereIn('used_for', ['allowance', 'allowance_correction', 'promotion', 'promotion_correction'])
            ->sum('months_credited');
        $promotionDelta = min(12, $gradeRaw + $eventDelta) - min(12, $gradeRaw);

        $ownDelta = $event['type'] === 'allowance' ? $eventDelta : $promotionDelta;
        if ($ownDelta <= 0) {
            return $this->status('over_cap', 'الحدث واصل سقف كتب الشكر، فالكتاب ما يتطبق (يبقى غير مستعمل ولا ينتقل)', [
                'event' => $this->describe($event),
            ]);
        }

        // الإزاحات
        $shifts = [];
        $promotionReached = $event['type'] === 'promotion';
        foreach ($events->slice($index) as $i => $ev) {
            if (!$promotionReached && $ev['type'] === 'promotion' && (int) $ev['grade'] === (int) $event['grade']) {
                $promotionReached = true;
            }
            $months = $promotionReached ? $promotionDelta : ($ev['type'] === 'allowance' && (int) $ev['grade'] === (int) $event['grade'] ? $eventDelta : 0);
            if ($months > 0) {
                $shifts[] = ['index' => $i, 'months' => $months, 'old' => $ev['date']->copy(), 'new' => $ev['date']->copy()->subMonths($months)] + $this->describe($ev);
            }
        }

        return [
            'status' => 'applicable',
            'message' => "الكتاب يعود لـ {$this->describe($event)['label']} ويقدّمها {$ownDelta} شهر",
            'event' => $this->describe($event),
            'event_index' => $index,
            'letter_months' => $letterMonths,
            'credited_months' => $eventDelta,
            'promotion_delta' => $promotionDelta,
            'shifts' => $shifts,
        ];
    }

    public function apply(Employee $employee, AppreciationLetter $letter, int $userId, ?string $orderNumber = null, ?string $orderDate = null): array
    {
        $plan = $this->plan($employee, $letter);
        if ($plan['status'] !== 'applicable') {
            return ['success' => false] + $plan;
        }

        $events = $this->events->events($employee);
        $event = $events[$plan['event_index']];
        $newDates = collect($plan['shifts'])->mapWithKeys(fn ($shift) => [$shift['index'] => $shift['new']->copy()])->all();

        $order = DB::transaction(function () use ($employee, $letter, $userId, $orderNumber, $orderDate, $plan, $events, $event, $newDates) {
            $meta = [
                'reason_type' => $plan['letter_months'] === 6 ? 'pm_appreciation_letter' : 'appreciation_letter',
                'reason_text' => "كتاب الشكر المرقم ({$letter->letter_number}) في " . $letter->letter_date->format('Y/m/d'),
                'appreciation_letter_id' => $letter->id,
                'order_number' => $orderNumber,
                'order_date' => $orderDate,
            ];

            return (new CorrectionOrderService())->execute($employee, $events, $newDates, $plan['event_index'], $meta, $userId,
                function () use ($employee, $letter, $userId, $orderNumber, $orderDate, $plan, $event) {
                    AppreciationLetterUsage::create([
                        'appreciation_letter_id' => $letter->id,
                        'employee_id' => $employee->id,
                        'used_for' => $event['type'],
                        'used_date' => now(),
                        'year' => $event['date']->year,
                        'used_at_grade' => $event['grade'],
                        'used_at_stage' => $event['from_stage'],
                        'months_credited' => $plan['credited_months'],
                        'selected_by_user' => true,
                    ]);

                    $order = $orderNumber ? " | أمر التصويب {$orderNumber}" . ($orderDate ? " في {$orderDate}" : '') : '';
                    $note = "كتاب شكر متأخر {$letter->letter_number} ({$letter->letter_date->toDateString()}): {$plan['message']}{$order}";
                    EmployeeDataCorrection::logChange($employee->id, $userId, 'late_appreciation_letter', null, $letter->id, $note);
                });
        });

        return ['success' => true, 'correction_order_id' => $order->id] + $plan;
    }

    /** الكتب المنصرفة لهذا الحدث (months_credited = 6 لرئيس وزراء ضمن الحد) */
    protected function eventUsages(Employee $employee, array $event): Collection
    {
        $query = AppreciationLetterUsage::query()
            ->join('appreciation_letters', 'appreciation_letters.id', '=', 'appreciation_letter_usage.appreciation_letter_id')
            ->where('appreciation_letter_usage.employee_id', $employee->id)
            ->where('appreciation_letter_usage.used_at_grade', $event['grade']);

        if ($event['type'] === 'allowance') {
            $query->whereIn('appreciation_letter_usage.used_for', ['allowance', 'allowance_correction'])
                ->where('appreciation_letter_usage.used_at_stage', $event['from_stage']);
        } else {
            $query->whereIn('appreciation_letter_usage.used_for', ['promotion', 'promotion_correction']);
        }

        return $query->get(['appreciation_letter_usage.months_credited']);
    }

    protected function monthsFor(int $pm, int $regular): int
    {
        if ($pm >= 2) {
            return 12;
        }

        return $pm === 1 ? 6 + min($regular, 2) : min($regular, 3);
    }

    protected function describe(array $event): array
    {
        return array_intersect_key($this->events->describe($event), array_flip(['type', 'label', 'date']));
    }

    protected function status(string $status, string $message, array $extra = []): array
    {
        return ['status' => $status, 'message' => $message, 'shifts' => []] + $extra;
    }
}
