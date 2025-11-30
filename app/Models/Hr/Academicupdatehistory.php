<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Employee\Academic_Achievement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicUpdateHistory extends Model
{
    use HasFactory;

    protected $table = 'academic_update_history';

    protected $fillable = [
        'employee_id',
        'old_academic_achievement_id',
        'new_academic_achievement_id',
        'update_date',
        'required_placement',
        'placement_executed',
        'placement_date',
        'notes',
    ];

    protected $casts = [
        'update_date' => 'date',
        'placement_date' => 'date',
        'required_placement' => 'boolean',
        'placement_executed' => 'boolean',
    ];

    /**
     * الموظف
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * الشهادة القديمة
     */
    public function oldAcademicAchievement(): BelongsTo
    {
        return $this->belongsTo(Academic_Achievement::class, 'old_academic_achievement_id');
    }

    /**
     * الشهادة الجديدة
     */
    public function newAcademicAchievement(): BelongsTo
    {
        return $this->belongsTo(Academic_Achievement::class, 'new_academic_achievement_id');
    }
}
