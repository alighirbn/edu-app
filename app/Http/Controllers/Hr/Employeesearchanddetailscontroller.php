<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use App\Models\HR\AllowanceHistory;
use App\Models\HR\PromotionHistory;
use App\Models\HR\AppreciationLetter;
use App\Models\HR\EmployeeLeave;
use App\Models\HR\EmployeePenalty;
use App\Services\EmployeeCalculation\AllowanceCalculationService;
use App\Services\EmployeeCalculation\PromotionCalculationService;
use App\Services\EmployeeCalculation\AppreciationService;
use App\Services\EmployeeCalculation\PenaltyService;
use Illuminate\Http\Request;

class EmployeeSearchAndDetailsController extends Controller
{
    protected $allowanceService;
    protected $promotionService;
    protected $appreciationService;
    protected $penaltyService;

    public function __construct()
    {
        $this->allowanceService = new AllowanceCalculationService();
        $this->promotionService = new PromotionCalculationService();
        $this->appreciationService = new AppreciationService();
        $this->penaltyService = new PenaltyService();
    }

    /**
     * صفحة البحث الرئيسية
     */
    public function index()
    {
        return view('hr.employee_search.index');
    }

    /**
     * البحث عن الموظفين - AJAX
     */
    public function search(Request $request)
    {
        $query = $request->get('q', '');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $employees = Employee::query()
            ->where(function ($q) use ($query) {
                $q->where('full_name', 'LIKE', "%{$query}%")
                    ->orWhere('job_number', 'LIKE', "%{$query}%");
            })
            ->with(['get_job_title', 'get_job_grade', 'get_career_stage', 'get_facility'])
            ->limit(20)
            ->get()
            ->map(function ($employee) {
                return [
                    'id' => $employee->id,
                    'full_name' => $employee->full_name,
                    'job_number' => $employee->job_number,
                    'job_title' => $employee->get_job_title?->job_title,
                    'job_grade' => $employee->get_job_grade?->job_grade,
                    'career_stage' => $employee->get_career_stage?->career_stage,
                    'facility' => $employee->get_facility?->facility_name,
                ];
            });

        return response()->json($employees);
    }

    /**
     * عرض التفاصيل الكاملة للموظف
     */
    public function show($employeeId)
    {
        $employee = Employee::with([
            'get_job_title',
            'get_job_grade',
            'get_career_stage',
            'get_facility',
            'get_academic_achievement',
        ])->findOrFail($employeeId);

        // معلومات الاستحقاق
        $allowanceEligibility = $this->allowanceService->isEligibleForAllowance($employee);
        $promotionEligibility = $this->promotionService->isEligibleForPromotion($employee);

        // تفاصيل الحسابات
        $allowanceDetails = $this->allowanceService->getAllowanceCalculationDetails($employee);
        $promotionDetails = $this->promotionService->getPromotionCalculationDetails($employee);

        // السجلات التاريخية
        $allowanceHistory = AllowanceHistory::where('employee_id', $employee->id)
            ->orderBy('allowance_date', 'desc')
            ->limit(10)
            ->get();

        $promotionHistory = PromotionHistory::where('employee_id', $employee->id)
            ->orderBy('promotion_date', 'desc')
            ->limit(10)
            ->get();

        // كتب الشكر
        $appreciationLetters = $this->appreciationService->getEmployeeAppreciationLetters($employee);
        $appreciationStats = [
            'total_count' => count($appreciationLetters),
            'this_year' => count($this->appreciationService->getEmployeeAppreciationLetters($employee, now()->year)),
            'total_months' => $employee->total_appreciation_months ?? 0,
        ];

        // العقوبات
        $penalties = $this->penaltyService->getEmployeePenalties($employee, true); // النافذة فقط
        $penaltyStats = $this->penaltyService->getPenaltyStatistics($employee);
        // الإجازات
        $leaves = EmployeeLeave::with('leaveType')
            ->where('employee_id', $employee->id)
            ->orderBy('start_date', 'desc')
            ->get();

        $leaveStats = [
            'total_leaves' => $leaves->count(),
            'annual_leaves' => $leaves->where('type', 'annual')->count(),
            'sick_leaves' => $leaves->where('type', 'sick')->count(),
        ];

        // آخر الحركات (مدمجة)
        $recentActivities = $this->getRecentActivities($employee);

        return view('hr.employee_search.show', compact(
            'employee',
            'allowanceEligibility',
            'promotionEligibility',
            'allowanceDetails',
            'promotionDetails',
            'allowanceHistory',
            'promotionHistory',
            'appreciationLetters',
            'appreciationStats',
            'penalties',
            'penaltyStats',
            'leaves',
            'leaveStats',
            'recentActivities'
        ));
    }

    /**
     * الحصول على آخر الحركات (Timeline)
     */
    protected function getRecentActivities(Employee $employee)
    {
        $activities = collect();

        // علاوات
        $allowances = AllowanceHistory::where('employee_id', $employee->id)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'allowance',
                    'icon' => 'arrow-up',
                    'color' => 'blue',
                    'title' => 'علاوة سنوية',
                    'description' => "من المرحلة {$item->from_career_stage} إلى المرحلة {$item->to_career_stage}",
                    'date' => $item->allowance_date,
                    'details' => [
                        'الراتب القديم' => number_format($item->old_salary),
                        'الراتب الجديد' => number_format($item->new_salary),
                    ],
                ];
            });

        // ترفيعات
        $promotions = PromotionHistory::where('employee_id', $employee->id)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'promotion',
                    'icon' => 'trending-up',
                    'color' => 'green',
                    'title' => 'ترفيع',
                    'description' => "من الدرجة {$item->from_job_grade} إلى الدرجة {$item->to_job_grade}",
                    'date' => $item->promotion_date,
                    'details' => [
                        'رقم الأمر' => $item->order_number ?? 'لا يوجد',
                        'الراتب الجديد' => number_format($item->new_salary),
                    ],
                ];
            });

        // كتب شكر فردية
        $appreciationLetters = AppreciationLetter::where('type', 'individual')
            ->whereHas('employees', function ($query) use ($employee) {
                $query->where('employee_id', $employee->id);
            })
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'appreciation',
                    'icon' => 'star',
                    'color' => 'yellow',
                    'title' => 'كتاب شكر',
                    'description' => $item->title,
                    'date' => $item->letter_date,
                    'details' => [
                        'رقم الكتاب' => $item->letter_number,
                        'السنة' => $item->year,
                    ],
                ];
            });

        // عقوبات
        $penalties = EmployeePenalty::with('penaltyType')
            ->where('employee_id', $employee->id)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'penalty',
                    'icon' => 'alert-circle',
                    'color' => 'red',
                    'title' => $item->is_cancelled ? 'عقوبة (ملغاة)' : 'عقوبة',
                    'description' => $item->penaltyType?->name ?? 'عقوبة',
                    'date' => $item->penalty_date,
                    'details' => [
                        'التأخير' => "{$item->delay_months} شهر",
                        'الحالة' => $item->is_cancelled ? 'ملغاة' : 'نافذة',
                    ],
                ];
            });

        $leaves = \App\Models\HR\EmployeeLeave::with('leaveType')
            ->where('employee_id', $employee->id)
            ->get()
            ->map(function ($leave) {

                $start = $leave->start_date ? $leave->start_date->format('Y-m-d') : 'غير محدد';
                $end   = $leave->end_date ? $leave->end_date->format('Y-m-d') : 'غير محدد';

                return [
                    'type' => 'leave',
                    'icon' => 'calendar',
                    'color' => 'purple',
                    'title' => 'إجازة',
                    'description' => ($leave->leaveType?->name ?? 'إجازة') .
                        " لمدة " . ($leave->days ?? 0) . " يوم",

                    'date' => $leave->start_date ?? $leave->end_date ?? now(), // حتى لا يكسر الـ sort

                    'details' => [
                        'من' => $start,
                        'إلى' => $end,
                        'المدة' => ($leave->days ?? 0) . " يوم",
                    ],
                ];
            });


        // دمج وترتيب حسب التاريخ
        return $activities
            ->merge($allowances)
            ->merge($promotions)
            ->merge($appreciationLetters)
            ->merge($penalties)
            ->merge($leaves)
            ->sortByDesc('date')
            ->take(20);
    }

    /**
     * طباعة تقرير الموظف
     */
    public function print($employeeId)
    {
        $employee = Employee::with([
            'get_job_title',
            'get_job_grade',
            'get_career_stage',
            'get_facility',
            'get_academic_achievement',
        ])->findOrFail($employeeId);

        $allowanceDetails = $this->allowanceService->getAllowanceCalculationDetails($employee);
        $promotionDetails = $this->promotionService->getPromotionCalculationDetails($employee);

        $allowanceHistory = AllowanceHistory::where('employee_id', $employee->id)
            ->orderBy('allowance_date', 'desc')
            ->get();

        $promotionHistory = PromotionHistory::where('employee_id', $employee->id)
            ->orderBy('promotion_date', 'desc')
            ->get();

        $appreciationLetters = $this->appreciationService->getEmployeeAppreciationLetters($employee);
        $penalties = $this->penaltyService->getEmployeePenalties($employee);

        return view('hr.employee_search.print', compact(
            'employee',
            'allowanceDetails',
            'promotionDetails',
            'allowanceHistory',
            'promotionHistory',
            'appreciationLetters',
            'penalties'
        ));
    }

    /**
     * تصدير بيانات الموظف (JSON)
     */
    public function export($employeeId)
    {
        $employee = Employee::with([
            'get_job_title',
            'get_job_grade',
            'get_career_stage',
            'get_facility',
        ])->findOrFail($employeeId);

        $data = [
            'employee' => [
                'id' => $employee->id,
                'full_name' => $employee->full_name,
                'job_number' => $employee->job_number,
                'job_title' => $employee->get_job_title?->job_title,
                'job_grade' => $employee->get_job_grade?->job_grade,
                'career_stage' => $employee->get_career_stage?->career_stage,
                'facility' => $employee->get_facility?->facility_name,
            ],
            'allowance_details' => $this->allowanceService->getAllowanceCalculationDetails($employee),
            'promotion_details' => $this->promotionService->getPromotionCalculationDetails($employee),
            'allowance_history' => AllowanceHistory::where('employee_id', $employee->id)->get(),
            'promotion_history' => PromotionHistory::where('employee_id', $employee->id)->get(),
            'appreciation_letters' => $this->appreciationService->getEmployeeAppreciationLetters($employee),
            'penalties' => $this->penaltyService->getEmployeePenalties($employee),
        ];

        return response()->json($data);
    }
}
