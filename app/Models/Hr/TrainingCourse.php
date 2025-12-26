<?php

namespace App\Models\Hr;

use App\Models\Basic\Employee\Employee;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TrainingCourse extends Model
{
    use HasFactory;

    protected $table = 'training_courses';

    protected $fillable = [
        'course_name',
        'course_code',
        'description',
        'duration_hours',
        'provider',
        'start_date',
        'end_date',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'duration_hours' => 'integer',
    ];

    /**
     * العلاقة مع جدول التسريع
     */
    public function accelerations()
    {
        return $this->hasMany(AcademicPlacementAcceleration::class, 'training_course_id');
    }

    /**
     * Scope: الدورات النشطة فقط
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope: الدورات المتاحة (نشطة وغير منتهية)
     */
    public function scopeAvailable($query)
    {
        return $query->where('status', 'active')
                    ->where(function($q) {
                        $q->whereNull('end_date')
                          ->orWhereDate('end_date', '>=', today());
                    });
    }

    /**
     * التحقق من أن الدورة متاحة
     */
    public function isAvailable(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->end_date && $this->end_date < now()) {
            return false;
        }

        return true;
    }

    /**
     * عدد الموظفين المسجلين في الدورة
     */
    public function getEnrolledCountAttribute(): int
    {
        return $this->accelerations()
                    ->where('training_course_completed', true)
                    ->count();
    }

    /**
     * العلاقة مع الموظفين المسجلين في الدورة
     */
    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(
            Employee::class,
            'employee_training_course',
            'training_course_id',
            'employee_id'
        )
        ->withPivot('completion_date')
        ->withTimestamps();
    }

    /**
     * الموظفون الذين أكملوا الدورة
     */
    public function completedEmployees(): BelongsToMany
    {
        return $this->employees()
            ->whereNotNull('employee_training_course.completion_date');
    }
}
