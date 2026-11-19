<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\HR\AllowanceHistory;
use App\Models\HR\AppreciationLetter;
use App\Models\HR\AppreciationLetterUsage;
use App\Models\HR\EmployeeCareerTimeline;
use App\Models\HR\EmployeeDataCorrection;
use App\Models\HR\JobGradeRule;
use App\Models\HR\PromotionHistory;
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
 * plan() معاينة بدون أي كتابة. apply() ينفّذ نفس الخطة داخل transaction.
 */
class LateAppreciationLetterService
{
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
        $events = $this->events($employee);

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

        $events = $this->events($employee);
        $event = $events[$plan['event_index']];

        DB::transaction(function () use ($employee, $letter, $userId, $orderNumber, $orderDate, $plan, $events, $event) {
            $oldStageDate = $employee->career_stage_date ? Carbon::parse($employee->career_stage_date)->toDateString() : null;
            $oldGradeDate = $employee->job_grade_date ? Carbon::parse($employee->job_grade_date)->toDateString() : null;
            $newDates = $events->map(fn ($ev) => $ev['date']->copy())->all();

            foreach ($plan['shifts'] as $shift) {
                $ev = $events[$shift['index']];
                $newDates[$shift['index']] = $shift['new']->copy();

                if ($ev['model'] instanceof AllowanceHistory) {
                    $ev['model']->update(['allowance_date' => $shift['new']->toDateString()]);
                } elseif ($ev['model'] instanceof PromotionHistory) {
                    $ev['model']->update(['promotion_date' => $shift['new']->toDateString()]);
                }

                $this->shiftTimeline($employee, $ev, $shift['new']);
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
            $update = ['career_stage_date' => end($newDates)->toDateString()];
            $lastPromotionIndex = $events->keys()->filter(fn ($i) => $events[$i]['type'] === 'promotion')->last();
            if ($lastPromotionIndex !== null && collect($plan['shifts'])->contains('index', $lastPromotionIndex)) {
                $update['job_grade_date'] = $newDates[$lastPromotionIndex]->toDateString();
            }
            $employee->update($update);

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
            if ($oldStageDate !== $update['career_stage_date']) {
                EmployeeDataCorrection::logChange($employee->id, $userId, 'career_stage_date', $oldStageDate, $update['career_stage_date'], $note);
            }
            if (isset($update['job_grade_date']) && $oldGradeDate !== $update['job_grade_date']) {
                EmployeeDataCorrection::logChange($employee->id, $userId, 'job_grade_date', $oldGradeDate, $update['job_grade_date'], $note);
            }

            $result = (new EmployeeRecalculationService())->recalculateSingleEmployee($employee->id);
            if (!$result['success']) {
                throw new \RuntimeException('فشل إعادة الحساب: ' . ($result['message'] ?? ''));
            }
        });

        return ['success' => true] + $plan;
    }

    /**
     * الأحداث المنفّذة بالترتيب، مع بداية فترة انتظار كل حدث.
     * type, date, grade (الدرجة أثناء الانتظار), from_stage, model, pseudo, period_start
     */
    protected function events(Employee $employee): Collection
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

    protected function monthsFor(int $pm, int $regular): int
    {
        if ($pm >= 2) {
            return 12;
        }

        return $pm === 1 ? 6 + min($regular, 2) : min($regular, 3);
    }

    protected function requiredMonths(int $grade): int
    {
        return JobGradeRule::forGrade($grade)?->required_months ?? 48;
    }

    protected function describe(array $event): array
    {
        $label = $event['type'] === 'allowance'
            ? "علاوة الدرجة {$event['grade']} (المرحلة {$event['from_stage']} ← " . ($event['from_stage'] + 1) . ')'
            : "ترفيع من الدرجة {$event['grade']} للدرجة " . ($event['grade'] - 1);

        return [
            'type' => $event['type'],
            'label' => $label . ($event['pseudo'] ? ' (قبل الاستيراد)' : ''),
            'date' => $event['date']->toDateString(),
        ];
    }

    protected function status(string $status, string $message, array $extra = []): array
    {
        return ['status' => $status, 'message' => $message, 'shifts' => []] + $extra;
    }
}
