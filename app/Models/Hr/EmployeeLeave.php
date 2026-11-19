<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Employee;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeLeave extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'start_date',
        'end_date',

        // ✅ الدرجة والمرحلة وقت الإجازة
        'job_grade_id_at_leave',
        'career_stage_id_at_leave',

        // ✅ حقول الانفكاك
        'release_date',
        'release_order_number',
        'release_order_date',

        // حقول المباشرة
        'return_date',
        'return_order_number',
        'return_order_date',

        'status',
        'leave_order_number',
        'leave_order_date',
        'excluded_days',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'release_date' => 'date',
        'release_order_date' => 'date',
        'return_date' => 'date',
        'leave_order_date' => 'date',
        'return_order_date' => 'date',
        'excluded_days' => 'integer',
    ];

    /**
     * الموظف
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * نوع الإجازة
     */
    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    /**
     * فترات الإجازات اللي كتب الشكر خلالها ما تمنح قدم (`LeaveType.appreciation_credit = false`).
     * الفترة من الانفكاك لحد المباشرة (يوم المباشرة خارجها)، وبدون مباشرة = مفتوحة.
     *
     * @return array<int, array<int, array{0: Carbon, 1: ?Carbon}>> [employee_id => [[from, to], ...]]
     */
    public static function noAppreciationCreditPeriods(array $employeeIds): array
    {
        $result = [];

        if (empty($employeeIds)) {
            return $result;
        }

        static::query()
            ->whereIn('employee_id', $employeeIds)
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('release_date')
            ->whereHas('leaveType', fn ($q) => $q->where('appreciation_credit', false))
            ->get(['employee_id', 'release_date', 'return_date'])
            ->each(function ($leave) use (&$result) {
                $result[$leave->employee_id][] = [
                    $leave->release_date->copy()->startOfDay(),
                    $leave->return_date?->copy()->startOfDay(),
                ];
            });

        return $result;
    }

    /**
     * هل التاريخ داخل وحدة من الفترات (من noAppreciationCreditPeriods)؟
     */
    public static function dateInPeriods($date, array $periods): bool
    {
        if (!$date || empty($periods)) {
            return false;
        }

        $day = Carbon::parse($date)->startOfDay();

        foreach ($periods as [$from, $to]) {
            if ($day->gte($from) && (!$to || $day->lt($to))) {
                return true;
            }
        }

        return false;
    }

    /**
     * هل كتاب الشكر بهذا التاريخ صدر خلال إجازة لا تمنح قدم للموظف؟
     */
    public static function blocksAppreciationCredit(int $employeeId, $date): bool
    {
        return static::dateInPeriods($date, static::noAppreciationCreditPeriods([$employeeId])[$employeeId] ?? []);
    }

    /**
     * هل الإجازة جارية؟
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * هل الإجازة منتهية؟
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * هل الإجازة ملغاة؟
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * هل تم إصدار أمر الانفكاك؟
     */
    public function hasReleaseOrder(): bool
    {
        return !is_null($this->release_date);
    }

    /**
     * هل في انتظار الانفكاك؟
     */
    public function isPendingRelease(): bool
    {
        return $this->isActive() && is_null($this->release_date);
    }

    /**
     * هل انفك ولم يباشر بعد؟
     */
    public function isReleasedNotReturned(): bool
    {
        return $this->isActive() && !is_null($this->release_date) && is_null($this->return_date);
    }

    /**
     * ✅ حساب مدة الإجازة بالأيام
     * من تاريخ الانفكاك إلى المباشرة (أو الآن)
     */
    public function getDurationInDays(): int
    {
        // إذا لم يصدر انفكاك بعد، لا توجد مدة فعلية
        if (!$this->release_date) {
            return 0;
        }

        $endDate = $this->return_date ?? now();
        return $this->release_date->diffInDays($endDate);
    }

    /**
     * ✅ حساب مدة الإجازة بالأشهر
     * من تاريخ الانفكاك إلى المباشرة (أو الآن)
     */
    public function getDurationInMonths(): float
    {
        // إذا لم يصدر انفكاك بعد، لا توجد مدة فعلية
        if (!$this->release_date) {
            return 0;
        }

        $endDate = $this->return_date ?? now();
        return round($this->release_date->diffInMonths($endDate, true), 2);
    }

    /**
     * ✅ حساب الأيام الفعلية المستثناة (المؤثرة على الخدمة)
     * من تاريخ الانفكاك إلى المباشرة
     */
    public function getExcludedDays(): int
    {
        if (!$this->leaveType->affectsAllowance() && !$this->leaveType->affectsPromotion()) {
            return 0; // إجازة لا تؤثر
        }

        // إذا لم يصدر انفكاك بعد، لا يوجد تأثير فعلي
        if (!$this->release_date) {
            return 0;
        }

        return $this->excluded_days > 0 ? $this->excluded_days : $this->getDurationInDays();
    }

    /**
     * ✅ حساب الأشهر المستثناة (المؤثرة على الخدمة)
     * من تاريخ الانفكاك إلى المباشرة
     */
    public function getExcludedMonths(): float
    {
        if (!$this->leaveType->affectsAllowance() && !$this->leaveType->affectsPromotion()) {
            return 0;
        }

        // إذا لم يصدر انفكاك بعد، لا يوجد تأثير فعلي
        if (!$this->release_date) {
            return 0;
        }

        return round($this->getExcludedDays() / 30, 2);
    }

    /**
     * ✅ الحصول على تاريخ بداية التأثير الفعلي
     * (تاريخ الانفكاك وليس بداية الإجازة)
     */
    public function getEffectiveStartDate(): ?Carbon
    {
        return $this->release_date;
    }

    /**
     * ✅ الحصول على تاريخ نهاية التأثير الفعلي
     * (تاريخ المباشرة أو end_date أو الآن)
     */
    public function getEffectiveEndDate(): Carbon
    {
        return $this->return_date ?? $this->end_date ?? now();
    }

    /**
     * ✅ تسجيل الانفكاك
     */
    public function recordRelease(
        Carbon $releaseDate,
        string $orderNumber,
        Carbon $orderDate
    ): void {
        $this->update([
            'release_date' => $releaseDate,
            'release_order_number' => $orderNumber,
            'release_order_date' => $orderDate,
            // الإجازة تبقى active حتى المباشرة
        ]);
    }

    /**
     * تسجيل المباشرة
     */
    public function recordReturn(
        Carbon $returnDate,
        string $orderNumber,
        Carbon $orderDate
    ): void {
        $this->update([
            'return_date' => $returnDate,
            'return_order_number' => $orderNumber,
            'return_order_date' => $orderDate,
            'status' => 'completed',
        ]);
    }

    /**
     * إلغاء الإجازة
     */
    public function cancel(string $notes = null): void
    {
        $this->update([
            'status' => 'cancelled',
            'notes' => $notes ?? $this->notes,
        ]);
    }

    /**
     * Scope للإجازات الجارية
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope للإجازات المنتهية
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope للإجازات التي تؤثر على العلاوة
     */
    public function scopeAffectingAllowance($query)
    {
        return $query->whereHas('leaveType', function ($q) {
            $q->affectingAllowance();
        });
    }

    /**
     * Scope للإجازات التي تؤثر على الترفيع
     */
    public function scopeAffectingPromotion($query)
    {
        return $query->whereHas('leaveType', function ($q) {
            $q->affectingPromotion();
        });
    }

    /**
     * ✅ الحصول على الإجازات المؤثرة في فترة معينة
     * الآن يستخدم release_date بدلاً من start_date
     *
     * @param int $employeeId معرف الموظف
     * @param Carbon $fromDate تاريخ البداية
     * @param Carbon $toDate تاريخ النهاية
     * @param string $affectsType نوع التأثير ('allowance', 'promotion', 'both')
     * @param int|null $jobGradeId فلترة بالدرجة (null = بدون فلترة)
     * @param int|null $careerStageId فلترة بالمرحلة (null = بدون فلترة)
     */
    public static function getAffectingLeavesBetween(
        int $employeeId,
        Carbon $fromDate,
        Carbon $toDate,
        string $affectsType = 'both',
        ?int $jobGradeId = null,
        ?int $careerStageId = null
    ) {
        $query = self::where('employee_id', $employeeId)
            ->where(function ($q) use ($fromDate, $toDate) {
                $q->where(function ($q2) use ($fromDate, $toDate) {
                    // الإجازات التي صدر لها انفكاك وتتداخل مع الفترة
                    $q2->whereNotNull('release_date')
                        ->where(function ($q3) use ($fromDate, $toDate) {
                            $q3->whereBetween('release_date', [$fromDate, $toDate])
                                ->orWhereBetween('return_date', [$fromDate, $toDate])
                                ->orWhere(function ($q4) use ($fromDate, $toDate) {
                                    $q4->where('release_date', '<=', $fromDate)
                                        ->where(function ($q5) use ($toDate) {
                                            $q5->where('return_date', '>=', $toDate)
                                                ->orWhereNull('return_date');
                                        });
                                });
                        });
                });
            })
            ->whereIn('status', ['active', 'completed']);

        // فلترة بالدرجة (مع شمل البيانات القديمة null للتوافق)
        if ($jobGradeId !== null) {
            $query->where(function ($q) use ($jobGradeId) {
                $q->where('job_grade_id_at_leave', $jobGradeId)
                  ->orWhereNull('job_grade_id_at_leave');
            });
        }

        // فلترة بالمرحلة (مع شمل البيانات القديمة null للتوافق)
        if ($careerStageId !== null) {
            $query->where(function ($q) use ($careerStageId) {
                $q->where('career_stage_id_at_leave', $careerStageId)
                  ->orWhereNull('career_stage_id_at_leave');
            });
        }

        if ($affectsType === 'allowance') {
            $query->affectingAllowance();
        } elseif ($affectsType === 'promotion') {
            $query->affectingPromotion();
        } else {
            $query->whereHas('leaveType', function ($q) {
                $q->where('affects_service', '!=', 'none');
            });
        }

        return $query->with('leaveType')->get();
    }
}
