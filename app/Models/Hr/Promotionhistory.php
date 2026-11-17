<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Employee;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionHistory extends Model
{
    use HasFactory;

    protected $table = 'promotion_history';

    protected $fillable = [
        'employee_id',
        'from_job_grade',
        'to_job_grade',
        'from_career_stage',
        'to_career_stage',
        'old_salary',
        'new_salary',
        'promotion_date',
        'promotion_type',
        'order_number',
        'order_date',
        'notes',
    ];

    protected $casts = [
        'from_job_grade' => 'integer',
        'to_job_grade' => 'integer',
        'from_career_stage' => 'integer',
        'to_career_stage' => 'integer',
        'old_salary' => 'decimal:2',
        'new_salary' => 'decimal:2',
        'promotion_date' => 'date',
        'order_date' => 'date',
    ];

    /**
     * الموظف
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * آخر ترفيع للدرجة الحالية **بفترته الحالية بيها**.
     * إذا job_grade_date بعد تاريخ الترفيع، فالموظف طلع من الدرجة ورجعلها بطريق ثاني
     * (تسريع بعد احتساب شهادة)، والترفيع قديم ما يخص الفترة الحالية ← null.
     */
    public static function lastIntoCurrentGrade(Employee $employee): ?self
    {
        $last = static::where('employee_id', $employee->id)
            ->where('to_job_grade', $employee->job_grade_id)
            ->orderBy('promotion_date', 'desc')
            ->first();

        if ($last && $employee->job_grade_date
            && Carbon::parse($employee->job_grade_date)->startOfDay()->gt($last->promotion_date->copy()->startOfDay())) {
            return null;
        }

        return $last;
    }

    /**
     * بداية فترة الموظف الحالية بالدرجة: آخر ترفيع إلها (إذا يخص الفترة الحالية)، وإلا job_grade_date.
     */
    public static function currentGradeEntryDate(Employee $employee): ?Carbon
    {
        $last = static::lastIntoCurrentGrade($employee);
        if ($last) {
            return $last->promotion_date->copy()->startOfDay();
        }

        return $employee->job_grade_date ? Carbon::parse($employee->job_grade_date)->startOfDay() : null;
    }
}
