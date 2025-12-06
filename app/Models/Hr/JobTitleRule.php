<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Job_Title;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobTitleRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_title_id',
        'job_grade_id',
        'next_job_title_id',
        'job_category',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'job_grade_id' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * العنوان الوظيفي الحالي
     */
    public function currentJobTitle(): BelongsTo
    {
        return $this->belongsTo(Job_Title::class, 'job_title_id');
    }

    /**
     * العنوان الوظيفي التالي
     */
    public function nextJobTitle(): BelongsTo
    {
        return $this->belongsTo(Job_Title::class, 'next_job_title_id');
    }

    /**
     * ✅ الحصول على العنوان الوظيفي التالي لموظف معين
     * 
     * @param int $currentJobTitleId العنوان الوظيفي الحالي
     * @param int $currentJobGradeId الدرجة الوظيفية الحالية
     * @return int|null معرف العنوان الوظيفي التالي
     */
    public static function getNextJobTitle(int $currentJobTitleId, int $currentJobGradeId): ?int
    {
        $rule = self::where('job_title_id', $currentJobTitleId)
            ->where('job_grade_id', $currentJobGradeId)
            ->where('is_active', true)
            ->first();

        return $rule?->next_job_title_id;
    }

    /**
     * ✅ الحصول على مسار الترفيع الكامل لعنوان وظيفي معين
     * 
     * @param int $jobTitleId العنوان الوظيفي
     * @return array مسار الترفيع من الدرجة الأدنى للأعلى
     */
    public static function getPromotionPath(int $jobTitleId): array
    {
        $path = [];
        $rules = self::with(['currentJobTitle', 'nextJobTitle'])
            ->where('job_title_id', $jobTitleId)
            ->where('is_active', true)
            ->orderBy('job_grade_id', 'desc')
            ->get();

        foreach ($rules as $rule) {
            $path[] = [
                'job_grade_id' => $rule->job_grade_id,
                'current_title' => $rule->currentJobTitle?->job_title,
                'next_title' => $rule->nextJobTitle?->job_title,
                'next_title_id' => $rule->next_job_title_id,
            ];
        }

        return $path;
    }

    /**
     * ✅ البحث عن عنوان وظيفي مناسب بناءً على التصنيف والدرجة
     * 
     * عندما لا توجد قاعدة مباشرة، نبحث في نفس التصنيف
     * 
     * @param string $jobCategory تصنيف الوظيفة
     * @param int $newJobGradeId الدرجة الجديدة
     * @return int|null
     */
    public static function getJobTitleForGrade(string $jobCategory, int $newJobGradeId): ?int
    {
        $rule = self::where('job_category', $jobCategory)
            ->where('job_grade_id', $newJobGradeId)
            ->where('is_active', true)
            ->first();

        return $rule?->job_title_id;
    }

    /**
     * ✅ التحقق من وجود قاعدة لعنوان ودرجة معينة
     * 
     * @param int $jobTitleId
     * @param int $jobGradeId
     * @return bool
     */
    public static function ruleExists(int $jobTitleId, int $jobGradeId): bool
    {
        return self::where('job_title_id', $jobTitleId)
            ->where('job_grade_id', $jobGradeId)
            ->where('is_active', true)
            ->exists();
    }

    /**
     * Scope للقواعد النشطة فقط
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope حسب التصنيف
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('job_category', $category);
    }
}
