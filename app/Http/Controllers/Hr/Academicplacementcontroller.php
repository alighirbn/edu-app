<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\AcademicPlacementOrder;
use App\Services\EmployeeCalculation\AcademicPlacementOrderService;
use App\Services\EmployeeCalculation\AcademicPlacementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AcademicPlacementController extends Controller
{
    protected AcademicPlacementOrderService $orderService;
    protected AcademicPlacementService $placementService;

    public function __construct()
    {
        $this->orderService = new AcademicPlacementOrderService();
        $this->placementService = new AcademicPlacementService();
    }

    /**
     * عرض قائمة أوامر احتساب الشهادة
     */
    public function index(Request $request)
    {
        $query = AcademicPlacementOrder::with(['details', 'creator']);

        // تصفية حسب النوع
        if ($request->has('placement_type')) {
            if ($request->placement_type === 'higher_only') {
                $query->higherOnly();
            } else {
                $query->all();
            }
        }

        // تصفية حسب الحالة
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // تصفية حسب السنة
        if ($request->has('year')) {
            $query->whereYear('created_date', $request->year);
        }

        $orders = $query->orderBy('created_date', 'desc')->paginate(20);

        return view('hr.academic_placement.index', compact('orders'));
    }

    /**
     * صفحة إنشاء قائمة احتساب شهادة جديدة
     */
    public function create(Request $request)
    {
        $placementType = $request->input('placement_type', 'all');
        $academicAchievements = \App\Models\Basic\Employee\Academic_Achievement::select('id', 'academic_achievement', 'min_job_grade_id', 'min_career_stage_id', 'amount')
            ->orderBy('amount')
            ->get();

        $jobTitles = \App\Models\Basic\Employee\Job_Title::select('id', 'job_title', 'job_category_id', 'job_grade_id')
            ->orderBy('job_title')
            ->get();

        $jobGrades = \App\Models\Basic\Employee\Job_Grade::select('id', 'job_grade')
            ->orderBy('id', 'desc')
            ->get();

        $careerStages = \App\Models\Basic\Employee\Career_Stage::select('id', 'career_stage')
            ->orderBy('id')
            ->get();

        return view('hr.academic_placement.create', compact('placementType', 'academicAchievements', 'jobTitles', 'jobGrades', 'careerStages'));
    }

    /**
     * ✅ إنشاء قائمة احتساب شهادة
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'employee_data' => 'required|array',
            'employee_data.*.employee_id' => 'required|exists:employees,id',
            'employee_data.*.academic_achievement_id' => 'required|exists:academic_achievements,id',
            'employee_data.*.new_job_title_id' => 'required|exists:job_title,id',
            'employee_data.*.new_job_grade_id' => 'required|exists:job_grade,id',
            'employee_data.*.new_career_stage_id' => 'required|exists:career_stage,id',
            'employee_data.*.graduation_date' => 'required|date',
            'placement_type' => 'required|in:all,higher_only',
            // ✅ حقول التسريع (اختيارية - يحددها المستخدم)
            'employee_data.*.is_acceleration_eligible' => 'nullable|boolean',
            'employee_data.*.acceleration_type' => 'nullable|in:same_category,different_category,no_acceleration',
            'employee_data.*.target_job_grade' => 'nullable|exists:job_grade,id',
            'employee_data.*.target_career_stage' => 'nullable|exists:career_stage,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->orderService->createPlacementOrder(
            $request->employee_data,
            $request->placement_type
        );

        if ($result['success']) {
            return redirect()->route('hr.academic-placement.show', $result['order_id'])
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message'])
            ->withInput();
    }

    /**
     * عرض تفاصيل أمر احتساب الشهادة
     */
    public function show($id)
    {
        $order = AcademicPlacementOrder::with([
            'creator',
            'protocolCreator',
            'decisionCreator',
            'issuer',
            'executor'
        ])->findOrFail($id);

        // Paginate the details
        $details = $order->details()
            ->with([
                'employee.facility',
                'employee.jobTitle',
                'employee.jobGrade',
                'employee.careerStage',
                'academicAchievement',
                'fromJobTitle',
                'toJobTitle',
                'fromJobGrade',
                'toJobGrade',
                'fromCareerStage',
                'toCareerStage'
            ])
            ->paginate(50);

        return view('hr.academic_placement.show', compact('order', 'details'));
    }

    /**
     * ✅ API: جلب قائمة العناوين الوظيفية
     */
    public function getJobTitles(Request $request)
    {
        try {
            $jobTitles = \App\Models\Basic\Employee\Job_Title::select('id', 'job_title')
                ->orderBy('job_title')
                ->get();

            return response()->json([
                'success' => true,
                'job_titles' => $jobTitles
            ]);
        } catch (\Exception $e) {
            Log::error('خطأ في جلب العناوين الوظيفية', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * ✅ API: حساب العنوان الوظيفي الجديد بعد احتساب الشهادة
     */
    public function calculateNewJobTitle(Request $request)
    {
        try {
            $employeeId = $request->input('employee_id');
            $academicAchievementId = $request->input('academic_achievement_id');
            $graduationDate = $request->input('graduation_date');

            if (!$employeeId || !$academicAchievementId || !$graduationDate) {
                return response()->json([
                    'success' => false,
                    'message' => 'البيانات المطلوبة غير مكتملة'
                ]);
            }

            $employee = \App\Models\Basic\Employee\Employee::with('jobTitle')->find($employeeId);

            if (!$employee) {
                return response()->json([
                    'success' => false,
                    'message' => 'الموظف غير موجود'
                ]);
            }

            // حساب البيانات الجديدة
            $placementResult = $this->placementService->calculateAcademicPlacement(
                $employee,
                $academicAchievementId,
                \Carbon\Carbon::parse($graduationDate)
            );

            if (!$placementResult['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $placementResult['message']
                ]);
            }

            // جلب العنوان الوظيفي الجديد
            $newJobTitle = \App\Models\Basic\Employee\Job_Title::find($placementResult['new_job_title_id']);

            return response()->json([
                'success' => true,
                'old_job_title_id' => $placementResult['old_job_title_id'],
                'old_job_title' => $employee->jobTitle?->job_title,
                'new_job_title_id' => $placementResult['new_job_title_id'],
                'new_job_title' => $newJobTitle?->job_title,
                'new_grade_id' => $placementResult['new_grade_id'],
                'new_stage_id' => $placementResult['new_stage_id'],
                // ✅ معلومات التسريع المقترحة (يمكن للمستخدم تعديلها)
                'acceleration_suggestion' => $placementResult['acceleration'] ?? null,
            ]);
        } catch (\Exception $e) {
            Log::error('خطأ في حساب العنوان الوظيفي الجديد', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * ✅ API: البحث عن الموظفين المؤهلين
     */
    public function getEligibleEmployees(Request $request)
    {
        try {
            $employeeIds = $request->input('employee_ids');
            $placementType = $request->input('placement_type', 'all');
            $limit = $request->input('limit', 500);
            $search = $request->input('search');

            $eligibleEmployees = $this->orderService->getEligibleEmployees($employeeIds, $placementType, $search);

            // تحديد العدد
            if ($limit && $eligibleEmployees->count() > $limit) {
                $totalCount = $eligibleEmployees->count();
                $eligibleEmployees = $eligibleEmployees->take($limit);
            } else {
                $totalCount = $eligibleEmployees->count();
            }

            $employees = $eligibleEmployees->map(function ($employee) {
                return [
                    'id' => $employee->id,
                    'full_name' => $employee->full_name,
                    'job_number' => $employee->job_number,
                    'job_grade_id' => $employee->job_grade_id,
                    'career_stage_id' => $employee->career_stage_id,
                    'academic_achievement_id' => $employee->academic_achievement_id,
                    'academic_achievement' => $employee->get_academic_achievement?->academic_achievement,
                    'nominal_salary' => $employee->nominal_salary,
                    'job_title_id' => $employee->job_title_id,
                    'job_title' => $employee->jobTitle?->job_title,
                ];
            });

            return response()->json([
                'success' => true,
                'employees' => $employees,
                'employees_count' => $employees->count(),
                'total_count' => $totalCount,
                'showing' => $employees->count(),
                'message' => $totalCount > $employees->count()
                    ? "يتم عرض {$employees->count()} من أصل {$totalCount} موظف"
                    : "جميع الموظفين ({$totalCount})",
            ]);
        } catch (\Exception $e) {
            Log::error('خطأ في جلب الموظفين المؤهلين', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'employees_count' => 0,
            ]);
        }
    }

    // ========== مراحل المحضر ==========

    /**
     * ✅ صفحة إرسال للمحضر
     */
    public function sendToProtocolForm($id)
    {
        $order = AcademicPlacementOrder::with(['details' => function($query) {
            $query->limit(100);
        }, 'details.employee'])->findOrFail($id);

        if (!$order->isDraft()) {
            return redirect()->route('hr.academic-placement.show', $id)
                ->with('error', 'الأمر ليس في حالة مسودة');
        }

        return view('hr.academic_placement.send_to_protocol', compact('order'));
    }

    /**
     * ✅ إرسال الأمر للمحضر
     */
    public function sendToProtocol($id)
    {
        $result = $this->orderService->sendToProtocol($id);

        if ($result['success']) {
            return redirect()->route('hr.academic-placement.show', $id)
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }

    /**
     * ✅ صفحة إنشاء المحضر
     */
    public function createProtocolForm($id)
    {
        $order = AcademicPlacementOrder::with(['details' => function($query) {
            $query->limit(100);
        }, 'details.employee'])->findOrFail($id);

        if (!$order->isDraft() && !$order->isPendingProtocol()) {
            return redirect()->route('hr.academic-placement.show', $id)
                ->with('error', 'لا يمكن إنشاء المحضر في هذه المرحلة');
        }

        return view('hr.academic_placement.create_protocol', compact('order'));
    }

    /**
     * ✅ إنشاء المحضر
     */
    public function createProtocol(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'protocol_number' => 'required|string|max:100|unique:academic_placement_orders,protocol_number',
            'protocol_date' => 'required|date',
        ], [
            'protocol_number.unique' => 'رقم المحضر موجود مسبقاً',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->orderService->createProtocol(
            $id,
            $request->protocol_number,
            Carbon::parse($request->protocol_date)
        );

        if ($result['success']) {
            return redirect()->route('hr.academic-placement.show', $id)
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message'])
            ->withInput();
    }

    // ========== مراحل القرار ==========

    /**
     * ✅ صفحة إرسال للقرار
     */
    public function sendToDecisionForm($id)
    {
        $order = AcademicPlacementOrder::with(['details' => function($query) {
            $query->limit(100);
        }, 'details.employee'])->findOrFail($id);

        if (!$order->hasProtocol()) {
            return redirect()->route('hr.academic-placement.show', $id)
                ->with('error', 'يجب إنشاء المحضر أولاً');
        }

        return view('hr.academic_placement.send_to_decision', compact('order'));
    }

    /**
     * ✅ إرسال الأمر للقرار
     */
    public function sendToDecision($id)
    {
        $result = $this->orderService->sendToDecision($id);

        if ($result['success']) {
            return redirect()->route('hr.academic-placement.show', $id)
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }

    /**
     * ✅ صفحة إصدار القرار
     */
    public function issueDecisionForm($id)
    {
        $order = AcademicPlacementOrder::with(['details' => function($query) {
            $query->limit(100);
        }, 'details.employee'])->findOrFail($id);

        if (!$order->hasProtocol() || $order->hasDecision()) {
            return redirect()->route('hr.academic-placement.show', $id)
                ->with('error', 'لا يمكن إصدار القرار في هذه المرحلة');
        }

        return view('hr.academic_placement.issue_decision', compact('order'));
    }

    /**
     * ✅ إصدار القرار
     */
    public function issueDecision(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'decision_number' => 'required|string|max:100|unique:academic_placement_orders,decision_number',
            'decision_date' => 'required|date',
        ], [
            'decision_number.unique' => 'رقم القرار موجود مسبقاً',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->orderService->issueDecision(
            $id,
            $request->decision_number,
            Carbon::parse($request->decision_date)
        );

        if ($result['success']) {
            return redirect()->route('hr.academic-placement.show', $id)
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message'])
            ->withInput();
    }

    // ========== مراحل الأمر الإداري ==========

    /**
     * ✅ صفحة إرسال للأمر الإداري
     */
    public function sendToAdministrativeOrderForm($id)
    {
        $order = AcademicPlacementOrder::with(['details' => function($query) {
            $query->limit(100);
        }, 'details.employee'])->findOrFail($id);

        if (!$order->hasDecision()) {
            return redirect()->route('hr.academic-placement.show', $id)
                ->with('error', 'يجب إصدار القرار أولاً');
        }

        return view('hr.academic_placement.send_to_administrative_order', compact('order'));
    }

    /**
     * ✅ إرسال للأمر الإداري
     */
    public function sendToAdministrativeOrder($id)
    {
        $result = $this->orderService->sendToAdministrativeOrder($id);

        if ($result['success']) {
            return redirect()->route('hr.academic-placement.show', $id)
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }

    /**
     * ✅ صفحة إصدار الأمر الإداري
     */
    public function issueAdministrativeOrderForm($id)
    {
        $order = AcademicPlacementOrder::with(['details' => function($query) {
            $query->limit(100);
        }, 'details.employee'])->findOrFail($id);

        if (!$order->hasDecision() || $order->isIssued() || $order->isExecuted()) {
            return redirect()->route('hr.academic-placement.show', $id)
                ->with('error', 'لا يمكن إصدار الأمر الإداري في هذه المرحلة');
        }

        return view('hr.academic_placement.issue_administrative_order', compact('order'));
    }

    /**
     * ✅ إصدار الأمر الإداري
     */
    public function issueAdministrativeOrder(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'administrative_order_number' => 'required|string|max:100|unique:academic_placement_orders,administrative_order_number',
            'administrative_order_date' => 'required|date',
        ], [
            'administrative_order_number.unique' => 'رقم الأمر الإداري موجود مسبقاً',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->orderService->issueAdministrativeOrder(
            $id,
            $request->administrative_order_number,
            Carbon::parse($request->administrative_order_date)
        );

        if ($result['success']) {
            return redirect()->route('hr.academic-placement.show', $id)
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message'])
            ->withInput();
    }

    // ========== التنفيذ ==========

    /**
     * ✅ صفحة تنفيذ الأمر
     */
    public function executeForm($id)
    {
        $order = AcademicPlacementOrder::with(['details' => function($query) {
            $query->limit(100);
        }, 'details.employee'])->findOrFail($id);

        if (!$order->isIssued()) {
            return redirect()->route('hr.academic-placement.show', $id)
                ->with('error', 'لا يمكن تنفيذ الأمر، يجب أن يكون صادراً');
        }

        return view('hr.academic_placement.execute', compact('order'));
    }

    /**
     * ✅ تنفيذ الأمر
     */
    public function execute(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'execution_date' => 'required|date',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $order = AcademicPlacementOrder::findOrFail($id);

        if ($order->isExecuted()) {
            return redirect()->route('hr.academic-placement.index')
                ->with('error', 'هذا الأمر تم تنفيذه مسبقاً في تاريخ ' . optional($order->execution_date)->format('Y-m-d'));
        }

        $executionDate = Carbon::parse($request->execution_date);

        $result = $this->orderService->executeOrder($id, $executionDate);

        if ($result['success']) {
            $message = $result['message'];

            return redirect()->route('hr.academic-placement.index')
                ->with('success', $message)
                ->with('execution_details', $result);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }

    /**
     * حذف أمر (المسودات فقط)
     */
    public function destroy($id)
    {
        $result = $this->orderService->deleteOrder($id);

        if ($result['success']) {
            return redirect()->route('hr.academic-placement.index')
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }

    /**
     * ✅ طباعة قائمة الأمر
     */
    public function printList($id)
    {
        $order = AcademicPlacementOrder::with([
            'details.employee.facility',
            'details.employee.jobTitle',
            'details.employee.jobGrade',
            'details.employee.careerStage',
            'details.academicAchievement',
            'details.fromJobTitle',
            'details.toJobTitle',
            'details.fromJobGrade',
            'details.toJobGrade',
            'details.fromCareerStage',
            'details.toCareerStage'
        ])->findOrFail($id);

        return view('hr.academic_placement.print', compact('order'));
    }

    // ========== آلية التسريع وفق قرار (103) ==========

    /**
     * ✅ عرض حالة التسريع للموظف
     */
    public function showEmployeeAcceleration($employeeId)
    {
        $accelerationService = new \App\Services\EmployeeCalculation\AccelerationService();
        $employee = \App\Models\Basic\Employee\Employee::findOrFail($employeeId);

        $accelerationStatus = $accelerationService->getEmployeeAccelerationStatus($employeeId);

        return view('hr.academic_placement.acceleration_status', compact('employee', 'accelerationStatus'));
    }

    /**
     * ✅ API: تحديث حالة الدورة التدريبية
     */
    public function markTrainingCompleted(Request $request, $accelerationId)
    {
        try {
            $accelerationService = new \App\Services\EmployeeCalculation\AccelerationService();
            $acceleration = \App\Models\HR\AcademicPlacementAcceleration::findOrFail($accelerationId);

            $trainingCourseId = $request->input('training_course_id');

            $result = $accelerationService->markTrainingCompleted($acceleration, $trainingCourseId);

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message']
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $result['message']
            ], 400);
        } catch (\Exception $e) {
            Log::error('خطأ في تحديث حالة الدورة التدريبية', [
                'acceleration_id' => $accelerationId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ تنفيذ ترقية بالتسريع
     */
    public function executeAcceleration(Request $request, $accelerationId)
    {
        try {
            $accelerationService = new \App\Services\EmployeeCalculation\AccelerationService();
            $acceleration = \App\Models\HR\AcademicPlacementAcceleration::findOrFail($accelerationId);

            $executionDate = $request->input('execution_date')
                ? \Carbon\Carbon::parse($request->input('execution_date'))
                : now();

            $result = $accelerationService->executeAcceleration($acceleration, $executionDate);

            if ($result['success']) {
                return redirect()->back()->with('success', $result['message']);
            }

            return redirect()->back()->with('error', $result['message']);
        } catch (\Exception $e) {
            Log::error('خطأ في تنفيذ الترقية بالتسريع', [
                'acceleration_id' => $accelerationId,
                'error' => $e->getMessage()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ: ' . $e->getMessage());
        }
    }

    /**
     * ✅ عرض الترقيات المستحقة
     */
    public function eligibleAccelerations()
    {
        $accelerationService = new \App\Services\EmployeeCalculation\AccelerationService();
        $accelerations = $accelerationService->getEligibleAccelerations();

        return view('hr.academic_placement.eligible_accelerations', compact('accelerations'));
    }
}
