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
        'return_date',
        'status',
        'leave_order_number',
        'leave_order_date',
        'return_order_number',
        'return_order_date',
        'excluded_days',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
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
     * حساب مدة الإجازة بالأيام
     */
    public function getDurationInDays(): int
    {
        $endDate = $this->return_date ?? $this->end_date ?? now();
        return $this->start_date->diffInDays($endDate);
    }

    /**
     * حساب مدة الإجازة بالأشهر
     */
    public function getDurationInMonths(): float
    {
        $endDate = $this->return_date ?? $this->end_date ?? now();
        return round($this->start_date->diffInMonths($endDate, true), 2);
    }

    /**
     * حساب الأيام الفعلية المستثناة (المؤثرة على الخدمة)
     */
    public function getExcludedDays(): int
    {
        if (!$this->leaveType->affectsAllowance() && !$this->leaveType->affectsPromotion()) {
            return 0; // إجازة لا تؤثر
        }

        return $this->excluded_days > 0 ? $this->excluded_days : $this->getDurationInDays();
    }

    /**
     * حساب الأشهر المستثناة (المؤثرة على الخدمة)
     */
    public function getExcludedMonths(): float
    {
        if (!$this->leaveType->affectsAllowance() && !$this->leaveType->affectsPromotion()) {
            return 0; // إجازة لا تؤثر
        }

        return round($this->getExcludedDays() / 30, 2);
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
     * الحصول على الإجازات المؤثرة في فترة معينة
     */
    public static function getAffectingLeavesBetween(
        int $employeeId,
        Carbon $fromDate,
        Carbon $toDate,
        string $affectsType = 'both' // 'allowance', 'promotion', 'both'
    ) {
        $query = self::where('employee_id', $employeeId)
            ->where(function ($q) use ($fromDate, $toDate) {
                $q->whereBetween('start_date', [$fromDate, $toDate])
                    ->orWhereBetween('end_date', [$fromDate, $toDate])
                    ->orWhere(function ($q2) use ($fromDate, $toDate) {
                        $q2->where('start_date', '<=', $fromDate)
                            ->where(function ($q3) use ($toDate) {
                                $q3->where('end_date', '>=', $toDate)
                                    ->orWhereNull('end_date');
                            });
                    });
            })
            ->whereIn('status', ['active', 'completed']);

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
