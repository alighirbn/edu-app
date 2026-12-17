<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Employee;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class AppreciationLetterUsage extends Model
{
    use HasFactory;

    protected $table = 'appreciation_letter_usage';

    protected $fillable = [
        'appreciation_letter_id',
        'employee_id',
        'administrative_order_id',
        'employee_penalty_id',
        'correction_order_id',
        'used_for',
        'used_date',
        'year',
        'used_at_grade',
        'used_at_stage',
        'months_credited',
        'selected_by_user',
    ];

    protected $casts = [
        'used_date' => 'date',
        'year' => 'integer',
        'used_at_grade' => 'integer',
        'used_at_stage' => 'integer',
        'months_credited' => 'integer',
        'selected_by_user' => 'boolean',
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
     * العقوبة (في حالة إلغاء العقوبة)
     */
    public function employeePenalty(): BelongsTo
    {
        return $this->belongsTo(EmployeePenalty::class);
    }

    /**
     * ✅ التحقق من استخدام كتاب شكر لموظف في سنة معينة
     *
     * @param int $letterId معرف الكتاب
     * @param int $employeeId معرف الموظف
     * @param string|null $usedFor الغرض (null = أي استخدام)
     * @param int $year السنة
     */
    public static function isLetterUsed(int $letterId, int $employeeId, ?string $usedFor, int $year): bool
    {
        $query = self::where('appreciation_letter_id', $letterId)
            ->where('employee_id', $employeeId)
            ->where('year', $year);

        // إذا تم تحديد الغرض، نفلتر به؛ وإلا نتحقق من أي استخدام
        if ($usedFor !== null) {
            $query->where('used_for', $usedFor);
        }

        return $query->exists();
    }

    /**
     * ✅ التحقق من استخدام أي كتاب من رئيس الوزراء في سنة محددة
     * (بديل عن PmAppreciationUsage::hasUsedPmLetterInYear)
     */
    public static function hasUsedPmLetterInYear(int $employeeId, int $year, string $purpose): bool
    {
        return self::where('employee_id', $employeeId)
            ->where('year', $year)
            ->where('used_for', $purpose)
            ->where('months_credited', 6) // كتب رئيس الوزراء = 6 أشهر
            ->exists();
    }

    /**
     * ✅ الحصول على استخدامات موظف في درجة ومرحلة معينة
     */
    public static function getUsagesByGradeAndStage(
        int $employeeId,
        int $jobGradeId,
        int $careerStageId,
        ?string $usedFor = null
    ) {
        $query = self::where('employee_id', $employeeId)
            ->where('used_at_grade', $jobGradeId)
            ->where('used_at_stage', $careerStageId);

        if ($usedFor) {
            $query->where('used_for', $usedFor);
        }

        return $query->get();
    }

    /**
     * ✅ تسجيل استخدام كتاب شكر (تلقائي - للعلاوة/الترفيع)
     *
     * @param int $letterId معرف كتاب الشكر
     * @param int $employeeId معرف الموظف
     * @param string $usedFor الغرض (allowance/promotion)
     * @param int $year السنة
     * @param int|null $orderId معرف الأمر الإداري
     * @param int $monthsCredited الأشهر المحتسبة (1 للاعتيادي، 6 لرئيس الوزراء)
     * @param int|null $usedAtGrade الدرجة عند الاستخدام
     * @param int|null $usedAtStage المرحلة عند الاستخدام
     */
    public static function recordUsage(
        int $letterId,
        int $employeeId,
        string $usedFor,
        int $year,
        ?int $orderId = null,
        int $monthsCredited = 1,
        ?int $usedAtGrade = null,
        ?int $usedAtStage = null
    ): self {
        return self::create([
            'appreciation_letter_id' => $letterId,
            'employee_id' => $employeeId,
            'administrative_order_id' => $orderId,
            'used_for' => $usedFor,
            'used_date' => now(),
            'year' => $year,
            'used_at_grade' => $usedAtGrade,
            'used_at_stage' => $usedAtStage,
            'months_credited' => $monthsCredited,
            'selected_by_user' => false, // ✅ استخدام تلقائي
        ]);
    }

    /**
     * ✅ تسجيل استخدام كتاب شكر لإلغاء عقوبة (يدوي)
     */
    public static function recordPenaltyCancellation(
        int $letterId,
        int $employeeId,
        int $penaltyId,
        ?int $orderId = null
    ): self {
        return self::create([
            'appreciation_letter_id' => $letterId,
            'employee_id' => $employeeId,
            'administrative_order_id' => $orderId,
            'employee_penalty_id' => $penaltyId,
            'used_for' => 'penalty_cancellation',
            'used_date' => now(),
            'year' => now()->year,
            'months_credited' => 0, // لا يمنح أشهر قدم
            'selected_by_user' => true, // ✅ اختيار يدوي
        ]);
    }

    /**
     * ✅ الحصول على كتب الشكر المستخدمة لموظف
     */
    public static function getUsedLettersForEmployee(
        int $employeeId,
        string $usedFor,
        ?int $year = null,
        bool $automaticOnly = false
    ) {
        $query = self::with('appreciationLetter')
            ->where('employee_id', $employeeId)
            ->where('used_for', $usedFor);

        if ($year) {
            $query->where('year', $year);
        }

        if ($automaticOnly) {
            $query->where('selected_by_user', false);
        }

        return $query->get();
    }

    /**
     * ✅ الحصول على كتب الشكر المتاحة لإلغاء عقوبة معينة
     *
     * الشروط:
     * 1. كتاب الشكر صادر بتاريخ العقوبة أو بعدها (>=)
     * 2. لم يُستخدم من قبل (لأي غرض - علاوة، ترفيع، أو إلغاء عقوبة)
     * 3. ينطبق على الموظف
     *
     * @param Employee $employee
     * @param Carbon $penaltyDate تاريخ العقوبة
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getAvailableLettersForPenaltyCancellation(
        Employee $employee,
        Carbon $penaltyDate
    ) {
        // الحصول على كتب الشكر الصادرة بتاريخ العقوبة أو بعدها والمنطبقة على الموظف
        $availableLetters = AppreciationLetter::issued()
            ->where('letter_date', '>=', $penaltyDate)
            ->orderBy('letter_date', 'desc')
            ->get()
            ->filter(function ($letter) use ($employee) {
                return $letter->appliesToEmployee($employee);
            });

        // ✅ استبعاد جميع الكتب المستخدمة (بغض النظر عن الغرض)
        $usedLetterIds = self::where('employee_id', $employee->id)
            ->pluck('appreciation_letter_id')
            ->toArray();

        return $availableLetters->reject(function ($letter) use ($usedLetterIds) {
            return in_array($letter->id, $usedLetterIds);
        });
    }

    /**
     * ✅ التحقق من إمكانية استخدام كتاب شكر لإلغاء عقوبة
     */
    public static function canUseLetterForPenaltyCancellation(
        int $letterId,
        int $employeeId,
        Carbon $penaltyDate
    ): array {
        $letter = AppreciationLetter::find($letterId);

        if (!$letter) {
            return [false, 'كتاب الشكر غير موجود'];
        }

        if ($letter->status !== 'issued') {
            return [false, 'كتاب الشكر غير صادر بعد (مسودة)'];
        }

        // التحقق من التاريخ (يجب أن يكون تاريخ الكتاب >= تاريخ العقوبة)
        if ($letter->letter_date < $penaltyDate) {
            return [false, 'كتاب الشكر يجب أن يكون صادراً بتاريخ العقوبة أو بعدها'];
        }

        // ✅ التحقق من أي استخدام سابق (بغض النظر عن الغرض)
        $alreadyUsed = self::where('appreciation_letter_id', $letterId)
            ->where('employee_id', $employeeId)
            ->exists();

        if ($alreadyUsed) {
            return [false, 'هذا الكتاب مستخدم بالفعل'];
        }

        return [true, null];
    }

    /**
     * ✅ حذف الاستخدام (في حالة إلغاء العملية)
     */
    public static function removeUsage(int $letterId, int $employeeId, string $usedFor, int $year): bool
    {
        return self::where('appreciation_letter_id', $letterId)
            ->where('employee_id', $employeeId)
            ->where('used_for', $usedFor)
            ->where('year', $year)
            ->delete() > 0;
    }

    /**
     * ✅ Scopes
     */
    public function scopeAutomatic($query)
    {
        return $query->where('selected_by_user', false);
    }

    public function scopeManual($query)
    {
        return $query->where('selected_by_user', true);
    }

    public function scopeForPenaltyCancellation($query)
    {
        return $query->where('used_for', 'penalty_cancellation');
    }

    public function scopeForAllowance($query)
    {
        return $query->where('used_for', 'allowance');
    }

    public function scopeForPromotion($query)
    {
        return $query->where('used_for', 'promotion');
    }
}
