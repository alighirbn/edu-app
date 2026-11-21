<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Facility\Facility;
use App\Models\HR\EmployeeCareerTimeline;
use App\Services\EmployeeCalculation\CareerTimelineService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Controller للمسار الوظيفي للموظف: عرض فقط.
 * تصويب تواريخ الاستحقاق من أوامر التصويب (CorrectionOrderController)،
 * وتصحيح الدرجة والمرحلة وتاريخ الدرجة من تصحيح البيانات (EmployeeDataCorrectionController).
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
}
