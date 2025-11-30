<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromotionRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'from_job_grade',
        'to_job_grade',
        'required_years',
        'notes',
    ];

    protected $casts = [
        'from_job_grade' => 'integer',
        'to_job_grade' => 'integer',
        'required_years' => 'integer',
    ];

    /**
     * الحصول على قاعدة الترفيع حسب الدرجة
     */
    public static function getByGrade(int $jobGrade): ?self
    {
        return self::where('from_job_grade', $jobGrade)->first();
    }
}
