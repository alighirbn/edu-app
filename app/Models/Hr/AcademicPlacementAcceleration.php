<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Career_Stage;
use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Employee\Job_Grade;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * نموذج التسريع الخاص باحتساب الشهادات الأولية وفق قرار (103)
 *
 * آلية التسريع:
 * - الترقية كل سنتين إلى الدرجة التالية / المرحلة الأولى
 * - يشترط اشتراك الموظف في دورة تدريبية أصولية
 * - يستمر التسريع إلى حين وصول الموظف إلى الدرجة والمرحلة السابقة
 */
class AcademicPlacementAcceleration extends Model
{
    use HasFactory;

    protected $table = 'academic_placement_accelerations';

    protected $fillable = [
        'employee_id',
        'academic_placement_order_detail_id',
        'academic_placement_order_id',
        'acceleration_step',
        'from_job_grade',
        'to_job_grade',
        'from_career_stage',
        'to_career_stage',
        'from_salary',
        'to_salary',
        'eligibility_date',
        'execution_date',
        'training_course_completed',
        'training_course_id',
        'status',
        'executed_by',
        'notes',
    ];

    protected $casts = [
        'from_salary' => 'decimal:2',
        'to_salary' => 'decimal:2',
        'eligibility_date' => 'date',
        'execution_date' => 'date',
        'training_course_completed' => 'boolean',
    ];

    // ========== Relationships ==========

    /**
     * الموظف
     */
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * تفاصيل أمر احتساب الشهادة
     */
    public function orderDetail()
    {
        return $this->belongsTo(AcademicPlacementOrderDetail::class, 'academic_placement_order_detail_id');
    }

    /**
     * أمر احتساب الشهادة
     */
    public function order()
    {
        return $this->belongsTo(AcademicPlacementOrder::class, 'academic_placement_order_id');
    }

    /**
     * الدورة التدريبية
     */
    public function trainingCourse()
    {
        return $this->belongsTo(TrainingCourse::class, 'training_course_id');
    }

    /**
     * الدرجة القديمة
     */
    public function fromJobGrade()
    {
        return $this->belongsTo(Job_Grade::class, 'from_job_grade');
    }

    /**
     * الدرجة الجديدة
     */
    public function toJobGrade()
    {
        return $this->belongsTo(Job_Grade::class, 'to_job_grade');
    }

    /**
     * المرحلة القديمة
     */
    public function fromCareerStage()
    {
        return $this->belongsTo(Career_Stage::class, 'from_career_stage');
    }

    /**
     * المرحلة الجديدة
     */
    public function toCareerStage()
    {
        return $this->belongsTo(Career_Stage::class, 'to_career_stage');
    }

    /**
     * منفذ الترقية
     */
    public function executor()
    {
        return $this->belongsTo(\App\Models\User::class, 'executed_by');
    }

    // ========== Scopes ==========

    /**
     * الترقيات المعلقة (بانتظار التاريخ)
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * الترقيات المستحقة (حان موعدها)
     */
    public function scopeEligible($query)
    {
        return $query->where('status', 'eligible')
            ->orWhere(function ($q) {
                $q->where('status', 'pending')
                    ->where('eligibility_date', '<=', now());
            });
    }

    /**
     * الترقيات المنفذة
     */
    public function scopeExecuted($query)
    {
        return $query->where('status', 'executed');
    }

    /**
     * الترقيات الملغاة
     */
    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    /**
     * الترقيات التي أكملت الدورة التدريبية
     */
    public function scopeTrainingCompleted($query)
    {
        return $query->where('training_course_completed', true);
    }

    /**
     * الترقيات التي لم تكمل الدورة التدريبية
     */
    public function scopeTrainingPending($query)
    {
        return $query->where('training_course_completed', false);
    }

    // ========== Helper Methods ==========

    /**
     * هل الترقية معلقة؟
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * هل الترقية مستحقة؟
     */
    public function isEligible(): bool
    {
        return $this->status === 'eligible' ||
            ($this->status === 'pending' && $this->eligibility_date <= now());
    }

    /**
     * هل الترقية منفذة؟
     */
    public function isExecuted(): bool
    {
        return $this->status === 'executed';
    }

    /**
     * هل الترقية ملغاة؟
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * هل أكملت الدورة التدريبية؟
     */
    public function hasCompletedTraining(): bool
    {
        return $this->training_course_completed;
    }

    /**
     * هل جاهزة للتنفيذ؟ (مستحقة وأكملت الدورة)
     */
    public function isReadyForExecution(): bool
    {
        return $this->isEligible() && $this->hasCompletedTraining();
    }

    /**
     * الحصول على عدد الأيام المتبقية للاستحقاق
     */
    public function daysUntilEligible(): int
    {
        if ($this->eligibility_date <= now()) {
            return 0;
        }

        return now()->diffInDays($this->eligibility_date);
    }

    /**
     * الحصول على وصف حالة الترقية
     */
    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'بانتظار التاريخ',
            'eligible' => 'مستحق',
            'executed' => 'منفذ',
            'cancelled' => 'ملغى',
            default => 'غير معروف',
        };
    }
}
