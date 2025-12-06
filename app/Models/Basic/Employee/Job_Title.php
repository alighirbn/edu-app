<?php

namespace App\Models\Basic\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\HR\JobCategory;
use App\Models\HR\JobTitleRule;

class Job_Title extends Model
{
    use HasFactory;

    protected $table = 'job_title';

    protected $fillable = [
        'job_title',
        'job_category_id',   // ✅ أضف هذا
        'next_job_title_id',
        'job_grade_id',
    ];

    protected $casts = [
        'job_category_id' => 'integer',
        'job_grade_id' => 'integer',
        'next_job_title_id' => 'integer',
    ];

    /**
     * ✅ الفئة الوظيفية
     */
    public function category()
    {
        return $this->belongsTo(JobCategory::class, 'job_category_id');
    }

    /**
     * ✅ الموظفون المرتبطون بهذا المسمى الوظيفي
     */
    public function employees()
    {
        return $this->hasMany(Employee::class, 'job_title_id');
    }

    /**
     * ✅ القاعدة المرتبطة بهذا المسمى
     */
    public function rule()
    {
        return $this->hasOne(JobTitleRule::class, 'job_title_id');
    }

    /**
     * ✅ المسمى التالي في المسار
     */
    public function nextJobTitle()
    {
        return $this->belongsTo(self::class, 'next_job_title_id');
    }
}
