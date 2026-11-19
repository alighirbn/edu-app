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

    /** حد كتب رئيس الوزراء المؤثرة (6 أشهر) طيلة خدمة الموظف */
    public const PM_EFFECTIVE_LIMIT = 2;

    /**
     * كتب رئيس الوزراء المؤثرة لكل موظف: أول كتابين صادرين حسب تاريخ الكتاب طيلة الخدمة.
     * الكل يستهلك من الحد (مستعمل لعلاوة/ترفيع/إلغاء عقوبة/pre_import أو غير مستعمل).
     * أي كتاب رئيس وزراء بعدهن يُعامل كاعتيادي (شهر).
     *
     * @param iterable<Employee> $employees
     * @return array<int, int[]> [employee_id => [letter_id, ...]]
     */
    public static function effectivePmLetterIds(iterable $employees): array
    {
        $employees = collect($employees)->filter()->keyBy('id');
        $result = $employees->map(fn () => [])->all();

        if ($employees->isEmpty()) {
            return $result;
        }

        $individual = static::issued()->where('type', 'individual')
            ->where('letter_category', 'prime_minister')
            ->whereHas('employees', fn ($q) => $q->whereIn('employee_id', $employees->keys()))
            ->with(['employees' => fn ($q) => $q->whereIn('employee_id', $employees->keys())])
            ->get(['id', 'letter_date', 'type']);

        $collective = static::issued()->where('type', 'collective')
            ->where('letter_category', 'prime_minister')
            ->with('criteria')
            ->get(['id', 'letter_date', 'type']);

        foreach ($employees as $id => $employee) {
            $result[$id] = $individual->filter(fn ($l) => $l->employees->contains('id', $id))
                ->merge($collective->filter(fn ($l) => $l->appliesToEmployee($employee)))
                ->sortBy(fn ($l) => ($l->letter_date ? $l->letter_date->format('Y-m-d') : '9999-12-31') . '#' . str_pad((string) $l->id, 12, '0', STR_PAD_LEFT))
                ->take(self::PM_EFFECTIVE_LIMIT)
                ->pluck('id')
                ->all();
        }

        return $result;
    }

    /** الأشهر اللي يمنحها الكتاب للموظف: 6 لكتاب رئيس وزراء ضمن الحد، وإلا شهر */
    public function creditMonthsFor(Employee $employee, ?array $effectivePmIds = null): int
    {
        return $this->isEffectivePmFor($employee, $effectivePmIds) ? 6 : 1;
    }

    /** هل الكتاب رئيس وزراء ضمن أول كتابين للموظف؟ */
    public function isEffectivePmFor(Employee $employee, ?array $effectivePmIds = null): bool
    {
        if ($this->letter_category !== 'prime_minister') {
            return false;
        }

        $effectivePmIds ??= static::effectivePmLetterIds([$employee])[$employee->id] ?? [];

        return in_array($this->id, $effectivePmIds);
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
