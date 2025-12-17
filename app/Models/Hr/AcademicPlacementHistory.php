<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Academic_Achievement;
use App\Models\Basic\Employee\Career_Stage;
use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Employee\Job_Grade;
use App\Models\Basic\Employee\Job_Title;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicPlacementHistory extends Model
{
    use HasFactory;

    protected $table = 'academic_placement_history';

    protected $fillable = [
        'employee_id',
        'from_job_grade',
        'to_job_grade',
        'from_career_stage',
        'to_career_stage',
        'from_job_title',
        'to_job_title',
        'old_salary',
        'new_salary',
        'academic_achievement_id',
        'graduation_date',
        'execution_date',
        'academic_placement_order_id',
        'notes',
    ];

    protected $casts = [
        'old_salary' => 'decimal:2',
        'new_salary' => 'decimal:2',
        'graduation_date' => 'date',
        'execution_date' => 'date',
    ];

    // ========== Relationships ==========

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

    public function academicAchievement()
    {
        return $this->belongsTo(Academic_Achievement::class);
    }

    public function order()
    {
        return $this->belongsTo(AcademicPlacementOrder::class, 'academic_placement_order_id');
    }
}
