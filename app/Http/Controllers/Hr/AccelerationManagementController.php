<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Hr\AcademicPlacementAcceleration;
use App\Models\Hr\TrainingCourse;
use App\Services\EmployeeCalculation\AccelerationService;
use Illuminate\Http\Request;

class AccelerationManagementController extends Controller
{
    protected $accelerationService;

    public function __construct()
    {
        $this->accelerationService = new AccelerationService();
    }

    /**
     * عرض صفحة إدارة التسريع
     */
    public function index(Request $request)
    {
        $status = $request->get('status', 'all');

        $query = AcademicPlacementAcceleration::with([
            'employee',
            'orderDetail.order',
            'trainingCourse',
            'fromJobGrade',
            'toJobGrade',
            'fromCareerStage',
            'toCareerStage'
        ]);

        // فلترة حسب الحالة
        if ($status === 'pending') {
            $query->where('status', 'pending');
        } elseif ($status === 'eligible') {
            $query->where('status', 'eligible')
                  ->where('eligibility_date', '<=', now())
                  ->where('training_course_completed', true);
        } elseif ($status === 'awaiting_training') {
            $query->where('status', 'pending')
                  ->where('training_course_completed', false);
        } elseif ($status === 'executed') {
            $query->where('status', 'executed');
        }

        $accelerations = $query->orderBy('eligibility_date', 'asc')
                              ->paginate(50);

        $trainingCourses = TrainingCourse::available()->get();

        // إحصائيات
        $stats = [
            'total' => AcademicPlacementAcceleration::count(),
            'pending' => AcademicPlacementAcceleration::where('status', 'pending')->count(),
            'eligible' => AcademicPlacementAcceleration::where('status', 'eligible')->count(),
            'executed' => AcademicPlacementAcceleration::where('status', 'executed')->count(),
            'awaiting_training' => AcademicPlacementAcceleration::where('training_course_completed', false)
                                                                ->whereIn('status', ['pending', 'eligible'])
                                                                ->count(),
        ];

        return view('hr.acceleration.index', compact('accelerations', 'trainingCourses', 'stats', 'status'));
    }

    /**
     * API: تسجيل إكمال الدورة التدريبية
     */
    public function markTrainingCompleted(Request $request, $accelerationId)
    {
        try {
            $validated = $request->validate([
                'training_course_id' => 'required|exists:training_courses,id',
            ]);

            $acceleration = AcademicPlacementAcceleration::findOrFail($accelerationId);

            $result = $this->accelerationService->markTrainingCompleted(
                $acceleration,
                $validated['training_course_id']
            );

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
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * API: تنفيذ الترقية بالتسريع
     */
    public function executeAcceleration(Request $request, $accelerationId)
    {
        try {
            $acceleration = AcademicPlacementAcceleration::findOrFail($accelerationId);

            $executionDate = $request->input('execution_date')
                ? \Carbon\Carbon::parse($request->input('execution_date'))
                : null;

            $result = $this->accelerationService->executeAcceleration($acceleration, $executionDate);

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
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * عرض تفاصيل موظف محدد
     */
    public function showEmployeeAcceleration($employeeId)
    {
        $result = $this->accelerationService->getEmployeeAccelerationStatus($employeeId);

        if (!$result['has_acceleration']) {
            return redirect()->back()->with('error', 'الموظف غير مشمول بآلية التسريع');
        }

        $employee = \App\Models\Basic\Employee\Employee::findOrFail($employeeId);
        $accelerations = $result['accelerations'];

        return view('hr.acceleration.employee-details', compact('employee', 'accelerations', 'result'));
    }

    /**
     * تحديث الحالات تلقائياً (يمكن تشغيله من Cron Job)
     */
    public function updateEligibleStatuses()
    {
        $result = $this->accelerationService->updateEligibleStatus();

        return response()->json($result);
    }
}
