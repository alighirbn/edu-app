<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeDataCorrection extends Model
{
    use HasFactory;

    protected $table = 'employee_data_corrections';

    protected $fillable = [
        'employee_id',
        'user_id',
        'field_name',
        'old_value',
        'new_value',
        'notes',
    ];

    /**
     * أسماء الحقول بالعربي
     */
    public const FIELD_LABELS = [
        'job_grade_id' => 'الدرجة',
        'career_stage_id' => 'المرحلة',
        'job_title_id' => 'العنوان الوظيفي',
        'academic_achievement_id' => 'الشهادة',
        'is_certificate_matching' => 'الشهادة مطابقة',
        'experience_years' => 'سنوات الخبرة',
        'appointment_date' => 'تاريخ التعيين',
        'job_grade_date' => 'تاريخ دخول الدرجة',
        'career_stage_date' => 'تاريخ دخول المرحلة',
        'nominal_salary' => 'الراتب الاسمي',
        'late_appreciation_letter' => 'كتاب شكر متأخر',
        'correction_order' => 'أمر تصويب',
        'correction_order_deleted' => 'حذف أمر تصويب',
    ];

    /**
     * علاقة الموظف
     */
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * علاقة المستخدم الذي أجرى التعديل
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * الحصول على اسم الحقل بالعربي
     */
    public function getFieldLabelAttribute(): string
    {
        return self::FIELD_LABELS[$this->field_name] ?? $this->field_name;
    }

    /**
     * تسجيل تعديل جديد
     */
    public static function logChange(
        int $employeeId,
        int $userId,
        string $fieldName,
        $oldValue,
        $newValue,
        ?string $notes = null
    ): self {
        return self::create([
            'employee_id' => $employeeId,
            'user_id' => $userId,
            'field_name' => $fieldName,
            'old_value' => is_null($oldValue) ? null : (string) $oldValue,
            'new_value' => is_null($newValue) ? null : (string) $newValue,
            'notes' => $notes,
        ]);
    }

    /**
     * الحصول على سجل التغييرات لموظف محدد
     */
    public static function getEmployeeHistory(int $employeeId, int $limit = 50)
    {
        return self::where('employee_id', $employeeId)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }
}
