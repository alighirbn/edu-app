<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Employee;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePenalty extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'penalty_type_id',
        'penalty_date',
        'penalty_order_number',
        'delay_months',
        'start_date',
        'end_date',
        'is_cancelled',
        'cancellation_order_number',
        'cancellation_date',
        'notes',
    ];

    protected $casts = [
        'penalty_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'cancellation_date' => 'date',
        'is_cancelled' => 'boolean',
        'delay_months' => 'integer',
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
     * هل العقوبة نافذة؟
     */
    public function isActive(): bool
    {
        if ($this->is_cancelled) {
            return false;
        }

        if ($this->end_date && $this->end_date < now()) {
            return false;
        }

        return true;
    }

    /**
     * إلغاء العقوبة
     */
    public function cancel(string $orderNumber, $date = null): void
    {
        $this->update([
            'is_cancelled' => true,
            'cancellation_order_number' => $orderNumber,
            'cancellation_date' => $date ?? now(),
        ]);
    }
}
