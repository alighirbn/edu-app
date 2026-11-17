<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Employee;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AppreciationLetter extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'letter_number',
        'letter_date',
        'year',
        'type',
        'status', // draft, issued (تم حذف pending للتبسيط)
        'letter_category', // ✅ إضافة مهمة جداً
        'notes',
    ];

    protected $casts = [
        'letter_date' => 'date',
        'year' => 'integer',
    ];

    /**
     * الموظفين المرتبطين (للكتب الفردية)
     */
    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'appreciation_letter_employees');
    }

    /**
     * المعايير (للكتب الجماعية)
     */
    public function criteria(): HasMany
    {
        return $this->hasMany(AppreciationLetterCriterion::class);
    }

    /**
     * ✅ جميع استخدامات الكتاب (الجدول الموحد)
     */
    public function usages(): HasMany
    {
        return $this->hasMany(AppreciationLetterUsage::class, 'appreciation_letter_id');
    }

    /**
     * ⚡ استخدامات الكتب الاعتيادية (للتوافق الخلفي)
     * @deprecated استخدم usages() بدلاً منها
     */
    public function regularUsages(): HasMany
    {
        // ✅ أي استخدام = الكتاب مستعمل. قبل كانت تفلتر بـ months_credited، فاستخدام كتاب رئيس وزراء
        // لإلغاء عقوبة (months_credited = 0) ما ينحسب بـ pmUsages، والكتاب يرجع يعطي 6 أشهر
        return $this->usages();
    }

    /**
     * ⚡ استخدامات كتب رئيس الوزراء (للتوافق الخلفي)
     * @deprecated استخدم usages() بدلاً منها
     */
    public function pmUsages(): HasMany
    {
        return $this->usages();
    }

    /**
     * ✅ الكتب الصادرة فقط (المسودات ما تعطي قدم ولا تنستعمل)
     */
    public function scopeIssued($query)
    {
        return $query->where('status', 'issued');
    }

    /**
     * هل هذا كتاب شكر فردي؟
     */
    public function isIndividual(): bool
    {
        return $this->type === 'individual';
    }

    /**
     * هل هذا كتاب شكر جماعي؟
     */
    public function isCollective(): bool
    {
        return $this->type === 'collective';
    }

    /**
     * هل الكتاب مسودة؟
     */
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * هل الكتاب صادر؟
     */
    public function isIssued(): bool
    {
        return $this->status === 'issued';
    }

    /**
     * إصدار الكتاب (إضافة رقم وتاريخ)
     */
    public function issue(string $letterNumber, string $letterDate): void
    {
        $this->update([
            'status' => 'issued',
            'letter_number' => $letterNumber,
            'letter_date' => $letterDate,
        ]);
    }

    /**
     * التحقق من انطباق الكتاب الجماعي على موظف معين
     */
    public function appliesToEmployee(Employee $employee): bool
    {
        if ($this->isIndividual()) {
            return $this->employees()->where('employee_id', $employee->id)->exists();
        }

        // للكتب الجماعية
        foreach ($this->criteria as $criterion) {
            if (!$this->checkCriterion($criterion, $employee)) {
                return false;
            }
        }

        return true;
    }

    /**
     * التحقق من معيار واحد
     */
    private function checkCriterion(AppreciationLetterCriterion $criterion, Employee $employee): bool
    {
        return match ($criterion->criterion_type) {
            'all' => true,
            'job_title' => $employee->job_title_id == $criterion->criterion_value,
            'facility' => $employee->facility_id == $criterion->criterion_value,
            'employment_type' => $employee->employment_type_id == $criterion->criterion_value,
            'job_grade' => $employee->job_grade_id == $criterion->criterion_value,
            'gender' => $employee->gender_id == $criterion->criterion_value,
            'contract_type' => $employee->contract_type_id == $criterion->criterion_value,
            default => false,
        };
    }
}
