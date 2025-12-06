<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Basic\Employee\Job_Title;
use App\Models\Basic\Employee\Job_Grade;

class JobTitleRule extends Model
{
    use HasFactory;

    protected $table = 'job_title_rules';

    protected $fillable = [
        'job_title_id',
        'job_grade_id',
        'next_job_title_id',
        'job_category',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'job_grade_id' => 'integer',
    ];

    /**
     * ✅ العلاقة: المسمى الوظيفي الحالي
     */
    public function currentJobTitle()
    {
        return $this->belongsTo(Job_Title::class, 'job_title_id', 'id');
    }

    /**
     * ✅ العلاقة: المسمى الوظيفي التالي
     */
    public function nextJobTitle()
    {
        return $this->belongsTo(Job_Title::class, 'next_job_title_id', 'id');
    }

    /**
     * ✅ العلاقة: الدرجة الوظيفية (إذا كان لديك جدول Job_Grade)
     */
    public function jobGrade()
    {
        return $this->belongsTo(Job_Grade::class, 'job_grade_id', 'id');
    }

    /**
     * ✅ Scope: القواعد النشطة فقط
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * ✅ Scope: فلترة حسب الفئة الوظيفية
     */
    public function scopeByCategory($query, $category)
    {
        return $query->where('job_category', $category);
    }

    /**
     * ✅ الحصول على المسمى الوظيفي التالي بناءً على العنوان الحالي والدرجة
     *
     * @param int $currentJobTitleId
     * @param int $jobGradeId
     * @return int|null
     */
    public static function getNextJobTitle($currentJobTitleId, $jobGradeId)
    {
        $rule = static::where('job_title_id', $currentJobTitleId)
            ->where('job_grade_id', $jobGradeId)
            ->where('is_active', true)
            ->first();

        return $rule ? $rule->next_job_title_id : null;
    }

    /**
     * ✅ الحصول على مسار الترفيع الكامل
     *
     * @param int $jobTitleId
     * @param int $maxDepth الحد الأقصى للعمق لتجنب التكرار اللانهائي
     * @return array
     */
    public static function getPromotionPath($jobTitleId, $maxDepth = 10)
    {
        $path = [];
        $currentId = $jobTitleId;
        $depth = 0;

        while ($currentId && $depth < $maxDepth) {
            $rule = static::with(['currentJobTitle', 'nextJobTitle'])
                ->where('job_title_id', $currentId)
                ->where('is_active', true)
                ->first();

            if (!$rule) {
                break;
            }

            $path[] = [
                'rule' => $rule,
                'current_job_title' => $rule->currentJobTitle,
                'next_job_title' => $rule->nextJobTitle,
                'job_grade' => $rule->job_grade_id,
            ];

            $currentId = $rule->next_job_title_id;
            $depth++;
        }

        return $path;
    }

    /**
     * ✅ الحصول على المسمى الوظيفي حسب الدرجة
     *
     * @param int $jobTitleId
     * @param int $gradeId
     * @return int|null
     */
    public static function getJobTitleForGrade($jobTitleId, $gradeId)
    {
        $rule = static::where('job_title_id', $jobTitleId)
            ->where('job_grade_id', $gradeId)
            ->where('is_active', true)
            ->first();

        return $rule ? $rule->job_title_id : null;
    }

    /**
     * ✅ التحقق من وجود قاعدة
     *
     * @param int $jobTitleId
     * @param int $gradeId
     * @return bool
     */
    public static function ruleExists($jobTitleId, $gradeId)
    {
        return static::where('job_title_id', $jobTitleId)
            ->where('job_grade_id', $gradeId)
            ->exists();
    }
}
