<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\Hr\CorrectionOrder;
use App\Models\HR\AllowanceHistory;
use App\Models\HR\AppreciationLetter;
use App\Models\HR\AppreciationLetterUsage;
use App\Models\HR\EmployeeDataCorrection;
use App\Models\HR\EmployeeLeave;
use App\Models\HR\PromotionHistory;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * أمر التصويب: تصويب تاريخ استحقاق علاوة/ترفيع منفّذ لموظف (كتاب شكر، إجازة ما انحسبت، خطأ، ...).
 *
 * القواعد:
 * 1. الاستحقاق المختار ينتقل للتاريخ الجديد، وكل استحقاق منفّذ بعده يزحف بنفس المدة (أشهر + أيام)،
 *    إلا اللي المستخدم يحدد تاريخه بنفسه (مثلاً ترفيع واصل سقف الشكر).
 * 2. التواريخ لازم تبقى بالترتيب: كل استحقاق بعد اللي قبله.
 * 3. التطبيق يكتب السجلات ومداخل المسار وتاريخ المرحلة/الدرجة (ExecutedEventsService::shift)،
 *    ثم إعادة الحساب، ثم الأمر بسطوره والتواريخ القادمة قبل/بعد، وسجل تصحيح البيانات.
 * 4. المعاينة = نفس التطبيق داخل transaction يتراجع، فالمعروض هو اللي ينحفظ بالضبط.
 *
 * كتاب الشكر المتأخر (LateAppreciationLetterService) يمر بـ execute() هم، فينخلق إله أمر تصويب.
 */
class CorrectionOrderService
{
    protected ExecutedEventsService $events;

    public function __construct()
    {
        $this->events = new ExecutedEventsService();
    }

    /** الاستحقاقات المنفّذة للعرض بصفحة الإنشاء */
    public function timeline(Employee $employee): array
    {
        return $this->events->events($employee)
            ->map(fn ($ev, $i) => ['index' => $i] + $this->events->describe($ev))
            ->all();
    }

    /** كتب شكر صادرة غير مستعملة تمنح قدم: ممكن تنسجّل مستعملة بالتصويب حتى ما تنحسب مرتين */
    public function candidateLetters(Employee $employee): array
    {
        return collect((new AppreciationService())->getEmployeeAppreciationLetters($employee))
            ->filter(fn ($l) => $l['status'] === 'issued' && !$l['usage']['is_used'] && !$l['no_credit_leave'])
            ->sortBy(fn ($l) => Carbon::parse($l['letter_date'])->timestamp)
            ->values()
            ->all();
    }

    /**
     * الخطة بدون أي كتابة.
     *
     * @param  array<int, string|null>  $overrides  index => تاريخ يحدده المستخدم لاستحقاق بعد المصوَّب
     */
    public function plan(Employee $employee, int $index, ?string $newDate, array $overrides = []): array
    {
        $events = $this->events->events($employee);
        if (!isset($events[$index])) {
            return $this->invalid('الاستحقاق المختار غير موجود');
        }

        $anchor = $events[$index];
        $new = $this->parseDate($newDate);
        if (!$new) {
            return $this->invalid('تاريخ الاستحقاق الجديد غير صحيح');
        }
        if ($new->equalTo($anchor['date'])) {
            return $this->invalid('تاريخ الاستحقاق الجديد هو نفس التاريخ الحالي');
        }

        $forward = $new->gt($anchor['date']);
        $diff = $anchor['date']->diff($new);
        $months = $diff->y * 12 + $diff->m;
        $days = $diff->d;

        $dates = $events->map(fn ($ev) => $ev['date']->copy())->all();
        $rows = [];
        $newDates = [];
        foreach ($events->slice($index) as $i => $ev) {
            if ($i === $index) {
                $target = $new->copy();
            } elseif (($overrides[$i] ?? '') !== '') {
                $target = $this->parseDate($overrides[$i]);
                if (!$target) {
                    return $this->invalid('تاريخ غير صحيح لـ ' . $this->events->describe($ev)['label']);
                }
            } else {
                $target = $forward
                    ? $ev['date']->copy()->addMonthsNoOverflow($months)->addDays($days)
                    : $ev['date']->copy()->subMonthsNoOverflow($months)->subDays($days);
            }

            $dates[$i] = $target;
            if (!$target->equalTo($ev['date'])) {
                $newDates[$i] = $target;
            }
            $rows[] = ['index' => $i, 'is_anchor' => $i === $index, 'old' => $ev['date']->copy(), 'new' => $target->copy(),
                'original_order' => $this->events->originalOrder($ev)]
                + $this->events->describe($ev);
        }

        foreach ($dates as $i => $date) {
            if ($i > 0 && !$date->gt($dates[$i - 1])) {
                return $this->invalid(sprintf(
                    'تاريخ %s (%s) لازم يكون بعد تاريخ الاستحقاق اللي قبله (%s)',
                    $this->events->describe($events[$i])['label'],
                    $date->toDateString(),
                    $dates[$i - 1]->toDateString()
                ));
            }
        }

        return [
            'status' => 'ok',
            'message' => sprintf('تصويب %s من %s إلى %s', $this->events->describe($anchor)['label'], $anchor['date']->toDateString(), $new->toDateString()),
            'index' => $index,
            'rows' => $rows,
            'new_dates' => $newDates,
            'events' => $events,
            'grade_date' => $this->derivedGradeDate($employee, $anchor, $new),
        ];
    }

    /**
     * الاستيراد بدون "تاريخ الحصول على الدرجة" يحسبه = تاريخ المرحلة − (المرحلة − 1) سنين،
     * فأي شي قدّم/أخّر تاريخ المرحلة بالملف (كتاب انحسب خطأ مثلاً) داخل بتاريخ الدرجة وبالترفيع.
     * تصويب علاوة "قبل الاستيراد" بهالحالة ممكن يصوّب تاريخ الدرجة بنفس المدة.
     * null = تاريخ الدرجة مو محسوب من المرحلة (ترفيع بالنظام، أو انصحّح يدوياً)، أو الحدث مو علاوة مستوردة.
     *
     * @return array{old: Carbon, new: Carbon}|null
     */
    public function derivedGradeDate(Employee $employee, array $anchor, Carbon $newDate): ?array
    {
        if (!$anchor['pseudo'] || $anchor['type'] !== 'allowance' || !$employee->job_grade_date
            || \App\Models\HR\PromotionHistory::lastIntoCurrentGrade($employee)) {
            return null;
        }

        // المرحلة وقت الاستيراد = from_stage + 1، فالفرق عن بداية الدرجة = from_stage سنين
        $years = (int) $anchor['from_stage'];
        $old = Carbon::parse($employee->job_grade_date)->startOfDay();
        if (!$anchor['date']->copy()->subYearsNoOverflow($years)->equalTo($old)) {
            return null;
        }

        return ['old' => $old, 'new' => $newDate->copy()->subYearsNoOverflow($years)];
    }

    /** تصويب تاريخ الدرجة المحسوب: مفعّل افتراضياً بس لكتاب انحسب خطأ (الكتاب المتأخر والإجازة لهم سجل يأثر على الترفيع) */
    public static function shiftsGradeDateByDefault(?string $reasonType): bool
    {
        return $reasonType === 'wrong_credit';
    }

    /**
     * إنشاء أمر تصويب يدوي.
     * $data: event_index, new_date, overrides[], reason_type, reason_text, order_number, order_date, notes, letter_ids[]
     * $persist = false: معاينة كاملة (نفس التطبيق + إعادة الحساب، والـ transaction يتراجع).
     */
    public function create(Employee $employee, array $data, int $userId, bool $persist = true): array
    {
        $plan = $this->plan($employee, (int) $data['event_index'], $data['new_date'] ?? null, $data['overrides'] ?? []);
        if ($plan['status'] !== 'ok') {
            return ['success' => false] + $plan;
        }

        $events = $plan['events'];
        $anchor = $events[$plan['index']];
        $meta = collect($data)->only(['reason_type', 'reason_text', 'order_number', 'order_date', 'notes',
            'replaced_letter_number', 'replaced_letter_date'])->all();

        // الكتاب المختار هو المستند: يُذكر بالأمر إذا المستخدم ما كتب مستند
        $letters = AppreciationLetter::whereIn('id', $data['letter_ids'] ?? [])->orderBy('letter_date')->get();
        if ($letters->isNotEmpty()) {
            $meta['appreciation_letter_id'] = $letters->first()->id;
            if (trim((string) ($meta['reason_text'] ?? '')) === '') {
                $meta['reason_text'] = $letters
                    ->map(fn ($l) => "كتاب الشكر المرقم ({$l->letter_number}) في " . Carbon::parse($l->letter_date)->format('Y/m/d'))
                    ->implode('، و');
            }
        }

        $shiftGrade = isset($data['shift_grade_date']) && $data['shift_grade_date'] !== ''
            ? filter_var($data['shift_grade_date'], FILTER_VALIDATE_BOOLEAN)
            : self::shiftsGradeDateByDefault($data['reason_type'] ?? null);
        $plan['shift_grade_date'] = $shiftGrade && $plan['grade_date'];

        DB::beginTransaction();
        try {
            $order = $this->execute($employee, $events, $plan['new_dates'], $plan['index'], $meta, $userId,
                fn () => $this->recordLetters($employee, $anchor, $data['letter_ids'] ?? []),
                $plan['shift_grade_date'] ? $plan['grade_date']['new'] : null,
                $data['original_orders'] ?? []);

            $persist ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();

            return ['success' => false, 'status' => 'failed', 'message' => $e->getMessage()] + $plan;
        }

        if (!$persist) {
            $employee->refresh();
        }

        return ['success' => true, 'order' => $order] + $plan;
    }

    /**
     * التطبيق، داخل transaction يفتحها المستدعي:
     * إعادة حساب (حالة "قبل" دقيقة) ← تزحيف التواريخ ← $beforeRecalculate ← إعادة حساب ← الأمر وسطوره وسجل التصحيح.
     * يرمي exception إذا فشلت إعادة الحساب.
     *
     * @param  array<int, Carbon>  $newDates  index => التاريخ الجديد (المتغيّرة بس)
     * @param  Carbon|null  $newGradeDate  تاريخ الدرجة المحسوب من المرحلة بعد التصويب (derivedGradeDate)
     * @param  array<int, array{number?: ?string, date?: ?string}>  $originalOrders  index => الأمر الأصلي المدخل يدوياً،
     *         والمفقود ينملأ من السجل (ExecutedEventsService::originalOrder)
     */
    public function execute(
        Employee $employee,
        Collection $events,
        array $newDates,
        int $anchorIndex,
        array $meta,
        int $userId,
        ?callable $beforeRecalculate = null,
        ?Carbon $newGradeDate = null,
        array $originalOrders = []
    ): CorrectionOrder {
        $this->recalculate($employee);
        $before = $this->snapshot($employee);

        $changes = $this->events->shift($employee, $events, $newDates);
        if ($newGradeDate) {
            $changes += $this->events->shiftImportedGradeDate($employee, $newGradeDate);
        }
        // الكتب اللي تنسجّل بالـ callback تنربط بالأمر، حتى تنفك إذا انحذف
        $lastUsageId = (int) AppreciationLetterUsage::max('id');
        if ($beforeRecalculate) {
            $beforeRecalculate();
        }

        $this->recalculate($employee);
        $after = $this->snapshot($employee);

        $order = CorrectionOrder::create(array_merge($meta, [
            'employee_id' => $employee->id,
            'created_by' => $userId,
        ], $this->prefix($before, '_before'), $this->prefix($after, '_after')));

        AppreciationLetterUsage::where('employee_id', $employee->id)
            ->where('id', '>', $lastUsageId)
            ->where('selected_by_user', true)
            ->update(['correction_order_id' => $order->id]);

        ksort($newDates);
        $sequence = 0;
        foreach ($newDates as $index => $newDate) {
            $d = $this->events->describe($events[$index]);
            $original = array_key_exists($index, $originalOrders)
                ? ['number' => $originalOrders[$index]['number'] ?? null, 'date' => $originalOrders[$index]['date'] ?? null]
                : $this->events->originalOrder($events[$index]);
            $order->lines()->create([
                'sequence' => ++$sequence,
                'event_type' => $d['type'],
                'is_anchor' => $index === $anchorIndex,
                'is_pre_import' => $d['pseudo'],
                'allowance_history_id' => $d['allowance_history_id'],
                'promotion_history_id' => $d['promotion_history_id'],
                'original_order_number' => $original['number'] ?: null,
                'original_order_date' => $original['date'] ?: null,
                'from_job_grade' => $d['from_grade'],
                'from_career_stage' => $d['from_stage'],
                'to_job_grade' => $d['to_grade'],
                'to_career_stage' => $d['to_stage'],
                'old_date' => $events[$index]['date']->toDateString(),
                'new_date' => $newDate->toDateString(),
            ]);
        }

        $note = "أمر تصويب #{$order->id}"
            . ($order->order_number ? " عدد {$order->order_number}" . ($order->order_date ? ' في ' . $order->order_date->toDateString() : '') : '')
            . ': ' . $this->events->describe($events[$anchorIndex])['label']
            . ' من ' . $events[$anchorIndex]['date']->toDateString() . ' إلى ' . $newDates[$anchorIndex]->toDateString()
            . ' (' . $order->reason_label . ')';
        EmployeeDataCorrection::logChange($employee->id, $userId, 'correction_order', null, $order->id, $note);
        foreach ($changes as $field => [$old, $new]) {
            EmployeeDataCorrection::logChange($employee->id, $userId, $field, $old, $new, $note);
        }

        return $order->load('lines');
    }

    /** كتب الشكر المختارة تنسجّل مستعملة لتصويب الاستحقاق المصوَّب، حتى ما تنحسب مرة ثانية */
    protected function recordLetters(Employee $employee, array $anchor, array $letterIds): void
    {
        if (!$letterIds) {
            return;
        }

        foreach (AppreciationLetter::issued()->whereIn('id', $letterIds)->get() as $letter) {
            $alreadyUsed = AppreciationLetterUsage::where('appreciation_letter_id', $letter->id)
                ->where('employee_id', $employee->id)
                ->exists();
            if ($alreadyUsed || !$letter->appliesToEmployee($employee)) {
                continue;
            }

            AppreciationLetterUsage::create([
                'appreciation_letter_id' => $letter->id,
                'employee_id' => $employee->id,
                'used_for' => $anchor['type'] . '_correction',
                'used_date' => now(),
                'year' => $anchor['date']->year,
                'used_at_grade' => $anchor['grade'],
                'used_at_stage' => $anchor['from_stage'],
                'months_credited' => EmployeeLeave::blocksAppreciationCredit($employee->id, $letter->letter_date)
                    ? 0
                    : $letter->creditMonthsFor($employee),
                'selected_by_user' => true,
            ]);
        }
    }

    /**
     * سبب منع حذف الأمر، أو null إذا ينحذف.
     * الحذف تراجع كامل، فينسمح بس لآخر أمر للموظف وإذا ما تغيّر شي بعده.
     */
    public function deletionBlocker(CorrectionOrder $order): ?string
    {
        $order->loadMissing(['lines', 'employee']);
        if (!$order->employee) {
            return 'الموظف غير موجود';
        }
        if (CorrectionOrder::where('employee_id', $order->employee_id)->where('id', '>', $order->id)->exists()) {
            return 'يوجد أمر تصويب أحدث لهذا الموظف: احذفه أولاً';
        }
        $executedAfter = AllowanceHistory::where('employee_id', $order->employee_id)->where('created_at', '>', $order->created_at)->exists()
            || PromotionHistory::where('employee_id', $order->employee_id)->where('created_at', '>', $order->created_at)->exists();
        if ($executedAfter) {
            return 'تنفّذت علاوة أو ترفيع للموظف بعد الأمر: التصحيح يكون بأمر تصويب جديد';
        }
        if ($this->originalDates($order, $this->events->events($order->employee)) === null) {
            return 'تواريخ استحقاقات الموظف تغيّرت بعد الأمر: التصحيح يكون بأمر تصويب جديد';
        }

        return null;
    }

    /**
     * حذف الأمر = تراجع عنه: الاستحقاقات ترجع لتواريخها قبل التصويب (ومعها المسار وتاريخ المرحلة/الدرجة)،
     * وتاريخ الدرجة المستورد إذا تصوّب، والكتب المسجّلة بالأمر تنفك، ثم إعادة حساب وسجل تصحيح.
     */
    public function delete(CorrectionOrder $order, int $userId): array
    {
        if ($blocker = $this->deletionBlocker($order)) {
            return ['success' => false, 'message' => $blocker];
        }

        $employee = $order->employee;
        DB::beginTransaction();
        try {
            $events = $this->events->events($employee);
            $changes = $this->events->shift($employee, $events, $this->originalDates($order, $events));

            $employee->refresh();
            $gradeBefore = $order->job_grade_date_before;
            if ($gradeBefore && $order->job_grade_date_after && !$gradeBefore->equalTo($order->job_grade_date_after)) {
                $changes += $this->events->shiftImportedGradeDate($employee, $gradeBefore->copy()->startOfDay());
            }

            AppreciationLetterUsage::where('correction_order_id', $order->id)->delete();
            $this->recalculate($employee);

            $anchor = $order->anchorLine();
            $note = "حذف أمر تصويب #{$order->id}" . ($order->order_number ? " عدد {$order->order_number}" : '')
                . ($anchor ? ": {$anchor->event_label} يرجع من {$anchor->new_date->toDateString()} إلى {$anchor->old_date->toDateString()}" : '');
            EmployeeDataCorrection::logChange($employee->id, $userId, 'correction_order_deleted', $order->id, null, $note);
            foreach ($changes as $field => [$old, $new]) {
                EmployeeDataCorrection::logChange($employee->id, $userId, $field, $old, $new, $note);
            }

            $order->delete();
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return ['success' => false, 'message' => $e->getMessage()];
        }

        return ['success' => true, 'message' => 'تم حذف أمر التصويب وإرجاع تواريخ الموظف لما قبله', 'employee_id' => $employee->id];
    }

    /**
     * index الحدث الحالي => تاريخه قبل التصويب، لكل سطر بالأمر.
     * null = حدث مفقود أو تاريخه الحالي مو تاريخ الأمر (تغيّر بعده).
     *
     * @return array<int, Carbon>|null
     */
    protected function originalDates(CorrectionOrder $order, Collection $events): ?array
    {
        $dates = [];
        foreach ($order->lines as $line) {
            $index = $events->search(fn ($ev) => match (true) {
                (bool) $line->allowance_history_id => $ev['model'] instanceof AllowanceHistory && (int) $ev['model']->id === (int) $line->allowance_history_id,
                (bool) $line->promotion_history_id => $ev['model'] instanceof PromotionHistory && (int) $ev['model']->id === (int) $line->promotion_history_id,
                default => (bool) $ev['pseudo'],
            });
            if ($index === false || $events[$index]['date']->toDateString() !== $line->new_date->toDateString()) {
                return null;
            }
            $dates[$index] = $line->old_date->copy()->startOfDay();
        }

        return $dates;
    }

    protected function recalculate(Employee $employee): void
    {
        $result = (new EmployeeRecalculationService())->recalculateSingleEmployee($employee->id);
        if (!$result['success']) {
            throw new \RuntimeException('فشل إعادة الحساب: ' . ($result['message'] ?? ''));
        }
        $employee->refresh();
    }

    protected function snapshot(Employee $employee): array
    {
        $date = fn ($value) => $value ? Carbon::parse($value)->toDateString() : null;

        return [
            'career_stage_date' => $date($employee->career_stage_date),
            'job_grade_date' => $date($employee->job_grade_date),
            'next_allowance_date' => $date($employee->next_allowance_date),
            'next_promotion_date' => $date($employee->next_promotion_date),
        ];
    }

    protected function prefix(array $values, string $suffix): array
    {
        return collect($values)->mapWithKeys(fn ($v, $k) => [$k . $suffix => $v])->all();
    }

    protected function parseDate(?string $value): ?Carbon
    {
        if (!$value) {
            return null;
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function invalid(string $message): array
    {
        return ['status' => 'invalid', 'message' => $message, 'rows' => [], 'new_dates' => []];
    }
}
