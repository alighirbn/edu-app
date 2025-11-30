<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Employee;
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
}
