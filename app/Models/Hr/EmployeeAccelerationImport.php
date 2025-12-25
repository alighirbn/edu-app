<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Academic_Achievement;
use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Employee\Job_Title;
use App\Models\HR\AcademicPlacementOrder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * نموذج بيانات التسريع المستوردة من الملاحظات
 *
 * يستخدم لحفظ بيانات التسريع (قرار 103) المستخرجة من ملاحظات الموظفين
 * أثناء عملية الاستيراد، ليتم مراجعتها ومعالجتها لاحقاً
 */
class EmployeeAccelerationImport extends Model
{
    use HasFactory;

    protected $table = 'employee_acceleration_imports';

    protected $fillable = [
        'employee_id',
        'graduation_date',
        'training_order_number',
        'training_date',
        'notes',
        'status',
        'processed_at',
        'processed_by',
        // حقول الاحتساب
        'academic_achievement_id',
        'extracted_job_title_id',
        'current_job_grade_id',
        'current_career_stage_id',
        'old_salary',
        'target_job_grade_id',
        'target_career_stage_id',
        'academic_placement_order_id',
    ];

    protected $casts = [
        'graduation_date' => 'date',
        'training_date' => 'date',
        'processed_at' => 'datetime',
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
     * المستخدم الذي قام بالمعالجة
     */
    public function processedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'processed_by');
    }

    /**
     * الشهادة الأكاديمية المستخرجة
     */
    public function academicAchievement()
    {
        return $this->belongsTo(Academic_Achievement::class);
    }

    /**
     * العنوان الوظيفي المستخرج
     */
    public function extractedJobTitle()
    {
        return $this->belongsTo(Job_Title::class, 'extracted_job_title_id');
    }

    /**
     * الدرجة الوظيفية الحالية للموظف (قبل التسريع)
     */
    public function currentJobGrade()
    {
        return $this->belongsTo(\App\Models\Basic\Employee\Job_Grade::class, 'current_job_grade_id');
    }

    /**
     * المرحلة الوظيفية الحالية للموظف (قبل التسريع)
     */
    public function currentCareerStage()
    {
        return $this->belongsTo(\App\Models\Basic\Employee\Career_Stage::class, 'current_career_stage_id');
    }

    /**
     * الدرجة الوظيفية المستهدفة (بعد التسريع)
     */
    public function targetJobGrade()
    {
        return $this->belongsTo(\App\Models\Basic\Employee\Job_Grade::class, 'target_job_grade_id');
    }

    /**
     * المرحلة الوظيفية المستهدفة (بعد التسريع)
     */
    public function targetCareerStage()
    {
        return $this->belongsTo(\App\Models\Basic\Employee\Career_Stage::class, 'target_career_stage_id');
    }

    /**
     * أمر الاحتساب المرتبط
     */
    public function academicPlacementOrder()
    {
        return $this->belongsTo(AcademicPlacementOrder::class);
    }

    // ========== Scopes ==========

    /**
     * السجلات المعلقة (بانتظار المعالجة)
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * السجلات المعالجة
     */
    public function scopeProcessed($query)
    {
        return $query->where('status', 'processed');
    }

    /**
     * السجلات الجاهزة للمعالجة (معلقة ولديها جميع البيانات المطلوبة)
     */
    public function scopeReady($query)
    {
        return $query->pending()
            ->whereNotNull('graduation_date')
            ->whereNotNull('academic_achievement_id')
            ->whereNotNull('extracted_job_title_id')
            ->whereNotNull('current_job_grade_id')
            ->whereNotNull('current_career_stage_id')
            ->whereNotNull('target_job_grade_id')
            ->whereNotNull('target_career_stage_id');
    }

    // ========== Helper Methods ==========

    /**
     * هل السجل معلق؟
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * هل السجل معالج؟
     */
    public function isProcessed(): bool
    {
        return $this->status === 'processed';
    }

    /**
     * هل لديه تاريخ تخرج؟
     */
    public function hasGraduationDate(): bool
    {
        return $this->graduation_date !== null;
    }

    /**
     * هل لديه بيانات دورة تدريبية؟
     */
    public function hasTrainingData(): bool
    {
        return $this->training_order_number !== null;
    }

    /**
     * هل السجل جاهز لإنشاء سجلات التسريع؟
     */
    public function isReadyForAcceleration(): bool
    {
        return $this->hasGraduationDate() && $this->isPending();
    }

    /**
     * الحصول على وصف الحالة
     */
    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'بانتظار المعالجة',
            'processed' => 'تم المعالجة',
            default => 'غير معروف',
        };
    }

    // ========== Extraction Methods ==========

    /**
     * استخراج نوع الشهادة من الملاحظات
     */
    public function extractAcademicAchievementFromNotes(): ?int
    {
        if (!$this->notes) {
            return null;
        }

        $notes = strtolower($this->notes);

        $patterns = [
            'دكتوراه' => 10,
            'ماجستير' => 9,
            'دبلوم عالي' => 8,
            'بكالوريوس' => 6,
        ];

        foreach ($patterns as $keyword => $achievementId) {
            if (str_contains($notes, $keyword)) {
                return $achievementId;
            }
        }

        return null;
    }

    /**
     * البحث عن الدرجة والمرحلة المستهدفة من الراتب القديم
     */
    public function findTargetGradeFromSalary(): ?array
    {
        if (!$this->old_salary) {
            return null;
        }

        $salaryScale = DB::table('salary_scales')
            ->select('job_grade_id', 'career_stage_id', 'salary')
            ->selectRaw('ABS(salary - ?) as diff', [$this->old_salary])
            ->orderBy('diff')
            ->first();

        if ($salaryScale) {
            return [
                'target_job_grade_id' => $salaryScale->job_grade_id,
                'target_career_stage_id' => $salaryScale->career_stage_id,
            ];
        }

        return null;
    }

    /**
     * هل السجل جاهز لإنشاء أمر احتساب؟
     */
    public function isReadyForPlacementOrder(): bool
    {
        return $this->hasGraduationDate()
            && $this->academic_achievement_id !== null
            && $this->extracted_job_title_id !== null
            && $this->current_job_grade_id !== null
            && $this->current_career_stage_id !== null
            && $this->target_job_grade_id !== null
            && $this->isPending();
    }
}
