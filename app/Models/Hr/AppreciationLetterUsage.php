<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Employee;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppreciationLetterUsage extends Model
{
    use HasFactory;

    protected $table = 'appreciation_letter_usage';

    protected $fillable = [
        'appreciation_letter_id',
        'employee_id',
        'administrative_order_id',
        'used_for',
        'used_date',
        'year',
        'months_credited',
    ];

    protected $casts = [
        'used_date' => 'date',
        'year' => 'integer',
        'months_credited' => 'integer',
    ];

    /**
     * كتاب الشكر
     */
    public function appreciationLetter(): BelongsTo
    {
        return $this->belongsTo(AppreciationLetter::class);
    }

    /**
     * الموظف
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * الأمر الإداري
     */
    public function administrativeOrder(): BelongsTo
    {
        return $this->belongsTo(AdministrativeOrder::class);
    }

    /**
     * التحقق من استخدام كتاب شكر لموظف في سنة معينة
     */
    public static function isLetterUsed(int $letterId, int $employeeId, string $usedFor, int $year): bool
    {
        return self::where('appreciation_letter_id', $letterId)
            ->where('employee_id', $employeeId)
            ->where('used_for', $usedFor)
            ->where('year', $year)
            ->exists();
    }

    /**
     * تسجيل استخدام كتاب شكر
     */
    public static function recordUsage(
        int $letterId,
        int $employeeId,
        string $usedFor,
        int $year,
        ?int $orderId = null,
        int $monthsCredited = 1
    ): self {
        return self::create([
            'appreciation_letter_id' => $letterId,
            'employee_id' => $employeeId,
            'administrative_order_id' => $orderId,
            'used_for' => $usedFor,
            'used_date' => now(),
            'year' => $year,
            'months_credited' => $monthsCredited,
        ]);
    }

    /**
     * الحصول على كتب الشكر المستخدمة لموظف
     */
    public static function getUsedLettersForEmployee(int $employeeId, string $usedFor, ?int $year = null)
    {
        $query = self::with('appreciationLetter')
            ->where('employee_id', $employeeId)
            ->where('used_for', $usedFor);

        if ($year) {
            $query->where('year', $year);
        }

        return $query->get();
    }
}
