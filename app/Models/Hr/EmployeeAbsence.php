<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Employee;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeAbsence extends Model
{
    protected $fillable = [
        'employee_id',

        // ✅ حفظ الدرجة والمرحلة وقت الغياب
        'job_grade_id_at_absence',
        'career_stage_id_at_absence',

        'start_date',
        'end_date',
        'excluded_dates',
        'absence_order_number',
        'absence_order_date',
        'status',
        'cancellation_order_number',
        'cancellation_order_date',
        'cancellation_reason',
        'total_days',
        'excluded_months',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'absence_order_date' => 'date',
        'cancellation_order_date' => 'date',
        'excluded_dates' => 'array',
        'total_days' => 'integer',
        'excluded_months' => 'float',
    ];

    // ========== العلاقات ==========

    /**
     * علاقة الموظف
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * ✅ الدرجة الوظيفية وقت الغياب
     */
    public function jobGradeAtAbsence(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Basic\Employee\Job_Grade::class, 'job_grade_id_at_absence');
    }

    /**
     * ✅ المرحلة الوظيفية وقت الغياب
     */
    public function careerStageAtAbsence(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Basic\Employee\Career_Stage::class, 'career_stage_id_at_absence');
    }

    // ========== دوال الحالة ==========

    /**
     * هل الغياب نشط؟
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * هل الغياب منتهي؟
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * هل الغياب ملغي؟
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    // ========== دوال الحسابات ==========

    /**
     * الحصول على جميع الأيام بين start_date و end_date
     */
    public function getAllDatesInRange(): array
    {
        if (!$this->start_date || !$this->end_date) {
            return [];
        }

        $dates = [];
        $current = $this->start_date->copy();
        $end = $this->end_date;

        while ($current->lte($end)) {
            $dates[] = $current->format('Y-m-d');
            $current->addDay();
        }

        return $dates;
    }

    /**
     * الحصول على مصفوفة الأيام المستثناة
     */
    public function getExcludedDatesArray(): array
    {
        if (!$this->excluded_dates) {
            return [];
        }

        // إذا كانت مصفوفة بالفعل (من الـ cast)
        if (is_array($this->excluded_dates)) {
            return $this->excluded_dates;
        }

        // إذا كانت string JSON
        if (is_string($this->excluded_dates)) {
            return json_decode($this->excluded_dates, true) ?? [];
        }

        return [];
    }

    /**
     * تعيين الأيام المستثناة
     */
    public function setExcludedDates(array $dates): void
    {
        $this->excluded_dates = $dates;
    }

    /**
     * التحقق من استثناء يوم معين
     */
    public function isDateExcluded($date): bool
    {
        if ($date instanceof Carbon) {
            $date = $date->format('Y-m-d');
        }

        $excludedDates = $this->getExcludedDatesArray();
        return in_array($date, $excludedDates);
    }

    /**
     * حساب إجمالي أيام الغياب الفعلية (بعد استثناء الأيام)
     */
    public function calculateTotalDays(): int
    {
        if (!$this->start_date || !$this->end_date) {
            return 0;
        }

        // إجمالي الأيام بين التاريخين (+ 1 لحساب اليوم الأول)
        $totalDays = $this->start_date->diffInDays($this->end_date) + 1;

        // طرح عدد الأيام المستثناة
        $excludedCount = count($this->getExcludedDatesArray());

        return max(0, $totalDays - $excludedCount);
    }

    /**
     * حساب الأشهر المستثناة (من الأيام الفعلية)
     * كل 30 يوم = شهر واحد
     */
    public function calculateExcludedMonths(): float
    {
        if ($this->isCancelled()) {
            return 0; // الغياب الملغي لا تأثير له
        }

        $days = $this->total_days > 0 ? $this->total_days : $this->calculateTotalDays();
        return round($days / 30, 2);
    }

    /**
     * الحصول على عدد الأيام المستثناة (المؤثرة)
     */
    public function getExcludedDays(): int
    {
        if ($this->isCancelled()) {
            return 0; // الملغي لا يؤثر
        }

        return $this->total_days > 0 ? $this->total_days : $this->calculateTotalDays();
    }

    /**
     * الحصول على عدد الأشهر المستثناة
     */
    public function getExcludedMonths(): float
    {
        if ($this->isCancelled()) {
            return 0;
        }

        return $this->excluded_months > 0 ? $this->excluded_months : $this->calculateExcludedMonths();
    }

    /**
     * تاريخ بداية التأثير الفعلي
     */
    public function getEffectiveStartDate(): ?Carbon
    {
        return $this->start_date;
    }

    /**
     * تاريخ نهاية التأثير الفعلي
     */
    public function getEffectiveEndDate(): ?Carbon
    {
        return $this->end_date;
    }

    // ========== عمليات الحالة ==========

    /**
     * إنهاء الغياب
     */
    public function complete(): void
    {
        $this->update([
            'status' => 'completed',
        ]);
    }

    /**
     * إلغاء الغياب بأمر إداري
     */
    public function cancel(
        string $orderNumber,
        Carbon $orderDate,
        ?string $reason = null
    ): void {
        $this->update([
            'status' => 'cancelled',
            'cancellation_order_number' => $orderNumber,
            'cancellation_order_date' => $orderDate,
            'cancellation_reason' => $reason,
        ]);
    }

    // ========== Scopes ==========

    /**
     * Scope للغيابات النشطة
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope للغيابات المنتهية
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope للغيابات الملغاة
     */
    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    // ========== دوال ثابتة ==========

    /**
     * الحصول على الغيابات المؤثرة في فترة معينة
     *
     * @param int $employeeId معرف الموظف
     * @param Carbon $fromDate تاريخ البداية
     * @param Carbon $toDate تاريخ النهاية
     * @param int|null $jobGradeId فلترة بالدرجة (null = بدون فلترة)
     * @param int|null $careerStageId فلترة بالمرحلة (null = بدون فلترة)
     */
    public static function getAffectingAbsencesBetween(
        int $employeeId,
        Carbon $fromDate,
        Carbon $toDate,
        ?int $jobGradeId = null,
        ?int $careerStageId = null
    ) {
        $query = self::where('employee_id', $employeeId)
            ->where(function ($q) use ($fromDate, $toDate) {
                // الغياب يبدأ أو ينتهي في الفترة المطلوبة
                $q->whereBetween('start_date', [$fromDate, $toDate])
                    ->orWhereBetween('end_date', [$fromDate, $toDate])
                    // أو الغياب يشمل الفترة بالكامل
                    ->orWhere(function ($q2) use ($fromDate, $toDate) {
                        $q2->where('start_date', '<=', $fromDate)
                            ->where('end_date', '>=', $toDate);
                    });
            })
            // الملغي لا يؤثر
            ->whereIn('status', ['active', 'completed']);

        // فلترة بالدرجة (مع شمل البيانات القديمة null للتوافق)
        if ($jobGradeId !== null) {
            $query->where(function ($q) use ($jobGradeId) {
                $q->where('job_grade_id_at_absence', $jobGradeId)
                  ->orWhereNull('job_grade_id_at_absence');
            });
        }

        // فلترة بالمرحلة (مع شمل البيانات القديمة null للتوافق)
        if ($careerStageId !== null) {
            $query->where(function ($q) use ($careerStageId) {
                $q->where('career_stage_id_at_absence', $careerStageId)
                  ->orWhereNull('career_stage_id_at_absence');
            });
        }

        return $query->orderBy('start_date', 'asc')->get();
    }
}
