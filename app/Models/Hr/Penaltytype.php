<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenaltyType extends Model
{
    use HasFactory;

    protected $fillable = [
        'penalty_name',
        'penalty_code',
        'base_delay_months',
        'requires_custom_calculation',
        'calculation_formula',
        'affects_allowance',
        'affects_promotion',
        'severity_level',
        'can_be_cancelled_by_appreciation',
        'appreciations_required_to_cancel',
        'legal_description',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'base_delay_months' => 'integer',
        'requires_custom_calculation' => 'boolean',
        'affects_allowance' => 'boolean',
        'affects_promotion' => 'boolean',
        'severity_level' => 'integer',
        'can_be_cancelled_by_appreciation' => 'boolean',
        'appreciations_required_to_cancel' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * العقوبات المطبقة
     */
    public function employeePenalties(): HasMany
    {
        return $this->hasMany(EmployeePenalty::class);
    }

    /**
     * ✅ حساب مدة التأخير حسب نوع العقوبة
     * 
     * @param array $params معاملات إضافية (مثل عدد الأيام لقطع الراتب)
     * @return int عدد أشهر التأخير
     */
    public function calculateDelayMonths(array $params = []): int
    {
        // ✅ إذا لم تؤثر على الترفيع/العلاوة
        if (!$this->affects_allowance && !$this->affects_promotion) {
            return 0;
        }

        // ✅ إذا كانت تحتاج حساب خاص (مثل قطع الراتب)
        if ($this->requires_custom_calculation) {
            return $this->calculateCustomDelay($params);
        }

        // ✅ إرجاع المدة الأساسية
        return $this->base_delay_months ?? 0;
    }

    /**
     * ✅ حساب التأخير للعقوبات الخاصة
     * 
     * @param array $params
     * @return int
     */
    protected function calculateCustomDelay(array $params): int
    {
        switch ($this->penalty_code) {
            case 'salary_cut':
                // ✅ قطع الراتب حسب المادة 8 ثالثاً
                return $this->calculateSalaryCutDelay($params);

            default:
                return $this->base_delay_months ?? 0;
        }
    }

    /**
     * ✅ حساب التأخير لقطع الراتب
     * 
     * القانون:
     * - 5 أشهر إذا كانت الأيام ≤ 5
     * - شهر عن كل يوم إذا تجاوزت 5 أيام
     * 
     * @param array $params يجب أن يحتوي على 'days'
     * @return int
     */
    protected function calculateSalaryCutDelay(array $params): int
    {
        $days = $params['salary_cut_days'] ?? $params['days'] ?? 0;

        if ($days <= 0) {
            return 0;
        }

        // ✅ التطبيق الحرفي للمادة 8 ثالثاً
        if ($days <= 5) {
            return 5; // 5 أشهر
        }

        // شهر عن كل يوم
        return $days;
    }

    /**
     * ✅ التحقق من إمكانية إلغاء العقوبة بالشكر
     */
    public function canBeCancelledByAppreciation(): bool
    {
        return $this->can_be_cancelled_by_appreciation;
    }

    /**
     * ✅ عدد الشكر المطلوب للإلغاء
     */
    public function getAppreciationsRequiredToCancel(): int
    {
        return $this->appreciations_required_to_cancel;
    }

    /**
     * ✅ هل تؤثر على العلاوة؟
     */
    public function affectsAllowance(): bool
    {
        return $this->affects_allowance;
    }

    /**
     * ✅ هل تؤثر على الترفيع؟
     */
    public function affectsPromotion(): bool
    {
        return $this->affects_promotion;
    }

    /**
     * ✅ الحصول على العقوبات النشطة فقط
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * ✅ ترتيب حسب الشدة
     */
    public function scopeOrderBySeverity($query, $direction = 'asc')
    {
        return $query->orderBy('severity_level', $direction);
    }

    /**
     * ✅ التحقق من صحة معاملات العقوبة
     * 
     * @param array $params
     * @return array [bool $isValid, string|null $error]
     */
    public function validatePenaltyParams(array $params): array
    {
        switch ($this->penalty_code) {
            case 'salary_cut':
                // يجب تحديد عدد الأيام (1-10)
                $days = $params['salary_cut_days'] ?? null;
                if (!$days || $days < 1 || $days > 10) {
                    return [false, 'يجب تحديد عدد أيام قطع الراتب (1-10 أيام)'];
                }
                break;

            case 'salary_reduction':
                // يجب تحديد النسبة (حتى 10%) والمدة (6-24 شهر)
                $percentage = $params['salary_reduction_percentage'] ?? null;
                $months = $params['salary_reduction_months'] ?? null;

                if (!$percentage || $percentage < 0 || $percentage > 10) {
                    return [false, 'يجب تحديد نسبة إنقاص الراتب (حتى 10%)'];
                }

                if (!$months || $months < 6 || $months > 24) {
                    return [false, 'يجب تحديد مدة إنقاص الراتب (6-24 شهر)'];
                }
                break;
        }

        return [true, null];
    }

    /**
     * ✅ الحصول على وصف مفصل للعقوبة
     */
    public function getDetailedDescription(array $params = []): string
    {
        $description = $this->penalty_name;

        switch ($this->penalty_code) {
            case 'salary_cut':
                if (isset($params['salary_cut_days'])) {
                    $days = $params['salary_cut_days'];
                    $delayMonths = $this->calculateDelayMonths($params);
                    $description .= " ({$days} أيام - تأخير {$delayMonths} شهر)";
                }
                break;

            case 'salary_reduction':
                if (isset($params['salary_reduction_percentage']) && isset($params['salary_reduction_months'])) {
                    $percentage = $params['salary_reduction_percentage'];
                    $months = $params['salary_reduction_months'];
                    $description .= " ({$percentage}% لمدة {$months} شهر)";
                }
                break;
        }

        return $description;
    }

    /**
     * ✅ كود ثابتة للعقوبات الشائعة
     */
    const ATTENTION = 'attention';
    const WARNING = 'warning';
    const SALARY_CUT = 'salary_cut';
    const REPRIMAND = 'reprimand';
    const SALARY_REDUCTION = 'salary_reduction';
    const GRADE_DEMOTION = 'grade_demotion';
    const DISMISSAL = 'dismissal';
    const TERMINATION = 'termination';
}
