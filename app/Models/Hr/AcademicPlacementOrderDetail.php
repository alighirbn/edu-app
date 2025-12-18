<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Academic_Achievement;
use App\Models\Basic\Employee\Career_Stage;
use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Employee\Job_Grade;
use App\Models\Basic\Employee\Job_Title;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicPlacementOrderDetail extends Model
{
    use HasFactory;

    protected $table = 'academic_placement_order_details';

    protected $fillable = [
        'academic_placement_order_id',
        'employee_id',
        'from_job_grade',
        'from_career_stage',
        'from_job_title',
        'old_academic_achievement_id',
        'old_salary',
        'to_job_grade',
        'to_career_stage',
        'to_job_title',
        'academic_achievement_id',
        'new_salary',
        'graduation_date',
        'eligibility_date',
        'notes',
        // ✅ حقول التسريع وفق قرار (103)
        'is_acceleration_eligible',
        'acceleration_type',
        'acceleration_eligibility_date',
        'target_job_grade',
        'target_career_stage',
        'acceleration_notes',
    ];

    protected $casts = [
        'old_salary' => 'decimal:2',
        'new_salary' => 'decimal:2',
        'graduation_date' => 'date',
        'eligibility_date' => 'date',
        'is_acceleration_eligible' => 'boolean',
        'acceleration_eligibility_date' => 'date',
    ];

    // ========== Relationships ==========

    public function order()
    {
        return $this->belongsTo(AcademicPlacementOrder::class, 'academic_placement_order_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function fromJobGrade()
    {
        return $this->belongsTo(Job_Grade::class, 'from_job_grade');
    }

    public function toJobGrade()
    {
        return $this->belongsTo(Job_Grade::class, 'to_job_grade');
    }

    public function fromCareerStage()
    {
        return $this->belongsTo(Career_Stage::class, 'from_career_stage');
    }

    public function toCareerStage()
    {
        return $this->belongsTo(Career_Stage::class, 'to_career_stage');
    }

    public function fromJobTitle()
    {
        return $this->belongsTo(Job_Title::class, 'from_job_title');
    }

    public function toJobTitle()
    {
        return $this->belongsTo(Job_Title::class, 'to_job_title');
    }

    public function oldAcademicAchievement()
    {
        return $this->belongsTo(Academic_Achievement::class, 'old_academic_achievement_id');
    }

    public function academicAchievement()
    {
        return $this->belongsTo(Academic_Achievement::class, 'academic_achievement_id');
    }
}
