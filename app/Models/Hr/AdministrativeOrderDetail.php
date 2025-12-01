<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Employee;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdministrativeOrderDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'administrative_order_id',
        'employee_id',
        'from_career_stage',
        'to_career_stage',
        'from_job_grade',
        'to_job_grade',
        'old_salary',
        'new_salary',
        'eligibility_date',
        'calculation_details',
        'status',
        'notes',
    ];

    protected $casts = [
        'eligibility_date' => 'date',
        'calculation_details' => 'array',
        'old_salary' => 'decimal:2',
        'new_salary' => 'decimal:2',
    ];

    /**
     * الأمر الإداري
     */
    public function administrativeOrder(): BelongsTo
    {
        return $this->belongsTo(AdministrativeOrder::class);
    }

    /**
     * الموظف
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * هل نُفذ؟
     */
    public function isExecuted(): bool
    {
        return $this->status === 'executed';
    }

    /**
     * هل معلق؟
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * هل ملغي؟
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * تنفيذ التفصيل
     */
    public function markAsExecuted(): void
    {
        $this->update(['status' => 'executed']);
    }

    /**
     * إلغاء التفصيل
     */
    public function cancel($notes = null): void
    {
        $this->update([
            'status' => 'cancelled',
            'notes' => $notes ?? $this->notes,
        ]);
    }

    /**
     * الحصول على نوع التغيير
     */
    public function getChangeTypeAttribute(): string
    {
        if ($this->administrativeOrder->order_type === 'allowance') {
            return "من المرحلة {$this->from_career_stage} إلى {$this->to_career_stage}";
        }

        return "من الدرجة {$this->from_job_grade} إلى {$this->to_job_grade}";
    }

    /**
     * فرق الراتب
     */
    public function getSalaryDifferenceAttribute(): float
    {
        return $this->new_salary - $this->old_salary;
    }
}
