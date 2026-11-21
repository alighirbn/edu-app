<?php

namespace App\Models\Hr;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * سطر بأمر التصويب = استحقاق منفّذ (علاوة/ترفيع) تغيّر تاريخه.
 */
class CorrectionOrderLine extends Model
{
    protected $table = 'correction_order_lines';

    protected $fillable = [
        'correction_order_id',
        'sequence',
        'event_type',
        'is_anchor',
        'is_pre_import',
        'allowance_history_id',
        'promotion_history_id',
        'from_job_grade',
        'from_career_stage',
        'to_job_grade',
        'to_career_stage',
        'old_date',
        'new_date',
    ];

    protected $casts = [
        'is_anchor' => 'boolean',
        'is_pre_import' => 'boolean',
        'old_date' => 'date',
        'new_date' => 'date',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(CorrectionOrder::class, 'correction_order_id');
    }

    public function getEventLabelAttribute(): string
    {
        return $this->event_type === 'allowance' ? 'العلاوة السنوية' : 'الترفيع';
    }

    public function getFromLabelAttribute(): string
    {
        return self::gradeStage($this->from_job_grade, $this->from_career_stage);
    }

    public function getToLabelAttribute(): string
    {
        return self::gradeStage($this->to_job_grade, $this->to_career_stage);
    }

    /** "تقديم شهرين" / "تأخير 6 أشهر و 10 أيام" */
    public function getShiftLabelAttribute(): string
    {
        return self::shiftLabel($this->old_date, $this->new_date);
    }

    public function getNoteAttribute(): string
    {
        $note = $this->is_anchor ? 'الاستحقاق المصوَّب' : 'زحف تبعاً للتصويب';

        return $this->is_pre_import ? $note . ' (قبل الاستيراد)' : $note;
    }

    public static function gradeStage(?int $grade, ?int $stage): string
    {
        return ($grade ?? '-') . ' / ' . ($stage ?? '-');
    }

    public static function shiftLabel(Carbon $old, Carbon $new): string
    {
        if ($old->equalTo($new)) {
            return 'بدون تغيير';
        }

        $diff = $old->diff($new);
        $months = $diff->y * 12 + $diff->m;
        $parts = array_filter([
            self::count($months, 'شهر واحد', 'شهرين', 'أشهر', 'شهراً'),
            self::count($diff->d, 'يوم واحد', 'يومين', 'أيام', 'يوماً'),
        ]);

        return ($new->lt($old) ? 'تقديم ' : 'تأخير ') . implode(' و', $parts);
    }

    private static function count(int $n, string $one, string $two, string $few, string $many): ?string
    {
        return match (true) {
            $n === 0 => null,
            $n === 1 => $one,
            $n === 2 => $two,
            $n <= 10 => "{$n} {$few}",
            default => "{$n} {$many}",
        };
    }
}
