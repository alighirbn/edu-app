<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_en',
        'affects_service',
        'appreciation_credit',
        'duration_months',
        'is_active',
        'description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'appreciation_credit' => 'boolean',
    ];

    /**
     * الإجازات من هذا النوع
     */
    public function leaves(): HasMany
    {
        return $this->hasMany(EmployeeLeave::class);
    }

    /**
     * هل هذا النوع يؤثر على العلاوة؟
     */
    public function affectsAllowance(): bool
    {
        return in_array($this->affects_service, ['allowance', 'both']);
    }

    /**
     * هل هذا النوع يؤثر على الترفيع؟
     */
    public function affectsPromotion(): bool
    {
        return in_array($this->affects_service, ['promotion', 'both']);
    }

    /**
     * Scope للأنواع النشطة
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope للأنواع التي تؤثر على العلاوة
     */
    public function scopeAffectingAllowance($query)
    {
        return $query->whereIn('affects_service', ['allowance', 'both']);
    }

    /**
     * Scope للأنواع التي تؤثر على الترفيع
     */
    public function scopeAffectingPromotion($query)
    {
        return $query->whereIn('affects_service', ['promotion', 'both']);
    }
}
