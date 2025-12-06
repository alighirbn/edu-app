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
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * العلاقة: المسميات الوظيفية التابعة لهذه الفئة
     */
    public function jobTitles()
    {
        return $this->hasMany(Job_Title::class, 'job_category_id', 'id');
    }

    /**
     * العلاقة: قواعد المسميات الوظيفية
     */
    public function jobTitleRules()
    {
        return $this->hasManyThrough(
            JobTitleRule::class,
            Job_Title::class,
            'job_category_id', // Foreign key on Job_Title table
            'job_title_id',     // Foreign key on JobTitleRule table
            'id',               // Local key on JobCategory table
            'id'                // Local key on Job_Title table
        );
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
}
