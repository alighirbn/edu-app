<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Employee;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePenalty extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'penalty_type_id',

        // ✅ حفظ الدرجة والمرحلة وقت العقوبة
        'job_grade_id_at_penalty',
        'career_stage_id_at_penalty',

        'penalty_date',
        'penalty_order_number',
        'penalty_order_date',
        'salary_cut_days',
        'salary_reduction_percentage',
        'salary_reduction_months',
        'calculated_delay_months',
        'start_date',
        'end_date',
        'status',
        'cancellation_order_number',
        'cancellation_date',
        'cancellation_reason',
        'penalty_reason',
        'notes',
    ];

    protected $casts = [
        'penalty_date' => 'date',
        'penalty_order_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'cancellation_date' => 'date',
        'salary_cut_days' => 'integer',
        'salary_reduction_percentage' => 'decimal:2',
        'salary_reduction_months' => 'integer',
        'calculated_delay_months' => 'integer',
    ];

    /**
     * الموظف
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * نوع العقوبة
     */
    public function penaltyType(): BelongsTo
    {
        return $this->belongsTo(PenaltyType::class);
    }

    /**
     * ✅ الدرجة الوظيفية وقت العقوبة
     */
    public function jobGradeAtPenalty(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Basic\Employee\Job_Grade::class, 'job_grade_id_at_penalty');
    }

    /**
     * ✅ المرحلة الوظيفية وقت العقوبة
     */
    public function careerStageAtPenalty(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Basic\Employee\Career_Stage::class, 'career_stage_id_at_penalty');
    }

    /**
     * ✅ هل العقوبة نافذة (حسب المادة 9)؟
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * ✅ هل العقوبة استنفدت أثرها؟
     */
    public function isExpired(): bool
    {
        return $this->status === 'expired';
    }

    /**
     * ✅ هل العقوبة ملغاة؟
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * ✅ إلغاء العقوبة
     */
    public function cancel(
        string $orderNumber,
        Carbon $date = null,
        string $reason = 'administrative'
    ): void {
        $this->update([
            'status' => 'cancelled',
            'cancellation_order_number' => $orderNumber,
            'cancellation_date' => $date ?? now(),
            'cancellation_reason' => $reason,
        ]);
    }

    /**
     * ✅ تحديد استنفاد الأثر
     */
    public function markAsExpired(): void
    {
        $this->update(['status' => 'expired']);
    }

    /**
     * ✅ التحقق من انتهاء أثر العقوبة
     * 
     * حسب المادة 21 أولاً: "لم يكن معاقباً أو كان معاقباً واستنفدت العقوبة أثرها"
     * العقوبة تستنفد أثرها عند انقضاء مدة التأخير
     */
    public function checkIfExpired(): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        if ($this->end_date && $this->end_date->isPast()) {
            $this->markAsExpired();
            return true;
        }

        return false;
    }

    /**
     * ✅ الحصول على عدد أشهر التأخير المتبقية
     */
    public function getRemainingDelayMonths(Carbon $fromDate = null): int
    {
        if (!$this->isActive()) {
            return 0;
        }

        $fromDate = $fromDate ?? now();

        if (!$this->end_date) {
            // لا يوجد تاريخ انتهاء محدد
            return $this->calculated_delay_months;
        }

        if ($fromDate >= $this->end_date) {
            // انتهت العقوبة
            return 0;
        }

        // حساب الأشهر المتبقية
        $monthsPassed = $this->start_date->diffInMonths($fromDate);
        $remaining = max(0, $this->calculated_delay_months - $monthsPassed);

        return (int) $remaining;
    }

    /**
     * ✅ التحقق من إمكانية إلغاء العقوبة بالشكر
     */
    public function canBeCancelledByAppreciation(): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        return $this->penaltyType->canBeCancelledByAppreciation();
    }

    /**
     * ✅ عدد الشكر المطلوب لإلغاء العقوبة
     */
    public function getAppreciationsRequiredToCancel(): int
    {
        if (!$this->canBeCancelledByAppreciation()) {
            return 0;
        }

        return $this->penaltyType->getAppreciationsRequiredToCancel();
    }

    /**
     * ✅ هل يمكن للموظف الحصول على قدم (المادة 21 أولاً)؟
     * 
     * "إذا وجه للموظف شكر... ولم يكن معاقباً أو كان معاقباً واستنفدت العقوبة أثرها"
     */
    public function blocksAppreciation(): bool
    {
        return $this->isActive();
    }

    /**
     * ✅ حساب تاريخ انتهاء أثر العقوبة
     */
    public function calculateEndDate(Carbon $nextAllowanceOrPromotionDate): Carbon
    {
        // المادة 9 أولاً: "تسري مدد التأخير اعتباراً من تاريخ استحقاق الموظف الترفيع أو الزيادة"
        return $nextAllowanceOrPromotionDate->copy()->addMonths($this->calculated_delay_months);
    }

    /**
     * ✅ الحصول على وصف كامل للعقوبة
     */
    public function getFullDescription(): string
    {
        $description = $this->penaltyType->penalty_name;

        if ($this->penaltyType->penalty_code === PenaltyType::SALARY_CUT && $this->salary_cut_days) {
            $description .= " ({$this->salary_cut_days} أيام)";
        }

        if ($this->penaltyType->penalty_code === PenaltyType::SALARY_REDUCTION) {
            $description .= " ({$this->salary_reduction_percentage}% لمدة {$this->salary_reduction_months} شهر)";
        }

        $description .= " - تأخير {$this->calculated_delay_months} شهر";

        return $description;
    }

    /**
     * ✅ Scopes
     */

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeExpired($query)
    {
        return $query->where('status', 'expired');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    public function scopeAffectsAllowance($query)
    {
        return $query->whereHas('penaltyType', function ($q) {
            $q->where('affects_allowance', true);
        });
    }

    public function scopeAffectsPromotion($query)
    {
        return $query->whereHas('penaltyType', function ($q) {
            $q->where('affects_promotion', true);
        });
    }

    /**
     * ✅ الحصول على العقوبات النافذة منذ تاريخ معين
     */
    public function scopeActiveSince($query, Carbon $date)
    {
        return $query->active()
            ->where('penalty_date', '>=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', $date);
            });
    }
}
