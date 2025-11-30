<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Employee;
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
}
