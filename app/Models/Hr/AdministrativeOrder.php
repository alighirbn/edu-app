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
        'status',
        'created_date',
        'execution_date',
        'notes',

        // مرحلة المحضر
        'protocol_number',
        'protocol_date',
        'protocol_created_by',

        // مرحلة القرار
        'decision_number',
        'decision_date',
        'decision_issued_by',

        // مرحلة الأمر الإداري
        'administrative_order_number',
        'administrative_order_date',

        // المستخدمون
        'created_by',
        'issued_by',
        'executed_by',
    ];

    protected $casts = [
        'created_date' => 'date',
        'execution_date' => 'date',
        'protocol_date' => 'date',
        'decision_date' => 'date',
        'administrative_order_date' => 'date',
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
     * من أنشأ المحضر
     */
    public function protocolCreator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'protocol_created_by');
    }

    /**
     * من أصدر القرار
     */
    public function decisionIssuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decision_issued_by');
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

    // ========== حالات الأمر ==========

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isPendingProtocol(): bool
    {
        return $this->status === 'pending_protocol';
    }

    public function hasProtocol(): bool
    {
        return in_array($this->status, ['protocol', 'pending_decision', 'decision', 'pending_order', 'issued', 'executed']);
    }

    public function isPendingDecision(): bool
    {
        return $this->status === 'pending_decision';
    }

    public function hasDecision(): bool
    {
        return in_array($this->status, ['decision', 'pending_order', 'issued', 'executed']);
    }

    public function isPendingOrder(): bool
    {
        return $this->status === 'pending_order';
    }

    public function isIssued(): bool
    {
        return $this->status === 'issued';
    }

    public function isExecuted(): bool
    {
        return $this->status === 'executed';
    }

    // ========== العمليات على workflow الترفيع ==========

    /**
     * إرسال للمحضر
     */
    public function sendToProtocol(): void
    {
        $this->update(['status' => 'pending_protocol']);
    }

    /**
     * إنشاء المحضر
     */
    public function createProtocol(string $protocolNumber, $protocolDate, $createdBy = null): void
    {
        $this->update([
            'protocol_number' => $protocolNumber,
            'protocol_date' => $protocolDate,
            'protocol_created_by' => $createdBy ?? auth()->id(),
            'status' => 'protocol',
        ]);
    }

    /**
     * إرسال للقرار
     */
    public function sendToDecision(): void
    {
        $this->update(['status' => 'pending_decision']);
    }

    /**
     * إصدار القرار
     */
    public function issueDecision(string $decisionNumber, $decisionDate, $issuedBy = null): void
    {
        $this->update([
            'decision_number' => $decisionNumber,
            'decision_date' => $decisionDate,
            'decision_issued_by' => $issuedBy ?? auth()->id(),
            'status' => 'decision',
        ]);
    }

    /**
     * إرسال للأمر الإداري
     */
    public function sendToAdministrativeOrder(): void
    {
        $this->update(['status' => 'pending_order']);
    }

    /**
     * إصدار الأمر الإداري
     */
    public function issueAdministrativeOrder(string $orderNumber, $orderDate, $issuedBy = null): void
    {
        $this->update([
            'administrative_order_number' => $orderNumber,
            'administrative_order_date' => $orderDate,
            'issued_by' => $issuedBy ?? auth()->id(),
            'status' => 'issued',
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

    // ========== Workflow خاص بالعلاوات (المسار القديم) ==========

    /**
     * تحويل الأمر إلى معلق (إرسال للصادرة) - للعلاوات
     */
    public function markAsPending(): void
    {
        $this->update(['status' => 'pending']);
    }

    /**
     * إصدار الأمر (إضافة رقم وتاريخ) - للعلاوات
     */
    public function issue(string $orderNumber, $orderDate, $issuedBy = null): void
    {
        $this->update([
            'administrative_order_number' => $orderNumber,
            'administrative_order_date' => $orderDate,
            'status' => 'issued',
            'issued_by' => $issuedBy ?? auth()->id(),
        ]);
    }

    /**
     * عنوان الأمر
     */
    public function getTitleAttribute(): string
    {
        $type = $this->order_type === 'allowance' ? 'علاوات' : 'ترفيعات';

        if ($this->administrative_order_number) {
            return "أمر {$type} رقم {$this->administrative_order_number}";
        }

        if ($this->decision_number) {
            return "قرار {$type} رقم {$this->decision_number}";
        }

        if ($this->protocol_number) {
            return "محضر {$type} رقم {$this->protocol_number}";
        }

        return "قائمة {$type} - " . $this->created_date->format('Y-m-d');
    }

    /**
     * الحصول على المرحلة الحالية
     */
    public function getCurrentStageAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'مسودة',
            'pending' => 'في انتظار الإصدار',
            'pending_protocol' => 'في انتظار المحضر',
            'protocol' => 'تم إنشاء المحضر',
            'pending_decision' => 'في انتظار القرار',
            'decision' => 'تم إصدار القرار',
            'pending_order' => 'في انتظار الأمر الإداري',
            'issued' => 'تم إصدار الأمر',
            'executed' => 'تم التنفيذ',
            default => 'غير معروف',
        };
    }

    /**
     * الحصول على المرحلة التالية
     */
    public function getNextStageAttribute(): ?string
    {
        // للترفيعات
        if ($this->order_type === 'promotion') {
            return match ($this->status) {
                'draft' => 'إرسال للمحضر',
                'pending_protocol' => 'إنشاء المحضر',
                'protocol' => 'إرسال للقرار',
                'pending_decision' => 'إصدار القرار',
                'decision' => 'إرسال للأمر الإداري',
                'pending_order' => 'إصدار الأمر الإداري',
                'issued' => 'تنفيذ الأمر',
                'executed' => null,
                default => null,
            };
        }

        // للعلاوات (المسار المبسط)
        return match ($this->status) {
            'draft' => 'إرسال للصادرة',
            'pending' => 'إصدار الأمر',
            'issued' => 'تنفيذ الأمر',
            'executed' => null,
            default => null,
        };
    }

    // ========== Scopes ==========

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopePendingProtocol($query)
    {
        return $query->where('status', 'pending_protocol');
    }

    public function scopeProtocol($query)
    {
        return $query->where('status', 'protocol');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function scopePendingDecision($query)
    {
        return $query->where('status', 'pending_decision');
    }

    public function scopeDecision($query)
    {
        return $query->where('status', 'decision');
    }

    public function scopePendingOrder($query)
    {
        return $query->where('status', 'pending_order');
    }

    public function scopeIssued($query)
    {
        return $query->where('status', 'issued');
    }

    public function scopeExecuted($query)
    {
        return $query->where('status', 'executed');
    }

    public function scopeAllowances($query)
    {
        return $query->where('order_type', 'allowance');
    }

    public function scopePromotions($query)
    {
        return $query->where('order_type', 'promotion');
    }
}
