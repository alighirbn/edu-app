<?php

namespace App\Models\Hr;

use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Employee\Job_Grade;
use App\Models\Basic\Employee\Career_Stage;
use App\Models\Basic\Employee\Job_Title;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class EmployeeCareerTimeline extends Model
{
    use HasFactory;

    protected $table = 'employee_career_timeline';

    protected $fillable = [
        'employee_id',
        'sequence_number',
        'event_type',
        'from_job_grade',
        'to_job_grade',
        'from_career_stage',
        'to_career_stage',
        'from_job_title',
        'to_job_title',
        'old_salary',
        'new_salary',
        'administrative_order_id',
        'order_number',
        'order_date',
        'start_date',
        'end_date',
        'original_eligibility_date',
        'adjusted_eligibility_date',
        'appreciation_letters_count',
        'appreciation_months_credited',
        'appreciation_letters_details',
        'leaves_during_stage',
        'penalties_during_stage',
        'absences_during_stage',
        'penalty_delay_months',
        'leave_delay_months',
        'absence_delay_days',
        'calculation_snapshot',
        'is_current_stage',
        'is_corrected',
        'correction_notes',
        // حقول البيانات المستوردة
        'is_imported_baseline',
        'has_prior_history',
        'imported_job_grade_date',
        'imported_career_stage_date',
        'imported_data',
    ];

    protected $casts = [
        'sequence_number' => 'integer',
        'from_job_grade' => 'integer',
        'to_job_grade' => 'integer',
        'from_career_stage' => 'integer',
        'to_career_stage' => 'integer',
        'from_job_title' => 'integer',
        'to_job_title' => 'integer',
        'old_salary' => 'decimal:2',
        'new_salary' => 'decimal:2',
        'order_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'original_eligibility_date' => 'date',
        'adjusted_eligibility_date' => 'date',
        'appreciation_letters_count' => 'integer',
        'appreciation_months_credited' => 'integer',
        'appreciation_letters_details' => 'array',
        'leaves_during_stage' => 'array',
        'penalties_during_stage' => 'array',
        'absences_during_stage' => 'array',
        'penalty_delay_months' => 'integer',
        'leave_delay_months' => 'integer',
        'absence_delay_days' => 'integer',
        'calculation_snapshot' => 'array',
        'is_current_stage' => 'boolean',
        'is_corrected' => 'boolean',
        // حقول البيانات المستوردة
        'is_imported_baseline' => 'boolean',
        'has_prior_history' => 'boolean',
        'imported_job_grade_date' => 'date',
        'imported_career_stage_date' => 'date',
        'imported_data' => 'array',
    ];

    /**
     * أنواع الأحداث
     */
    const EVENT_APPOINTMENT = 'appointment';
    const EVENT_ALLOWANCE = 'allowance';
    const EVENT_PROMOTION = 'promotion';
    const EVENT_ACADEMIC_PLACEMENT = 'academic_placement';
    const EVENT_IMPORTED_BASELINE = 'imported_baseline';

    /**
     * أسماء الأحداث بالعربية
     */
    const EVENT_NAMES = [
        self::EVENT_APPOINTMENT => 'تعيين',
        self::EVENT_ALLOWANCE => 'علاوة',
        self::EVENT_PROMOTION => 'ترفيع',
        self::EVENT_ACADEMIC_PLACEMENT => 'توظيف أكاديمي',
        self::EVENT_IMPORTED_BASELINE => 'نقطة بداية مستوردة',
    ];

    // ==================== العلاقات ====================

    /**
     * الموظف
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * الدرجة السابقة
     */
    public function fromJobGrade(): BelongsTo
    {
        return $this->belongsTo(Job_Grade::class, 'from_job_grade');
    }

    /**
     * الدرجة الجديدة
     */
    public function toJobGrade(): BelongsTo
    {
        return $this->belongsTo(Job_Grade::class, 'to_job_grade');
    }

    /**
     * المرحلة السابقة
     */
    public function fromCareerStage(): BelongsTo
    {
        return $this->belongsTo(Career_Stage::class, 'from_career_stage');
    }

    /**
     * المرحلة الجديدة
     */
    public function toCareerStage(): BelongsTo
    {
        return $this->belongsTo(Career_Stage::class, 'to_career_stage');
    }

    /**
     * العنوان الوظيفي السابق
     */
    public function fromJobTitle(): BelongsTo
    {
        return $this->belongsTo(Job_Title::class, 'from_job_title');
    }

    /**
     * العنوان الوظيفي الجديد
     */
    public function toJobTitle(): BelongsTo
    {
        return $this->belongsTo(Job_Title::class, 'to_job_title');
    }

    /**
     * الأمر الإداري
     */
    public function administrativeOrder(): BelongsTo
    {
        return $this->belongsTo(AdministrativeOrder::class);
    }

    /**
     * المرحلة السابقة في المسار
     */
    public function previousStage(): ?self
    {
        return self::where('employee_id', $this->employee_id)
            ->where('sequence_number', $this->sequence_number - 1)
            ->first();
    }

    /**
     * المرحلة التالية في المسار
     */
    public function nextStage(): ?self
    {
        return self::where('employee_id', $this->employee_id)
            ->where('sequence_number', $this->sequence_number + 1)
            ->first();
    }

    // ==================== Scopes ====================

    /**
     * فلترة حسب الموظف
     */
    public function scopeForEmployee(Builder $query, int $employeeId): Builder
    {
        return $query->where('employee_id', $employeeId);
    }

    /**
     * المرحلة الحالية فقط
     */
    public function scopeCurrentStage(Builder $query): Builder
    {
        return $query->where('is_current_stage', true);
    }

    /**
     * فلترة حسب نوع الحدث
     */
    public function scopeOfType(Builder $query, string $eventType): Builder
    {
        return $query->where('event_type', $eventType);
    }

    /**
     * فلترة حسب نطاق زمني
     */
    public function scopeInDateRange(Builder $query, Carbon $from, Carbon $to): Builder
    {
        return $query->where('start_date', '>=', $from)
            ->where(function ($q) use ($to) {
                $q->where('end_date', '<=', $to)
                    ->orWhereNull('end_date');
            });
    }

    /**
     * ترتيب حسب التسلسل
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sequence_number');
    }

    /**
     * السجلات المستوردة فقط
     */
    public function scopeImportedBaseline(Builder $query): Builder
    {
        return $query->where('is_imported_baseline', true);
    }

    /**
     * السجلات التي لها تاريخ سابق
     */
    public function scopeWithPriorHistory(Builder $query): Builder
    {
        return $query->where('has_prior_history', true);
    }

    /**
     * السجلات بدون تاريخ سابق (مستوردة)
     */
    public function scopeWithoutPriorHistory(Builder $query): Builder
    {
        return $query->where('has_prior_history', false);
    }

    // ==================== Accessors ====================

    /**
     * مدة المرحلة بالأشهر
     */
    public function getDurationInMonthsAttribute(): ?int
    {
        if (!$this->start_date || !$this->end_date) {
            return null;
        }

        return $this->start_date->diffInMonths($this->end_date);
    }

    /**
     * نوع الحدث بالعربية
     */
    public function getEventTypeNameAttribute(): string
    {
        return self::EVENT_NAMES[$this->event_type] ?? $this->event_type;
    }

    /**
     * مجموع أشهر التأخير الكلي
     */
    public function getTotalDelayMonthsAttribute(): int
    {
        return $this->penalty_delay_months + $this->leave_delay_months;
    }

    /**
     * الفرق بين الراتب القديم والجديد
     */
    public function getSalaryDifferenceAttribute(): float
    {
        return ($this->new_salary ?? 0) - ($this->old_salary ?? 0);
    }

    /**
     * هل تم تقديم تاريخ الاستحقاق؟
     */
    public function getIsAdvancedAttribute(): bool
    {
        if (!$this->original_eligibility_date || !$this->adjusted_eligibility_date) {
            return false;
        }

        return $this->adjusted_eligibility_date->lt($this->original_eligibility_date);
    }

    /**
     * هل تم تأخير تاريخ الاستحقاق؟
     */
    public function getIsDelayedAttribute(): bool
    {
        if (!$this->original_eligibility_date || !$this->adjusted_eligibility_date) {
            return false;
        }

        return $this->adjusted_eligibility_date->gt($this->original_eligibility_date);
    }

    /**
     * هل هذا السجل نقطة بداية مستوردة؟
     */
    public function getIsBaselineAttribute(): bool
    {
        return $this->is_imported_baseline || $this->event_type === self::EVENT_IMPORTED_BASELINE;
    }

    /**
     * تاريخ دخول الدرجة (مع Fallback للبيانات المستوردة)
     */
    public function getEffectiveJobGradeDateAttribute(): ?Carbon
    {
        // إذا كان هناك ترفيع سابق في المسار
        $previousPromotion = self::where('employee_id', $this->employee_id)
            ->where('sequence_number', '<', $this->sequence_number)
            ->where('event_type', self::EVENT_PROMOTION)
            ->orderByDesc('sequence_number')
            ->first();

        if ($previousPromotion && $previousPromotion->start_date) {
            return $previousPromotion->start_date;
        }

        // Fallback: استخدم التاريخ المستورد
        if ($this->imported_job_grade_date) {
            return $this->imported_job_grade_date;
        }

        // Fallback أخير: من بيانات الموظف
        return $this->employee?->job_grade_date ? Carbon::parse($this->employee->job_grade_date) : null;
    }

    // ==================== Methods ====================

    /**
     * الحصول على تفاصيل كتب الشكر بشكل مفصل
     */
    public function getAppreciationLettersDetails(): array
    {
        return $this->appreciation_letters_details ?? [];
    }

    /**
     * الحصول على تفاصيل الإجازات
     */
    public function getLeavesDetails(): array
    {
        return $this->leaves_during_stage ?? [];
    }

    /**
     * الحصول على تفاصيل العقوبات
     */
    public function getPenaltiesDetails(): array
    {
        return $this->penalties_during_stage ?? [];
    }

    /**
     * الحصول على تفاصيل الغيابات
     */
    public function getAbsencesDetails(): array
    {
        return $this->absences_during_stage ?? [];
    }

    /**
     * تحديد هذه المرحلة كالمرحلة الحالية
     */
    public function markAsCurrentStage(): void
    {
        // إزالة العلامة من جميع مراحل الموظف
        self::where('employee_id', $this->employee_id)
            ->where('id', '!=', $this->id)
            ->update(['is_current_stage' => false]);

        $this->is_current_stage = true;
        $this->save();
    }

    /**
     * تعليم المرحلة كمصححة
     */
    public function markAsCorrected(?string $notes = null): void
    {
        $this->is_corrected = true;
        $this->correction_notes = $notes;
        $this->save();
    }

    /**
     * الحصول على الرقم التسلسلي التالي للموظف
     */
    public static function getNextSequenceNumber(int $employeeId): int
    {
        $maxSequence = self::where('employee_id', $employeeId)->max('sequence_number');
        return ($maxSequence ?? 0) + 1;
    }

    /**
     * البحث عن المرحلة التي تحتوي على تاريخ معين
     */
    public static function findStageByDate(int $employeeId, Carbon $date): ?self
    {
        return self::where('employee_id', $employeeId)
            ->where('start_date', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->where('end_date', '>=', $date)
                    ->orWhereNull('end_date');
            })
            ->first();
    }

    /**
     * البحث عن المرحلة حسب الدرجة والمرحلة
     */
    public static function findStageByGradeAndStage(
        int $employeeId,
        int $jobGradeId,
        int $careerStageId
    ): ?self {
        return self::where('employee_id', $employeeId)
            ->where('to_job_grade', $jobGradeId)
            ->where('to_career_stage', $careerStageId)
            ->first();
    }
}
