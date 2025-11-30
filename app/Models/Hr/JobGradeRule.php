<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Model;

class JobGradeRule extends Model
{
    protected $fillable = [
        'job_grade',
        'required_service_years',
        'max_allowances',
        'allowance_amount',
        'can_promote',
        'notes',
    ];

    protected $casts = [
        'can_promote' => 'boolean',
    ];

    /**
     * الحصول على قاعدة درجة معينة
     */
    public static function forGrade(int $grade): ?self
    {
        return self::where('job_grade', $grade)->first();
    }

    /**
     * حساب عدد الأشهر المطلوبة للترفيع
     */
    public function getRequiredMonthsAttribute(): int
    {
        return $this->required_service_years * 12;
    }
}
