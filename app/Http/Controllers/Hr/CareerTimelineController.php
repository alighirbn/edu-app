<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Employee\Job_Grade;
use App\Models\Basic\Employee\Career_Stage;
use App\Models\Basic\Facility\Facility;
use App\Models\HR\EmployeeCareerTimeline;
use App\Services\EmployeeCalculation\CareerTimelineService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Controller للمسار الوظيفي للموظف
 */
class CareerTimelineController extends Controller
{
    protected CareerTimelineService $timelineService;

    public function __construct()
    {
        $this->timelineService = new CareerTimelineService();
    }

    /**
     * صفحة البحث عن الموظفين
     */
    public function index(Request $request): View
    {
        $employees = null;
        $facilities = Facility::orderBy('name')->get();

        if ($request->filled('search') || $request->filled('facility_id')) {
            $query = Employee::with(['facility', 'get_job_grade', 'get_career_stage']);

            if ($request->filled('search')) {
                $search = $request->input('search');
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                      ->orWhere('job_number', 'like', "%{$search}%");
                });
            }

            if ($request->filled('facility_id')) {
                $query->where('facility_id', $request->input('facility_id'));
            }

            $employees = $query->orderBy('full_name')->paginate(20);
        }

        return view('hr.career-timeline.index', compact('employees', 'facilities'));
    }

    /**
     * عرض المسار الوظيفي للموظف
     */
    public function show(Request $request, Employee $employee)
    {
        $employee->load(['facility', 'get_job_grade', 'get_career_stage']);
        $timeline = $this->timelineService->getFullTimeline($employee->id);
        $summary = $this->timelineService->getTimelineSummary($employee->id);

        // إذا كان الطلب AJAX، نرجع JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'employee' => [
                    'id' => $employee->id,
                    'full_name' => $employee->full_name,
                    'employee_number' => $employee->employee_number ?? null,
                ],
                'summary' => $summary,
                'timeline' => $timeline->map(function ($entry) {
                    return [
                        'id' => $entry->id,
                        'sequence_number' => $entry->sequence_number,
                        'event_type' => $entry->event_type,
                        'event_type_name' => $entry->event_type_name,
                        'from_job_grade' => $entry->fromJobGrade?->name ?? $entry->from_job_grade,
                        'to_job_grade' => $entry->toJobGrade?->name ?? $entry->to_job_grade,
                        'from_career_stage' => $entry->fromCareerStage?->name ?? $entry->from_career_stage,
                        'to_career_stage' => $entry->toCareerStage?->name ?? $entry->to_career_stage,
                        'old_salary' => $entry->old_salary,
                        'new_salary' => $entry->new_salary,
                        'salary_difference' => $entry->salary_difference,
                        'order_number' => $entry->order_number,
                        'order_date' => $entry->order_date?->format('Y-m-d'),
                        'start_date' => $entry->start_date?->format('Y-m-d'),
                        'end_date' => $entry->end_date?->format('Y-m-d'),
                        'original_eligibility_date' => $entry->original_eligibility_date?->format('Y-m-d'),
                        'adjusted_eligibility_date' => $entry->adjusted_eligibility_date?->format('Y-m-d'),
                        'is_advanced' => $entry->is_advanced,
                        'is_delayed' => $entry->is_delayed,
                        'appreciation_letters_count' => $entry->appreciation_letters_count,
                        'appreciation_months_credited' => $entry->appreciation_months_credited,
                        'appreciation_letters_details' => $entry->appreciation_letters_details,
                        'penalty_delay_months' => $entry->penalty_delay_months,
                        'leave_delay_months' => $entry->leave_delay_months,
                        'absence_delay_days' => $entry->absence_delay_days,
                        'total_delay_months' => $entry->total_delay_months,
                        'leaves_during_stage' => $entry->leaves_during_stage,
                        'penalties_during_stage' => $entry->penalties_during_stage,
                        'absences_during_stage' => $entry->absences_during_stage,
                        'is_current_stage' => $entry->is_current_stage,
                        'is_corrected' => $entry->is_corrected,
                        'duration_in_months' => $entry->duration_in_months,
                    ];
                }),
            ]);
        }

        // إرجاع الـ View
        return view('hr.career-timeline.show', compact('employee', 'timeline', 'summary'));
    }

    /**
     * تصحيح مرحلة معينة
     */
    public function correct(Request $request, EmployeeCareerTimeline $entry): JsonResponse
    {
        $validated = $request->validate([
            // حقول الدرجة والمرحلة
            'to_job_grade' => 'nullable|exists:job_grade,id',
            'to_career_stage' => 'nullable|exists:career_stage,id',
            'start_date' => 'nullable|date',
            'imported_job_grade_date' => 'nullable|date',
            // حقول كتب الشكر والتأخير
            'appreciation_months_credited' => 'nullable|integer|min:0|max:12',
            'appreciation_letters_count' => 'nullable|integer|min:0',
            'appreciation_letters_details' => 'nullable|array',
            'penalty_delay_months' => 'nullable|integer|min:0',
            'leave_delay_months' => 'nullable|integer|min:0',
            'absence_delay_days' => 'nullable|integer|min:0',
            'correction_notes' => 'nullable|string|max:500',
        ]);

        $result = $this->timelineService->correctStage($entry->id, $validated);

        if ($result['success']) {
            // إعادة تحميل بيانات الموظف لإرجاع التواريخ المحدثة
            $employee = $entry->employee->fresh();
            $updatedEntry = $entry->fresh();

            return response()->json([
                'success' => true,
                'message' => 'تم تصحيح المرحلة وإعادة حساب المراحل اللاحقة',
                'updated_entries' => $result['cascade_result']['updated_count'] ?? 0,
                'employee_dates' => [
                    'next_allowance_date' => $employee->next_allowance_date?->format('Y-m-d'),
                    'next_promotion_date' => $employee->next_promotion_date?->format('Y-m-d'),
                    'career_stage_date' => $employee->career_stage_date?->format('Y-m-d'),
                    'job_grade_date' => $employee->job_grade_date?->format('Y-m-d'),
                ],
                'entry' => [
                    'id' => $updatedEntry->id,
                    'original_eligibility_date' => $updatedEntry->original_eligibility_date?->format('Y-m-d'),
                    'adjusted_eligibility_date' => $updatedEntry->adjusted_eligibility_date?->format('Y-m-d'),
                ],
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'فشل في تصحيح المرحلة',
            'error' => $result['error'],
        ], 500);
    }

    /**
     * إعادة حساب من مرحلة معينة (Cascade)
     */
    public function recalculate(EmployeeCareerTimeline $entry): JsonResponse
    {
        $result = $this->timelineService->cascadeRecalculate($entry->id);

        if ($result['success']) {
            // إعادة تحميل بيانات الموظف لإرجاع التواريخ المحدثة
            $employee = $entry->employee->fresh();

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'updated_count' => $result['updated_count'],
                'employee_dates' => [
                    'next_allowance_date' => $employee->next_allowance_date?->format('Y-m-d'),
                    'next_promotion_date' => $employee->next_promotion_date?->format('Y-m-d'),
                    'career_stage_date' => $employee->career_stage_date?->format('Y-m-d'),
                    'job_grade_date' => $employee->job_grade_date?->format('Y-m-d'),
                ],
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'فشل في إعادة الحساب',
            'error' => $result['error'],
        ], 500);
    }

    /**
     * الحصول على ملخص المسار الوظيفي
     */
    public function summary(Employee $employee): JsonResponse
    {
        $summary = $this->timelineService->getTimelineSummary($employee->id);

        return response()->json([
            'success' => true,
            'summary' => $summary,
        ]);
    }

    /**
     * الحصول على كتب الشكر المتاحة للموظف في مرحلة معينة
     */
    public function getAvailableLetters(EmployeeCareerTimeline $entry): JsonResponse
    {
        $employee = $entry->employee;

        // كتب الشكر المستخدمة حالياً في هذه المرحلة
        $currentLetterIds = collect($entry->appreciation_letters_details ?? [])
            ->pluck('letter_id')
            ->toArray();

        // كتب الشكر المستخدمة في مراحل أخرى (للعلاوة أو الترفيع)
        $usedInOtherStages = \App\Models\HR\AppreciationLetterUsage::where('employee_id', $employee->id)
            ->whereIn('used_for', ['allowance', 'promotion', 'allowance_correction', 'promotion_correction'])
            ->pluck('appreciation_letter_id')
            ->toArray();

        // كتب صادرة خلال إجازة لا تمنح قدم (معين متفرغ): تظهر بس ما تنختار
        $noCreditPeriods = \App\Models\HR\EmployeeLeave::noAppreciationCreditPeriods([$employee->id])[$employee->id] ?? [];

        // كتاب رئيس وزراء بعد أول كتابين بالخدمة = شهر
        $effectivePm = \App\Models\HR\AppreciationLetter::effectivePmLetterIds([$employee])[$employee->id] ?? [];

        // جلب جميع كتب الشكر الصادرة للموظف
        $letters = \App\Models\HR\AppreciationLetter::where('status', 'issued')
            ->orderBy('letter_date', 'desc')
            ->get()
            ->filter(function ($letter) use ($employee) {
                return $letter->appliesToEmployee($employee);
            })
            ->map(function ($letter) use ($employee, $currentLetterIds, $usedInOtherStages, $noCreditPeriods, $effectivePm) {
                $months = $letter->creditMonthsFor($employee, $effectivePm);
                $isSelected = in_array($letter->id, $currentLetterIds);
                $isUsedElsewhere = in_array($letter->id, $usedInOtherStages) && !$isSelected;

                return [
                    'id' => $letter->id,
                    'letter_number' => $letter->letter_number,
                    'letter_date' => $letter->letter_date?->format('Y-m-d'),
                    'title' => $letter->title,
                    'type' => $letter->type,
                    'letter_category' => $letter->letter_category,
                    'category_name' => $letter->letter_category === 'prime_minister'
                        ? ($months === 6 ? 'رئيس الوزراء' : 'رئيس الوزراء (زايد عن الحد - شهر)')
                        : 'اعتيادي',
                    'months' => $months,
                    'is_selected' => $isSelected,
                    'is_used_elsewhere' => $isUsedElsewhere,
                    'no_credit_leave' => !$isSelected && \App\Models\HR\EmployeeLeave::dateInPeriods($letter->letter_date, $noCreditPeriods),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'letters' => $letters,
            'current_details' => $entry->appreciation_letters_details ?? [],
        ]);
    }

    /**
     * عرض تفاصيل مرحلة معينة
     */
    public function showEntry(EmployeeCareerTimeline $entry): JsonResponse
    {
        $entry->load([
            'employee',
            'fromJobGrade',
            'toJobGrade',
            'fromCareerStage',
            'toCareerStage',
            'fromJobTitle',
            'toJobTitle',
            'administrativeOrder',
        ]);

        return response()->json([
            'success' => true,
            'entry' => [
                'id' => $entry->id,
                'employee' => [
                    'id' => $entry->employee->id,
                    'full_name' => $entry->employee->full_name,
                ],
                'sequence_number' => $entry->sequence_number,
                'event_type' => $entry->event_type,
                'event_type_name' => $entry->event_type_name,
                'from_job_grade' => $entry->fromJobGrade,
                'to_job_grade' => $entry->toJobGrade,
                'from_career_stage' => $entry->fromCareerStage,
                'to_career_stage' => $entry->toCareerStage,
                'from_job_title' => $entry->fromJobTitle,
                'to_job_title' => $entry->toJobTitle,
                'old_salary' => $entry->old_salary,
                'new_salary' => $entry->new_salary,
                'administrative_order' => $entry->administrativeOrder,
                'order_number' => $entry->order_number,
                'order_date' => $entry->order_date?->format('Y-m-d'),
                'start_date' => $entry->start_date?->format('Y-m-d'),
                'end_date' => $entry->end_date?->format('Y-m-d'),
                'original_eligibility_date' => $entry->original_eligibility_date?->format('Y-m-d'),
                'adjusted_eligibility_date' => $entry->adjusted_eligibility_date?->format('Y-m-d'),
                'appreciation_letters_count' => $entry->appreciation_letters_count,
                'appreciation_months_credited' => $entry->appreciation_months_credited,
                'appreciation_letters_details' => $entry->appreciation_letters_details,
                'leaves_during_stage' => $entry->leaves_during_stage,
                'penalties_during_stage' => $entry->penalties_during_stage,
                'absences_during_stage' => $entry->absences_during_stage,
                'penalty_delay_months' => $entry->penalty_delay_months,
                'leave_delay_months' => $entry->leave_delay_months,
                'absence_delay_days' => $entry->absence_delay_days,
                'calculation_snapshot' => $entry->calculation_snapshot,
                'is_current_stage' => $entry->is_current_stage,
                'is_corrected' => $entry->is_corrected,
                'correction_notes' => $entry->correction_notes,
                'previous_stage' => $entry->previousStage()?->only(['id', 'sequence_number', 'event_type']),
                'next_stage' => $entry->nextStage()?->only(['id', 'sequence_number', 'event_type']),
            ],
        ]);
    }

    /**
     * الحصول على بيانات نموذج التصويب (الدرجات والمراحل)
     */
    public function getCorrectionFormData(): JsonResponse
    {
        $jobGrades = Job_Grade::orderBy('id')->get()->map(function ($grade) {
            return ['id' => $grade->id, 'name' => $grade->job_grade];
        });
        $careerStages = Career_Stage::orderBy('id')->get()->map(function ($stage) {
            return ['id' => $stage->id, 'name' => $stage->career_stage];
        });

        return response()->json([
            'success' => true,
            'job_grades' => $jobGrades,
            'career_stages' => $careerStages,
        ]);
    }
}
