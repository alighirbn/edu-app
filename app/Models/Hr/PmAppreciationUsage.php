<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PmAppreciationUsage extends Model
{
    use HasFactory;

    protected $table = 'pm_appreciation_usage';

    protected $fillable = [
        'employee_id',
        'appreciation_letter_id',
        'year',
        'used_for',
        'administrative_order_id',
        'used_date',
    ];

    protected $casts = [
        'used_date' => 'date',
        'year' => 'integer',
    ];

    /**
     * الموظف
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Basic\Employee\Employee::class);
    }

    /**
     * كتاب الشكر
     */
    public function appreciationLetter(): BelongsTo
    {
        return $this->belongsTo(AppreciationLetter::class);
    }

    /**
     * الأمر الإداري
     */
    public function administrativeOrder(): BelongsTo
    {
        return $this->belongsTo(AdministrativeOrder::class);
    }

    /**
     * تسجيل استخدام كتاب شكر من رئيس الوزراء
     */
    public static function recordUsage(
        int $letterId,
        int $employeeId,
        string $purpose,
        int $year,
        ?int $orderId = null
    ): self {
        return self::create([
            'appreciation_letter_id' => $letterId,
            'employee_id' => $employeeId,
            'used_for' => $purpose,
            'year' => $year,
            'administrative_order_id' => $orderId,
            'used_date' => now(),
        ]);
    }

    /**
     * التحقق من استخدام كتاب شكر من رئيس الوزراء مسبقاً
     */
    public static function isLetterUsed(
        int $letterId,
        int $employeeId,
        string $purpose,
        int $year
    ): bool {
        return self::where('appreciation_letter_id', $letterId)
            ->where('employee_id', $employeeId)
            ->where('used_for', $purpose)
            ->where('year', $year)
            ->exists();
    }

    /**
     * التحقق من استخدام أي كتاب من رئيس الوزراء في سنة محددة
     */
    public static function hasUsedPmLetterInYear(
        int $employeeId,
        int $year,
        string $purpose
    ): bool {
        return self::where('employee_id', $employeeId)
            ->where('year', $year)
            ->where('used_for', $purpose)
            ->exists();
    }
}
