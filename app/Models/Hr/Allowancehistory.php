<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AllowanceHistory extends Model
{
    use HasFactory;

    protected $table = 'allowance_history';

    protected $fillable = [
        'employee_id',
        'from_career_stage',
        'to_career_stage',
        'job_grade_id',
        'old_salary',
        'new_salary',
        'allowance_date',
        'effective_date',
        'notes',
    ];

    protected $casts = [
        'from_career_stage' => 'integer',
        'to_career_stage' => 'integer',
        'job_grade_id' => 'integer',
        'old_salary' => 'decimal:2',
        'new_salary' => 'decimal:2',
        'allowance_date' => 'date',
        'effective_date' => 'date',
    ];

    /**
     * الموظف
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * علاوات الموظف بفترته الحالية بالدرجة الحالية فقط (بعد بداية الفترة).
     * علاوات فترة سابقة بنفس الدرجة (قبل ما يطلع منها ويرجعلها) ما تنحسب.
     */
    public static function inCurrentGrade(Employee $employee): Builder
    {
        $query = static::where('employee_id', $employee->id)
            ->where('job_grade_id', $employee->job_grade_id);

        $entryDate = PromotionHistory::currentGradeEntryDate($employee);
        if ($entryDate) {
            $query->whereDate('allowance_date', '>', $entryDate->toDateString());
        }

        return $query;
    }
}
