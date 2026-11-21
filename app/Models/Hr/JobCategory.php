<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Basic\Employee\Job_Title;

class JobCategory extends Model
{
    use HasFactory;

    protected $table = 'job_categories';

    protected $fillable = [
        'category_name',
        'category_name_en',
        'description',
        'sort_order',
        'is_active',
        'is_teaching', // عنوان تدريسي: بدون شرط مطابقة الشهادة وسنوات الخدمة
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_teaching' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * ✅ العلاقة: المسميات الوظيفية التابعة لهذه الفئة
     * مع ترتيب حسب next_job_title_id (من الأدنى للأعلى)
     */
    public function jobTitles()
    {
        return $this->hasMany(Job_Title::class, 'job_category_id', 'id')
            ->orderBy('job_grade_id', 'desc'); // ترتيب حسب الدرجة من الأعلى للأدنى
    }

    /**
     * ✅ العلاقة: الحصول على أول مسمى في المسار (الدرجة الأدنى)
     */
    public function firstJobTitle()
    {
        return $this->hasOne(Job_Title::class, 'job_category_id', 'id')
            ->orderBy('job_grade_id', 'desc')
            ->limit(1);
    }

    /**
     * ✅ العلاقة: الحصول على آخر مسمى في المسار (أعلى درجة - حيث next_job_title_id = null)
     */
    public function lastJobTitle()
    {
        return $this->hasOne(Job_Title::class, 'job_category_id', 'id')
            ->whereNull('next_job_title_id')
            ->orderBy('job_grade_id', 'asc')
            ->limit(1);
    }

    /**
     * ✅ العلاقة: قواعد المسميات الوظيفية عبر Job_Title
     */
    public function jobTitleRules()
    {
        return $this->hasManyThrough(
            JobTitleRule::class,
            Job_Title::class,
            'job_category_id',  // Foreign key on Job_Title table
            'job_title_id',     // Foreign key on JobTitleRule table
            'id',               // Local key on JobCategory table
            'id'                // Local key on Job_Title table
        );
    }

    /**
     * ✅ الحصول على مسار الترفيع الكامل للفئة
     * 
     * @return array
     */
    public function getPromotionPathAttribute()
    {
        $titles = $this->jobTitles()->get();

        if ($titles->isEmpty()) {
            return [];
        }

        // البحث عن أول مسمى (الذي ليس next_job_title_id لأي مسمى آخر)
        $allNextIds = $titles->pluck('next_job_title_id')->filter()->toArray();
        $firstTitle = $titles->first(function ($title) use ($allNextIds) {
            return !in_array($title->id, $allNextIds);
        });

        if (!$firstTitle) {
            $firstTitle = $titles->first();
        }

        // بناء المسار
        $path = [];
        $currentTitle = $firstTitle;
        $visited = [];

        while ($currentTitle && !in_array($currentTitle->id, $visited)) {
            $path[] = [
                'id' => $currentTitle->id,
                'title' => $currentTitle->job_title,
                'grade' => $currentTitle->job_grade_id,
                'next_id' => $currentTitle->next_job_title_id,
            ];

            $visited[] = $currentTitle->id;

            if ($currentTitle->next_job_title_id) {
                $currentTitle = $titles->firstWhere('id', $currentTitle->next_job_title_id);
            } else {
                break;
            }
        }

        return $path;
    }

    /**
     * ✅ عدد المسميات في الفئة
     */
    public function getTitlesCountAttribute()
    {
        return $this->jobTitles()->count();
    }

    /**
     * ✅ عدد الموظفين في هذه الفئة
     */
    public function getEmployeesCountAttribute()
    {
        return Job_Title::whereIn('id', $this->jobTitles()->pluck('id'))
            ->withCount('employees')
            ->get()
            ->sum('employees_count');
    }

    /**
     * Scope: الفئات النشطة فقط
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: ترتيب حسب sort_order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('category_name');
    }

    /**
     * ✅ التحقق من اكتمال المسار الوظيفي
     * 
     * @return array ['complete' => bool, 'issues' => array]
     */
    public function validatePromotionPath()
    {
        $titles = $this->jobTitles()->get();
        $issues = [];

        if ($titles->isEmpty()) {
            return [
                'complete' => false,
                'issues' => ['لا توجد مسميات وظيفية في هذه الفئة']
            ];
        }

        // التحقق من وجود حلقة دائرية
        $path = $this->promotion_path;
        if (count($path) < $titles->count()) {
            $issues[] = 'يوجد تكرار أو حلقة دائرية في مسار الترفيع';
        }

        // التحقق من وجود نهاية واضحة للمسار
        $hasEndpoint = $titles->where('next_job_title_id', null)->count() === 1;
        if (!$hasEndpoint) {
            $issues[] = 'المسار لا يحتوي على نقطة نهاية واضحة (next_job_title_id = null)';
        }

        // التحقق من ترتيب الدرجات
        foreach ($path as $index => $step) {
            if (isset($path[$index + 1])) {
                if ($step['grade'] <= $path[$index + 1]['grade']) {
                    $issues[] = "الدرجة في '{$step['title']}' يجب أن تكون أعلى من الدرجة التالية";
                }
            }
        }

        return [
            'complete' => empty($issues),
            'issues' => $issues
        ];
    }

    /**
     * ✅ إحصائيات الفئة
     */
    public function getStatistics()
    {
        return [
            'total_titles' => $this->titles_count,
            'total_employees' => $this->employees_count,
            'path_length' => count($this->promotion_path),
            'validation' => $this->validatePromotionPath(),
            'grade_range' => [
                'min' => $this->jobTitles()->min('job_grade_id'),
                'max' => $this->jobTitles()->max('job_grade_id'),
            ],
        ];
    }
}
