<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use App\Services\EmployeeCalculation\AcademicPlacementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class AcademicPlacementController extends Controller
{
    protected AcademicPlacementService $service;

    public function __construct()
    {
        $this->service = new AcademicPlacementService();
    }

    /**
     * عرض قائمة الموظفين الذين يحتاجون تسكين
     */
    public function index()
    {
        // الموظفون الذين شهادتهم الحالية أعلى من شهادة التعيين
        $employees = Employee::with([
            'get_job_grade',
            'get_career_stage',
            'get_academic_achievement',
            'get_first_academic_achievement'
        ])
            ->whereNotNull('academic_achievement_id')
            ->whereColumn('academic_achievement_id', '>', 'first_academic_achievement_id')
            ->orWhereNull('first_academic_achievement_id')
            ->paginate(20);

        // فحص كل موظف إذا كان يحتاج تسكين فعلاً
        $employeesData = $employees->map(function ($employee) {
            return [
                'employee' => $employee,
                'needs_placement' => $this->service->needsPlacement($employee),
                'last_placement' => $employee->last_academic_placement_date
                    ? Carbon::parse($employee->last_academic_placement_date)->format('Y-m-d')
                    : 'لم يتم التسكين',
            ];
        });

        return view('hr.academic_placement.index', [
            'employees' => $employees,
            'employeesData' => $employeesData,
        ]);
    }

    /**
     * نموذج تسكين موظف جديد
     */
    public function create(Request $request)
    {
        $employeeId = $request->query('employee_id');

        if (!$employeeId) {
            return redirect()
                ->route('hr.academic-placement.index')
                ->with('error', 'يجب تحديد الموظف');
        }

        $employee = Employee::with([
            'get_job_grade',
            'get_career_stage',
            'get_academic_achievement'
        ])->findOrFail($employeeId);

        // التحقق من إمكانية التسكين
        if (!$this->service->needsPlacement($employee)) {
            return redirect()
                ->route('hr.academic-placement.index')
                ->with('warning', 'هذا الموظف لا يحتاج لتسكين أكاديمي');
        }

        // تحديد نوع الشهادة
        $qualificationType = $this->getQualificationType($employee);

        // اقتراح تسكينات مناسبة
        $suggestions = $this->service->suggestPlacement($employee, $qualificationType);

        // قواعد الدرجات (1-10)
        $jobGrades = range(1, 10);

        // المراحل (1-11)
        $careerStages = range(1, 11);

        return view('hr.academic_placement.create', compact(
            'employee',
            'suggestions',
            'qualificationType',
            'jobGrades',
            'careerStages'
        ));
    }

    /**
     * حفظ التسكين
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'employee_id' => 'required|exists:employees,id',
                'new_grade_id' => 'required|integer|min:1|max:10',
                'new_stage_id' => 'required|integer|min:1|max:11',
                'qualification_type' => 'required|in:masters,phd',
                'placement_date' => 'required|date',
                'notes' => 'nullable|string|max:1000',
            ]);

            $employee = Employee::findOrFail($validated['employee_id']);

            // التحقق من الأهلية
            $eligibility = $this->service->canBePlaced(
                $employee,
                $validated['new_grade_id'],
                $validated['new_stage_id']
            );

            if (!$eligibility['can_place']) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', $eligibility['reason']);
            }

            // تنفيذ التسكين
            $result = $this->service->placeEmployee(
                $employee,
                $validated['new_grade_id'],
                $validated['new_stage_id'],
                $validated['qualification_type'],
                Carbon::parse($validated['placement_date'])
            );

            if ($result['success']) {
                Log::info("Academic placement completed for employee {$employee->id}", [
                    'employee_id' => $employee->id,
                    'from_grade' => $employee->previous_job_grade_id,
                    'to_grade' => $validated['new_grade_id'],
                    'academic_credit' => $result['academic_credit'],
                    'carried_service' => $result['carried_service'],
                ]);

                $message = $result['same_grade']
                    ? "تم التسكين بنجاح في نفس الدرجة. القدم الأكاديمي: {$result['academic_credit']} شهر، الفترة المدورة: {$result['carried_service']} شهر"
                    : "تم التسكين بنجاح في درجة جديدة. القدم الأكاديمي: {$result['academic_credit']} شهر";

                return redirect()
                    ->route('hr.academic-placement.show', $employee->id)
                    ->with('success', $message);
            } else {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', $result['error'] ?? 'حدث خطأ في التسكين');
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors($e->errors())
                ->with('error', 'يرجى التحقق من البيانات المدخلة');
        } catch (\Exception $e) {
            Log::error('خطأ في حفظ التسكين الأكاديمي: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'حدث خطأ: ' . $e->getMessage());
        }
    }

    /**
     * عرض تفاصيل تسكين موظف
     */
    public function show($employeeId)
    {
        $employee = Employee::with([
            'get_job_grade',
            'get_career_stage',
            'get_academic_achievement',
            'get_first_academic_achievement'
        ])->findOrFail($employeeId);

        // معلومات التسكين السابق
        $previousPlacement = [
            'grade' => $employee->previous_job_grade_id,
            'stage' => $employee->previous_career_stage_id,
            'date' => $employee->last_academic_placement_date,
        ];

        // الوضع الحالي
        $currentStatus = [
            'grade' => $employee->job_grade_id,
            'stage' => $employee->career_stage_id,
            'academic_credit' => $employee->academic_credit_months,
            'carried_service' => $employee->carried_service_months,
        ];

        return view('hr.academic_placement.show', compact(
            'employee',
            'previousPlacement',
            'currentStatus'
        ));
    }

    /**
     * عرض سجل التسكينات الأكاديمية
     */
    public function history()
    {
        $placements = Employee::with([
            'get_job_grade',
            'get_career_stage',
            'get_academic_achievement'
        ])
            ->whereNotNull('last_academic_placement_date')
            ->orderBy('last_academic_placement_date', 'desc')
            ->paginate(20);

        return view('hr.academic_placement.history', compact('placements'));
    }

    /**
     * تحديد نوع الشهادة (ماجستير أو دكتوراه)
     */
    protected function getQualificationType(Employee $employee): string
    {
        // هذا مثال - يعتمد على كيفية تخزين الشهادات في قاعدة البيانات

        if (!$employee->get_academic_achievement) {
            return 'masters';
        }

        $achievementName = strtolower($employee->get_academic_achievement->name ?? '');

        if (str_contains($achievementName, 'دكتوراه') || str_contains($achievementName, 'phd')) {
            return 'phd';
        }

        if (str_contains($achievementName, 'ماجستير') || str_contains($achievementName, 'master')) {
            return 'masters';
        }

        // افتراضي
        return 'masters';
    }

    /**
     * AJAX: الحصول على اقتراحات التسكين
     */
    public function getSuggestions(Request $request)
    {
        try {
            $employeeId = $request->input('employee_id');
            $qualificationType = $request->input('qualification_type', 'masters');

            $employee = Employee::findOrFail($employeeId);
            $suggestions = $this->service->suggestPlacement($employee, $qualificationType);

            return response()->json([
                'success' => true,
                'suggestions' => $suggestions,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * AJAX: التحقق من إمكانية التسكين
     */
    public function checkEligibility(Request $request)
    {
        try {
            $employeeId = $request->input('employee_id');
            $newGradeId = $request->input('new_grade_id');
            $newStageId = $request->input('new_stage_id');

            $employee = Employee::findOrFail($employeeId);

            $result = $this->service->canBePlaced($employee, $newGradeId, $newStageId);

            return response()->json([
                'success' => true,
                'can_place' => $result['can_place'],
                'reason' => $result['reason'],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }
    }
}
