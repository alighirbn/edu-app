<?php

namespace App\Models\Hr;

use App\Models\Basic\Employee\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * أمر تصويب تاريخ استحقاق (علاوة/ترفيع منفّذ) لموظف واحد، مع زحف الاستحقاقات المنفّذة اللي بعده.
 * ينشئه CorrectionOrderService (تصويب يدوي أو كتاب شكر متأخر).
 */
class CorrectionOrder extends Model
{
    protected $table = 'correction_orders';

    /** أسباب التصويب: المفتاح => [اسم بالقائمة، عبارة بديباجة الأمر بعد "بسبب"] */
    public const REASONS = [
        'appreciation_letter' => ['إضافة كتاب شكر', 'حصوله على كتاب شكر لم يُحتسب له'],
        'pm_appreciation_letter' => ['كتاب شكر رئيس الوزراء', 'حصوله على كتاب شكر من دولة رئيس مجلس الوزراء لم يُحتسب له'],
        'leave_not_counted' => ['إجازة لم تُحتسب', 'عدم احتساب مدة الإجازة عند منح الاستحقاق'],
        'wrong_credit' => ['احتساب خاطئ لكتاب شكر', 'احتساب كتاب شكر لا يستحق القِدَم'],
        'calculation_error' => ['خطأ أو نقص في الاحتساب', 'وجود خطأ أو نقص في احتساب تاريخ الاستحقاق'],
        'other' => ['أخرى', null],
    ];

    protected $fillable = [
        'employee_id',
        'order_number',
        'order_date',
        'reason_type',
        'reason_text',
        'appreciation_letter_id',
        'replaced_letter_number',
        'replaced_letter_date',
        'career_stage_date_before',
        'career_stage_date_after',
        'job_grade_date_before',
        'job_grade_date_after',
        'next_allowance_date_before',
        'next_allowance_date_after',
        'next_promotion_date_before',
        'next_promotion_date_after',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'order_date' => 'date',
        'replaced_letter_date' => 'date',
        'career_stage_date_before' => 'date',
        'career_stage_date_after' => 'date',
        'job_grade_date_before' => 'date',
        'job_grade_date_after' => 'date',
        'next_allowance_date_before' => 'date',
        'next_allowance_date_after' => 'date',
        'next_promotion_date_before' => 'date',
        'next_promotion_date_after' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function appreciationLetter(): BelongsTo
    {
        return $this->belongsTo(\App\Models\HR\AppreciationLetter::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(CorrectionOrderLine::class)->orderBy('sequence');
    }

    public function anchorLine(): ?CorrectionOrderLine
    {
        return $this->lines->firstWhere('is_anchor', true) ?? $this->lines->first();
    }

    /** "كتاب الشكر ذي العدد (X) في (Y)" للكتاب المستبدَل، أو null */
    public function getReplacedLetterLabelAttribute(): ?string
    {
        if (!$this->replaced_letter_number) {
            return null;
        }

        return "كتاب الشكر ذي العدد ({$this->replaced_letter_number})"
            . ($this->replaced_letter_date ? ' في (' . $this->replaced_letter_date->format('Y/m/d') . ')' : '');
    }

    /** الأسطر الزاحفة (غير المصوَّب نفسه) = الأوامر اللاحقة اللي تتصوّب تبعاً للتصويب */
    public function followingLines()
    {
        return $this->lines->reject(fn ($line) => $line->is_anchor)->values();
    }

    public function isIssued(): bool
    {
        return (bool) $this->order_number;
    }

    public function getReasonLabelAttribute(): string
    {
        return self::REASONS[$this->reason_type][0] ?? $this->reason_type;
    }

    public function getReasonPhraseAttribute(): ?string
    {
        return self::REASONS[$this->reason_type][1] ?? null;
    }

    public static function reasonOptions(): array
    {
        return array_map(fn ($r) => $r[0], self::REASONS);
    }
}
