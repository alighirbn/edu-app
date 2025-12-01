<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AdministrativeOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'order_type',
        'order_number',
        'order_date',
        'status',
        'created_date',
        'execution_date',
        'notes',
        'created_by',
        'issued_by',
        'executed_by',
    ];

    protected $casts = [
        'order_date' => 'date',
        'created_date' => 'date',
        'execution_date' => 'date',
    ];

    /**
     * تفاصيل الموظفين في الأمر
     */
    public function details(): HasMany
    {
        return $this->hasMany(AdministrativeOrderDetail::class);
    }

    /**
     * من أنشأ الأمر
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * من أصدر الأمر
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * من نفذ الأمر
     */
    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }

    /**
     * عدد الموظفين في الأمر
     */
    public function getEmployeeCountAttribute(): int
    {
        return $this->details()->count();
    }

    /**
     * عدد المنفذين
     */
    public function getExecutedCountAttribute(): int
    {
        return $this->details()->where('status', 'executed')->count();
    }

    /**
     * عدد المعلقين
     */
    public function getPendingCountAttribute(): int
    {
        return $this->details()->where('status', 'pending')->count();
    }

    /**
     * هل الأمر مسودة؟
     */
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * هل الأمر معلق (في انتظار الصادرة)؟
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * هل الأمر صدر (حصل على رقم وتاريخ)؟
     */
    public function isIssued(): bool
    {
        return $this->status === 'issued';
    }

    /**
     * هل الأمر نُفذ؟
     */
    public function isExecuted(): bool
    {
        return $this->status === 'executed';
    }

    /**
     * تحويل الأمر إلى معلق (إرسال للصادرة)
     */
    public function markAsPending(): void
    {
        $this->update(['status' => 'pending']);
    }

    /**
     * إصدار الأمر (إضافة رقم وتاريخ)
     */
    public function issue(string $orderNumber, $orderDate, $issuedBy = null): void
    {
        $this->update([
            'order_number' => $orderNumber,
            'order_date' => $orderDate,
            'status' => 'issued',
            'issued_by' => $issuedBy ?? auth()->id(),
        ]);
    }

    /**
     * تنفيذ الأمر
     */
    public function execute($executionDate = null, $executedBy = null): void
    {
        $this->update([
            'status' => 'executed',
            'execution_date' => $executionDate ?? now(),
            'executed_by' => $executedBy ?? auth()->id(),
        ]);
    }

    /**
     * عنوان الأمر
     */
    public function getTitleAttribute(): string
    {
        $type = $this->order_type === 'allowance' ? 'علاوات' : 'ترفيعات';

        if ($this->order_number) {
            return "أمر {$type} رقم {$this->order_number}";
        }

        return "قائمة {$type} - " . $this->created_date->format('Y-m-d');
    }

    /**
     * Scope للأوامر المسودة
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope للأوامر المعلقة
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope للأوامر الصادرة
     */
    public function scopeIssued($query)
    {
        return $query->where('status', 'issued');
    }

    /**
     * Scope للأوامر المنفذة
     */
    public function scopeExecuted($query)
    {
        return $query->where('status', 'executed');
    }

    /**
     * Scope للعلاوات
     */
    public function scopeAllowances($query)
    {
        return $query->where('order_type', 'allowance');
    }

    /**
     * Scope للترفيعات
     */
    public function scopePromotions($query)
    {
        return $query->where('order_type', 'promotion');
    }
}
