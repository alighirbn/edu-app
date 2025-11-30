<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Academic_Achievement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicPlacementRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'academic_achievement_id',
        'min_job_grade',
        'max_job_grade',
        'starting_career_stage',
        'notes',
    ];

    protected $casts = [
        'min_job_grade' => 'integer',
        'max_job_grade' => 'integer',
        'starting_career_stage' => 'integer',
    ];

    /**
     * الشهادة الدراسية
     */
    public function academicAchievement(): BelongsTo
    {
        return $this->belongsTo(Academic_Achievement::class);
    }
}
