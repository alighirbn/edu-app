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
        'job_category_id',      // ✅ جديد: ربط بالفئة
        'job_title_id',
        'job_grade_id',
        'next_job_title_id',
        'job_category',         // للتوافق مع البيانات القديمة
        'notes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'job_grade_id' => 'integer',
        'job_category_id' => 'integer',  // ✅ جديد
    ];

    /**
     * ✅ العلاقة: الفئة الوظيفية
     */
    public function category()
    {
        return $this->belongsTo(JobCategory::class, 'job_category_id');
    }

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
     * ✅ العلاقة: الدرجة الوظيفية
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
     * ✅ Scope: فلترة حسب الفئة الوظيفية (ID)
     */
    public function scopeByCategoryId($query, $categoryId)
    {
        return $query->where('job_category_id', $categoryId);
    }

    /**
     * ✅ Scope: فلترة حسب الفئة الوظيفية (اسم - للتوافق)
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
            $rule = static::with(['currentJobTitle', 'nextJobTitle', 'category'])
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
                'category' => $rule->category,  // ✅ جديد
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

    /**
     * ✅ جديد: الحصول على جميع قواعد فئة معينة
     *
     * @param int $categoryId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getCategoryRules($categoryId)
    {
        return static::with(['currentJobTitle', 'nextJobTitle'])
            ->where('job_category_id', $categoryId)
            ->where('is_active', true)
            ->orderBy('job_grade_id', 'desc')
            ->get();
    }

    /**
     * ✅ جديد: إحصائيات القواعد حسب الفئة
     *
     * @param int $categoryId
     * @return array
     */
    public static function getCategoryStatistics($categoryId)
    {
        $rules = static::where('job_category_id', $categoryId)->get();

        return [
            'total_rules' => $rules->count(),
            'active_rules' => $rules->where('is_active', true)->count(),
            'inactive_rules' => $rules->where('is_active', false)->count(),
            'grades_covered' => $rules->pluck('job_grade_id')->unique()->count(),
            'has_complete_path' => static::validateCategoryPath($categoryId)['complete'],
        ];
    }

    /**
     * ✅ جديد: التحقق من اكتمال مسار فئة معينة
     *
     * @param int $categoryId
     * @return array
     */
    public static function validateCategoryPath($categoryId)
    {
        $rules = static::where('job_category_id', $categoryId)
            ->where('is_active', true)
            ->orderBy('job_grade_id', 'desc')
            ->get();

        $issues = [];

        if ($rules->isEmpty()) {
            return [
                'complete' => false,
                'issues' => ['لا توجد قواعد نشطة لهذه الفئة']
            ];
        }

        // التحقق من وجود نقطة نهاية
        $hasEndpoint = $rules->where('next_job_title_id', null)->count() === 1;
        if (!$hasEndpoint) {
            $issues[] = 'يجب أن يكون هناك قاعدة واحدة فقط بدون مسمى تالي (نهاية المسار)';
        }

        // التحقق من التسلسل
        foreach ($rules as $rule) {
            if ($rule->next_job_title_id) {
                $nextRule = $rules->firstWhere('job_title_id', $rule->next_job_title_id);
                if (!$nextRule) {
                    $issues[] = "المسمى التالي للقاعدة #{$rule->id} غير موجود في نفس الفئة";
                }
            }
        }

        return [
            'complete' => empty($issues),
            'issues' => $issues,
            'rules_count' => $rules->count(),
        ];
    }

    /**
     * ✅ Auto-sync: مزامنة job_category من job_category_id
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            // إذا كان job_category_id موجود، احصل على اسم الفئة
            if ($model->job_category_id && !$model->job_category) {
                $category = JobCategory::find($model->job_category_id);
                if ($category) {
                    $model->job_category = $category->category_name;
                }
            }
        });
    }
}
