<?php

namespace App\Services\EmployeeCalculation;

use App\Models\Basic\Employee\Employee;
use App\Models\Hr\EmployeeCareerTimeline;
use App\Models\Hr\EmployeeLeave;
use App\Models\Hr\EmployeePenalty;
use App\Models\Hr\EmployeeAbsence;
use App\Models\Hr\AppreciationLetterUsage;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class CareerTimelineService
{
    protected AllowanceCalculationService $allowanceService;
    protected PromotionCalculationService $promotionService;
    protected AppreciationService $appreciationService;
    protected PenaltyService $penaltyService;
    protected LeaveService $leaveService;
    protected AbsenceService $absenceService;

    public function __construct()
    {
        $this->allowanceService = new AllowanceCalculationService();
        $this->promotionService = new PromotionCalculationService();
        $this->appreciationService = new AppreciationService();
        $this->penaltyService = new PenaltyService();
        $this->leaveService = new LeaveService();
        $this->absenceService = new AbsenceService();
    }

    /**
     * الحصول على المسار الوظيفي الكامل للموظف
     */
    public function getFullTimeline(int $employeeId): Collection
    {
        return EmployeeCareerTimeline::forEmployee($employeeId)
            ->with([
                'fromJobGrade',
                'toJobGrade',
                'fromCareerStage',
                'toCareerStage',
                'fromJobTitle',
                'toJobTitle',
                'administrativeOrder',
            ])
            ->ordered()
            ->get();
    }

    /**
     * الحصول على المرحلة الحالية
     */
    public function getCurrentStage(int $employeeId): ?EmployeeCareerTimeline
    {
        return EmployeeCareerTimeline::forEmployee($employeeId)
            ->currentStage()
            ->first();
    }

    /**
     * إضافة حدث جديد للمسار الوظيفي
     */
    public function addEvent(Employee $employee, array $data): EmployeeCareerTimeline
    {
        $sequenceNumber = EmployeeCareerTimeline::getNextSequenceNumber($employee->id);

        // الحصول على المرحلة السابقة لتحديد تاريخ البداية
        $previousStage = EmployeeCareerTimeline::forEmployee($employee->id)
            ->ordered()
            ->latest('sequence_number')
            ->first();

        // تاريخ البداية = تاريخ نهاية المرحلة السابقة أو تاريخ التعيين
        $startDate = $previousStage
            ? $previousStage->end_date
            : ($data['start_date'] ?? Carbon::parse($employee->appointment_date));

        // حساب تاريخ الاستحقاق
        $eligibilityData = $this->calculateEligibilityDates($employee, $data);

        $entry = EmployeeCareerTimeline::create([
            'employee_id' => $employee->id,
            'sequence_number' => $sequenceNumber,
            'event_type' => $data['event_type'],
            'from_job_grade' => $data['from_job_grade'] ?? $previousStage?->to_job_grade,
            'to_job_grade' => $data['to_job_grade'] ?? $employee->job_grade_id,
            'from_career_stage' => $data['from_career_stage'] ?? $previousStage?->to_career_stage,
            'to_career_stage' => $data['to_career_stage'] ?? $employee->career_stage_id,
            'from_job_title' => $data['from_job_title'] ?? $previousStage?->to_job_title,
            'to_job_title' => $data['to_job_title'] ?? $employee->job_title_id,
            'old_salary' => $data['old_salary'] ?? $previousStage?->new_salary,
            'new_salary' => $data['new_salary'] ?? $employee->nominal_salary,
            'administrative_order_id' => $data['administrative_order_id'] ?? null,
            'order_number' => $data['order_number'] ?? null,
            'order_date' => $data['order_date'] ?? null,
            'start_date' => $startDate,
            'end_date' => $eligibilityData['adjusted_eligibility_date'],
            'original_eligibility_date' => $eligibilityData['original_eligibility_date'],
            'adjusted_eligibility_date' => $eligibilityData['adjusted_eligibility_date'],
            'appreciation_letters_count' => $eligibilityData['appreciation_letters_count'],
            'appreciation_months_credited' => $eligibilityData['appreciation_months_credited'],
            'appreciation_letters_details' => $eligibilityData['appreciation_letters_details'],
            'penalty_delay_months' => $eligibilityData['penalty_delay_months'],
            'leave_delay_months' => $eligibilityData['leave_delay_months'],
            'absence_delay_days' => $eligibilityData['absence_delay_days'],
            'calculation_snapshot' => $eligibilityData['calculation_snapshot'],
            'is_current_stage' => true,
        ]);

        // تحديث المرحلة السابقة
        if ($previousStage) {
            $previousStage->update([
                'end_date' => $startDate,
                'is_current_stage' => false,
            ]);
        }

        // ربط الإجازات والعقوبات والغيابات
        $this->attachDetailsToStage($entry);

        return $entry;
    }

    /**
     * حساب تواريخ الاستحقاق
     */
    protected function calculateEligibilityDates(Employee $employee, array $data): array
    {
        $eventType = $data['event_type'];
        $startDate = Carbon::parse($data['start_date'] ?? now());

        // المدة الأساسية حسب نوع الحدث
        $baseMonths = 12; // سنة للعلاوة
        if ($eventType === EmployeeCareerTimeline::EVENT_PROMOTION) {
            // للترفيع: نستخدم المدة من قواعد الدرجة
            $gradeRule = \App\Models\Hr\JobGradeRule::forGrade($employee->job_grade_id);
            $baseMonths = $gradeRule ? $gradeRule->required_months : 48;
        }

        // تاريخ الاستحقاق الأصلي
        $originalEligibilityDate = $startDate->copy()->addMonths($baseMonths);

        // حساب كتب الشكر
        $appreciationMonths = 0;
        $appreciationCount = 0;
        $appreciationDetails = [];

        // ✅ أولاً: جلب تفاصيل كتب الشكر المستخدمة من الأمر الإداري (إذا وُجد)
        if ($data['administrative_order_id'] ?? null) {
            $usedLetters = AppreciationLetterUsage::where('administrative_order_id', $data['administrative_order_id'])
                ->where('employee_id', $employee->id)
                ->with('appreciationLetter')
                ->get();

            $appreciationCount = $usedLetters->count();
            $appreciationDetails = $usedLetters->map(function ($usage) {
                return [
                    'letter_id' => $usage->appreciation_letter_id,
                    'letter_number' => $usage->appreciationLetter->letter_number ?? null,
                    'letter_date' => $usage->appreciationLetter->letter_date?->format('Y-m-d'),
                    'months' => $usage->months_credited,
                    'type' => $usage->appreciationLetter->letter_category ?? 'regular',
                ];
            })->toArray();

            // ✅ حساب الأشهر من الاستخدامات المسجلة (وليس من calculateAdvancementMonths)
            $appreciationMonths = $usedLetters->sum('months_credited');
            // تطبيق الحد الأقصى 12 شهر
            $appreciationMonths = min($appreciationMonths, 12);
        } else {
            // ✅ إذا لم يكن هناك أمر إداري، نحسب الكتب المتاحة
            if ($eventType === EmployeeCareerTimeline::EVENT_ALLOWANCE) {
                $appreciationMonths = $this->appreciationService->calculateAdvancementMonths(
                    $employee,
                    $startDate,
                    'allowance',
                    true
                );
            } elseif ($eventType === EmployeeCareerTimeline::EVENT_PROMOTION) {
                $appreciationMonths = $this->appreciationService->calculateAdvancementMonthsForPromotion(
                    $employee,
                    $startDate
                );
            }
        }

        // حساب العقوبات
        $penaltyDelayMonths = $this->penaltyService->calculateDelayMonths(
            $employee,
            $startDate,
            $eventType === EmployeeCareerTimeline::EVENT_PROMOTION ? 'promotion' : 'allowance',
            true,
            $employee->job_grade_id,
            $eventType === EmployeeCareerTimeline::EVENT_ALLOWANCE ? $employee->career_stage_id : null
        );

        // حساب الإجازات
        $leaveDelayMonths = (int) $this->leaveService->calculateExcludedMonths(
            $employee,
            $startDate,
            $originalEligibilityDate,
            $eventType === EmployeeCareerTimeline::EVENT_PROMOTION ? 'promotion' : 'allowance',
            $employee->job_grade_id,
            $eventType === EmployeeCareerTimeline::EVENT_ALLOWANCE ? $employee->career_stage_id : null
        );

        // حساب الغيابات (بالأيام = الأشهر × 30)
        $absenceDelayDays = (int) ($this->absenceService->calculateExcludedMonths(
            $employee,
            $startDate,
            $originalEligibilityDate,
            $employee->job_grade_id,
            $eventType === EmployeeCareerTimeline::EVENT_ALLOWANCE ? $employee->career_stage_id : null
        ) * 30);

        // تاريخ الاستحقاق المعدل
        $adjustedEligibilityDate = $originalEligibilityDate->copy()
            ->subMonths($appreciationMonths)
            ->addMonths($penaltyDelayMonths)
            ->addMonths($leaveDelayMonths)
            ->addDays($absenceDelayDays);

        return [
            'original_eligibility_date' => $originalEligibilityDate,
            'adjusted_eligibility_date' => $adjustedEligibilityDate,
            'appreciation_letters_count' => $appreciationCount,
            'appreciation_months_credited' => $appreciationMonths,
            'appreciation_letters_details' => $appreciationDetails,
            'penalty_delay_months' => $penaltyDelayMonths,
            'leave_delay_months' => $leaveDelayMonths,
            'absence_delay_days' => $absenceDelayDays,
            'calculation_snapshot' => [
                'base_months' => $baseMonths,
                'appreciation_months' => $appreciationMonths,
                'penalty_months' => $penaltyDelayMonths,
                'leave_months' => $leaveDelayMonths,
                'absence_days' => $absenceDelayDays,
                'calculated_at' => now()->toDateTimeString(),
            ],
        ];
    }

    /**
     * ربط الإجازات/العقوبات/الغيابات بالمرحلة
     */
    public function attachDetailsToStage(EmployeeCareerTimeline $entry): void
    {
        $employee = $entry->employee;
        $startDate = $entry->start_date;
        $endDate = $entry->end_date ?? now();

        // الإجازات
        $leaves = EmployeeLeave::where('employee_id', $employee->id)
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                    ->orWhereBetween('end_date', [$startDate, $endDate])
                    ->orWhere(function ($q2) use ($startDate, $endDate) {
                        $q2->where('start_date', '<=', $startDate)
                            ->where(function ($q3) use ($endDate) {
                                $q3->where('end_date', '>=', $endDate)
                                    ->orWhereNull('end_date');
                            });
                    });
            })
            ->with('leaveType')
            ->get();

        $leavesDetails = $leaves->map(function ($leave) {
            return [
                'leave_id' => $leave->id,
                'leave_type' => $leave->leaveType->name ?? '',
                'start_date' => $leave->start_date?->format('Y-m-d'),
                'end_date' => $leave->end_date?->format('Y-m-d'),
                'release_date' => $leave->release_date?->format('Y-m-d'),
                'return_date' => $leave->return_date?->format('Y-m-d'),
                'affects_allowance' => $leave->leaveType->affects_service === 'allowance' || $leave->leaveType->affects_service === 'both',
                'affects_promotion' => $leave->leaveType->affects_service === 'promotion' || $leave->leaveType->affects_service === 'both',
            ];
        })->toArray();

        // العقوبات
        $penalties = EmployeePenalty::where('employee_id', $employee->id)
            ->whereBetween('penalty_date', [$startDate, $endDate])
            ->with('penaltyType')
            ->get();

        $penaltiesDetails = $penalties->map(function ($penalty) {
            return [
                'penalty_id' => $penalty->id,
                'penalty_type' => $penalty->penaltyType->penalty_name ?? '',
                'penalty_date' => $penalty->penalty_date?->format('Y-m-d'),
                'delay_months' => $penalty->calculated_delay_months,
                'order_number' => $penalty->penalty_order_number,
                'status' => $penalty->status,
            ];
        })->toArray();

        // الغيابات
        $absences = EmployeeAbsence::where('employee_id', $employee->id)
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                    ->orWhereBetween('end_date', [$startDate, $endDate]);
            })
            ->get();

        $absencesDetails = $absences->map(function ($absence) {
            return [
                'absence_id' => $absence->id,
                'start_date' => $absence->start_date?->format('Y-m-d'),
                'end_date' => $absence->end_date?->format('Y-m-d'),
                'total_days' => $absence->total_days,
                'order_number' => $absence->absence_order_number,
            ];
        })->toArray();

        $entry->update([
            'leaves_during_stage' => $leavesDetails,
            'penalties_during_stage' => $penaltiesDetails,
            'absences_during_stage' => $absencesDetails,
        ]);
    }

    /**
     * البحث عن المرحلة بتاريخ محدد
     */
    public function findStageByDate(int $employeeId, Carbon $date): ?EmployeeCareerTimeline
    {
        return EmployeeCareerTimeline::findStageByDate($employeeId, $date);
    }

    /**
     * تحديث كتب الشكر في مرحلة معينة
     */
    public function updateAppreciationLetters(EmployeeCareerTimeline $entry, $letter): void
    {
        $currentDetails = $entry->appreciation_letters_details ?? [];

        // إضافة الكتاب الجديد
        $currentDetails[] = [
            'letter_id' => $letter->id,
            'letter_number' => $letter->letter_number,
            'letter_date' => $letter->letter_date?->format('Y-m-d'),
            'months' => $letter->creditMonthsFor($entry->employee),
            'type' => $letter->letter_category,
            'added_at' => now()->toDateTimeString(),
        ];

        // إعادة حساب الأشهر
        $totalMonths = collect($currentDetails)->sum('months');

        $entry->update([
            'appreciation_letters_details' => $currentDetails,
            'appreciation_letters_count' => count($currentDetails),
            'appreciation_months_credited' => min($totalMonths, 12), // الحد الأقصى 12 شهر
        ]);
    }

    /**
     * الحصول على ملخص المسار الوظيفي
     */
    public function getTimelineSummary(int $employeeId): array
    {
        $timeline = $this->getFullTimeline($employeeId);

        if ($timeline->isEmpty()) {
            return [
                'has_timeline' => false,
                'message' => 'لم يتم بناء المسار الوظيفي بعد',
            ];
        }

        $firstEntry = $timeline->first();
        $lastEntry = $timeline->last();

        return [
            'has_timeline' => true,
            'total_stages' => $timeline->count(),
            'start_date' => $firstEntry->start_date?->format('Y-m-d'),
            'current_stage' => [
                'sequence' => $lastEntry->sequence_number,
                'event_type' => $lastEntry->event_type_name,
                'job_grade' => $lastEntry->toJobGrade?->name ?? $lastEntry->to_job_grade,
                'career_stage' => $lastEntry->toCareerStage?->name ?? $lastEntry->to_career_stage,
                'salary' => $lastEntry->new_salary,
                'next_eligibility' => $lastEntry->adjusted_eligibility_date?->format('Y-m-d'),
            ],
            'allowances_count' => $timeline->where('event_type', 'allowance')->count(),
            'promotions_count' => $timeline->where('event_type', 'promotion')->count(),
            'academic_placements_count' => $timeline->where('event_type', 'academic_placement')->count(),
            'total_appreciation_months' => $timeline->sum('appreciation_months_credited'),
            'total_penalty_months' => $timeline->sum('penalty_delay_months'),
        ];
    }

    // ==================== دوال البيانات المستوردة ====================

    /**
     * إنشاء نقطة البداية المستوردة (Imported Baseline)
     * تستخدم عند استيراد بيانات موظف من Excel بدون تاريخ تعيين
     *
     * @param Employee $employee الموظف
     * @param array $importedData البيانات المستوردة الأصلية
     * @return EmployeeCareerTimeline
     */
    public function createInitialBaseline(Employee $employee, array $importedData = []): EmployeeCareerTimeline
    {
        // التحقق من عدم وجود baseline سابق
        $existingBaseline = EmployeeCareerTimeline::forEmployee($employee->id)
            ->importedBaseline()
            ->first();

        if ($existingBaseline) {
            Log::info("الموظف لديه نقطة بداية مستوردة بالفعل", [
                'employee_id' => $employee->id,
                'baseline_id' => $existingBaseline->id,
            ]);
            return $existingBaseline;
        }

        // تحديد تاريخ البداية
        // الأولوية: career_stage_date > job_grade_date > اليوم
        $startDate = $employee->career_stage_date
            ?? $employee->job_grade_date
            ?? Carbon::now();

        if (is_string($startDate)) {
            $startDate = Carbon::parse($startDate);
        }

        // حساب تاريخ الاستحقاق القادم (سنة من تاريخ البداية)
        $originalEligibilityDate = $startDate->copy()->addMonths(12);

        // ⚠️ نقطة البداية لا تستهلك كتب الشكر أو العقوبات
        // سيتم احتسابها عند إصدار أمر العلاوة أو الترفيع القادم
        $adjustedEligibilityDate = $originalEligibilityDate->copy();

        // إنشاء سجل نقطة البداية
        // ⚠️ لا نضيف كتب الشكر أو العقوبات هنا - ستُحتسب عند العلاوة/الترفيع القادم
        $baseline = EmployeeCareerTimeline::create([
            'employee_id' => $employee->id,
            'sequence_number' => 1,
            'event_type' => EmployeeCareerTimeline::EVENT_IMPORTED_BASELINE,
            'from_job_grade' => null,
            'to_job_grade' => $employee->job_grade_id,
            'from_career_stage' => null,
            'to_career_stage' => $employee->career_stage_id,
            'from_job_title' => null,
            'to_job_title' => $employee->job_title_id,
            'old_salary' => null,
            'new_salary' => $employee->nominal_salary,
            'start_date' => $startDate,
            'end_date' => $adjustedEligibilityDate,
            'original_eligibility_date' => $originalEligibilityDate,
            'adjusted_eligibility_date' => $adjustedEligibilityDate,
            'appreciation_letters_count' => 0,
            'appreciation_months_credited' => 0,
            'appreciation_letters_details' => null,
            'penalty_delay_months' => 0,
            'leave_delay_months' => 0,
            'absence_delay_days' => 0,
            'is_current_stage' => true,
            'is_corrected' => false,
            // حقول البيانات المستوردة
            'is_imported_baseline' => true,
            'has_prior_history' => false,
            'imported_job_grade_date' => $employee->job_grade_date,
            'imported_career_stage_date' => $employee->career_stage_date,
            'imported_data' => $importedData,
            'calculation_snapshot' => [
                'source' => 'imported_baseline',
                'note' => 'نقطة بداية فقط - كتب الشكر والعقوبات ستُحتسب عند الأمر الإداري القادم',
                'created_at' => now()->toDateTimeString(),
            ],
        ]);

        // تحديث الموظف
        // ⚠️ next_allowance_date ما ينكتب هنا: إعادة الحساب هي المصدر الوحيد للتواريخ.
        // قبل كان ينكتب (تاريخ المرحلة + 12 شهر) بعد إعادة الحساب، فيمسح أثر كتب الشكر والعقوبات والإجازات
        $employee->update([
            'has_complete_career_history' => false,
        ]);

        Log::info("تم إنشاء نقطة البداية المستوردة", [
            'employee_id' => $employee->id,
            'baseline_id' => $baseline->id,
            'start_date' => $startDate->format('Y-m-d'),
            'next_eligibility' => $adjustedEligibilityDate->format('Y-m-d'),
        ]);

        return $baseline;
    }

    /**
     * الحصول على تاريخ آخر ترفيع (مع Fallback للبيانات المستوردة)
     *
     * @param Employee $employee
     * @return Carbon|null
     */
    public function getLastPromotionDate(Employee $employee): ?Carbon
    {
        // 1. ابحث في Timeline عن آخر ترفيع
        $lastPromotion = EmployeeCareerTimeline::forEmployee($employee->id)
            ->where('event_type', EmployeeCareerTimeline::EVENT_PROMOTION)
            ->orderByDesc('sequence_number')
            ->first();

        if ($lastPromotion && $lastPromotion->start_date) {
            return Carbon::parse($lastPromotion->start_date);
        }

        // 2. Fallback: استخدم job_grade_date من الموظف
        if ($employee->job_grade_date) {
            return Carbon::parse($employee->job_grade_date);
        }

        // 3. Fallback: ابحث عن imported_baseline
        $baseline = EmployeeCareerTimeline::forEmployee($employee->id)
            ->importedBaseline()
            ->first();

        if ($baseline && $baseline->imported_job_grade_date) {
            return Carbon::parse($baseline->imported_job_grade_date);
        }

        return null;
    }

    /**
     * الحصول على تاريخ دخول الدرجة الحالية (مع Fallback)
     *
     * @param Employee $employee
     * @return Carbon|null
     */
    public function getCurrentGradeStartDate(Employee $employee): ?Carbon
    {
        // 1. ابحث عن آخر ترفيع في Timeline
        $lastPromotion = EmployeeCareerTimeline::forEmployee($employee->id)
            ->where('event_type', EmployeeCareerTimeline::EVENT_PROMOTION)
            ->where('to_job_grade', $employee->job_grade_id)
            ->orderByDesc('sequence_number')
            ->first();

        if ($lastPromotion && $lastPromotion->start_date) {
            return Carbon::parse($lastPromotion->start_date);
        }

        // 2. Fallback: job_grade_date من الموظف
        if ($employee->job_grade_date) {
            return Carbon::parse($employee->job_grade_date);
        }

        // 3. Fallback: imported_baseline
        $baseline = EmployeeCareerTimeline::forEmployee($employee->id)
            ->importedBaseline()
            ->first();

        if ($baseline) {
            // إذا كان التاريخ المستورد موجود
            if ($baseline->imported_job_grade_date) {
                return Carbon::parse($baseline->imported_job_grade_date);
            }
            // وإلا استخدم تاريخ بداية الـ baseline
            if ($baseline->start_date) {
                return Carbon::parse($baseline->start_date);
            }
        }

        return null;
    }

    /**
     * الحصول على تاريخ دخول المرحلة الحالية (مع Fallback)
     *
     * @param Employee $employee
     * @return Carbon|null
     */
    public function getCurrentStageStartDate(Employee $employee): ?Carbon
    {
        // 1. ابحث عن المرحلة الحالية في Timeline
        $currentStage = $this->getCurrentStage($employee->id);

        if ($currentStage && $currentStage->start_date) {
            return Carbon::parse($currentStage->start_date);
        }

        // 2. Fallback: career_stage_date من الموظف
        if ($employee->career_stage_date) {
            return Carbon::parse($employee->career_stage_date);
        }

        // 3. Fallback: imported_baseline
        $baseline = EmployeeCareerTimeline::forEmployee($employee->id)
            ->importedBaseline()
            ->first();

        if ($baseline) {
            if ($baseline->imported_career_stage_date) {
                return Carbon::parse($baseline->imported_career_stage_date);
            }
            if ($baseline->start_date) {
                return Carbon::parse($baseline->start_date);
            }
        }

        return null;
    }

    /**
     * حساب مدة الخدمة في الدرجة الحالية بالأشهر (مع Fallback)
     *
     * @param Employee $employee
     * @return int
     */
    public function getServiceMonthsInCurrentGrade(Employee $employee): int
    {
        $gradeStartDate = $this->getCurrentGradeStartDate($employee);

        if (!$gradeStartDate) {
            return 0;
        }

        return $gradeStartDate->diffInMonths(Carbon::now());
    }

    /**
     * التحقق من أن الموظف لديه مسار وظيفي كامل
     *
     * @param Employee $employee
     * @return bool
     */
    public function hasCompleteHistory(Employee $employee): bool
    {
        // إذا كان الحقل محدد مسبقاً
        if ($employee->has_complete_career_history) {
            return true;
        }

        // تحقق من وجود حدث تعيين
        $hasAppointment = EmployeeCareerTimeline::forEmployee($employee->id)
            ->where('event_type', EmployeeCareerTimeline::EVENT_APPOINTMENT)
            ->exists();

        return $hasAppointment;
    }

    /**
     * التحقق من أن الموظف لديه نقطة بداية مستوردة
     *
     * @param Employee $employee
     * @return bool
     */
    public function hasImportedBaseline(Employee $employee): bool
    {
        return EmployeeCareerTimeline::forEmployee($employee->id)
            ->importedBaseline()
            ->exists();
    }

    /**
     * الحصول على نقطة البداية المستوردة
     *
     * @param int $employeeId
     * @return EmployeeCareerTimeline|null
     */
    public function getImportedBaseline(int $employeeId): ?EmployeeCareerTimeline
    {
        return EmployeeCareerTimeline::forEmployee($employeeId)
            ->importedBaseline()
            ->first();
    }

    /**
     * إنشاء نقاط البداية لمجموعة من الموظفين المستوردين
     *
     * @param array $employeeIds
     * @return array ['success' => int, 'failed' => int, 'skipped' => int]
     */
    public function createBaselinesForImportedEmployees(array $employeeIds): array
    {
        $stats = ['success' => 0, 'failed' => 0, 'skipped' => 0];

        foreach ($employeeIds as $employeeId) {
            try {
                $employee = Employee::find($employeeId);

                if (!$employee) {
                    $stats['failed']++;
                    continue;
                }

                // تخطي إذا كان لديه مسار وظيفي بالفعل
                if (EmployeeCareerTimeline::forEmployee($employeeId)->exists()) {
                    $stats['skipped']++;
                    continue;
                }

                // تخطي إذا لم يكن لديه درجة أو مرحلة
                if (!$employee->job_grade_id || !$employee->career_stage_id) {
                    $stats['skipped']++;
                    continue;
                }

                $this->createInitialBaseline($employee);
                $stats['success']++;

            } catch (\Exception $e) {
                Log::error("خطأ في إنشاء نقطة البداية للموظف", [
                    'employee_id' => $employeeId,
                    'error' => $e->getMessage(),
                ]);
                $stats['failed']++;
            }
        }

        return $stats;
    }
}
