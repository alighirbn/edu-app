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
use App\Services\EmployeeCalculation\AccelerationService;
use Illuminate\Http\Request;

class EmployeeSearchAndDetailsController extends Controller
{
    protected $allowanceService;
    protected $promotionService;
    protected $appreciationService;
    protected $penaltyService;
    protected $accelerationService;

    public function __construct()
    {
        $this->allowanceService = new AllowanceCalculationService();
        $this->promotionService = new PromotionCalculationService();
        $this->appreciationService = new AppreciationService();
        $this->penaltyService = new PenaltyService();
        $this->accelerationService = new AccelerationService();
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
                    'text' => "{$employee->full_name} - {$employee->job_number}", // ✅ للـ Select2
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

        // ✅ إضافة معلومات الدورة التدريبية للترفيع
        if (!isset($promotionDetails['has_missing_data']) || !$promotionDetails['has_missing_data']) {
            // التحقق من إكمال الدورة التدريبية
            $hasTraining = $this->promotionService->hasCompletedTrainingInCurrentGrade($employee);

            // تحديد حالة الدورة والنص التوضيحي
            if (in_array($employee->academic_achievement_id, [9, 10])) {
                $trainingStatus = 'exempt'; // معفى
                $trainingStatusText = 'معفى (حامل شهادة عليا)';
            } elseif ($hasTraining) {
                $trainingStatus = 'completed'; // مكتمل
                $trainingStatusText = 'أكمل الدورات المطلوبة';
            } else {
                $trainingStatus = 'missing'; // ناقص
                $trainingStatusText = 'يفتقد للدورات التدريبية';
            }

            $promotionDetails['has_training_requirement'] = $hasTraining;
            $promotionDetails['training_status'] = $trainingStatus;
            $promotionDetails['training_status_text'] = $trainingStatusText;
        }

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

        // ✅ حساب القدم المتاح ديناميكياً بدلاً من الاعتماد على القيمة المخزنة
        $totalAvailableMonths = $this->appreciationService->getTotalAdvancementMonths($employee, 'allowance');

        $appreciationStats = [
            'total_count' => count($appreciationLetters),
            'this_year' => count($this->appreciationService->getEmployeeAppreciationLetters($employee, now()->year)),
            'total_months' => $totalAvailableMonths,
        ];

        // ✅ العقوبات (محدّث)
        $penalties = $this->penaltyService->getEmployeePenalties($employee, true); // النافذة فقط
        $penaltyStats = $this->penaltyService->getPenaltyStatistics($employee);

        // ✅ الإجازات (محدّث - دعم الانفكاك)
        $leaves = EmployeeLeave::with('leaveType')
            ->where('employee_id', $employee->id)
            ->orderBy('start_date', 'desc')
            ->get();

        $leaveStats = [
            'total_leaves' => $leaves->count(),
            'active_leaves' => $leaves->where('status', 'active')->count(),
            'completed_leaves' => $leaves->where('status', 'completed')->count(),
            'cancelled_leaves' => $leaves->where('status', 'cancelled')->count(),
            // ✅ إحصائيات الانفكاك
            'pending_release' => $leaves->where('status', 'active')->whereNull('release_date')->count(),
            'released_not_returned' => $leaves->where('status', 'active')
                ->whereNotNull('release_date')
                ->whereNull('return_date')
                ->count(),
        ];

        // آخر الحركات (مدمجة)
        $recentActivities = $this->getRecentActivities($employee);
        // 🔍 حساب الإجازات حسب النوع باستخدام الاسم فقط
        $annualLeaves = $leaves->filter(function ($leave) {
            return str_contains($leave->leaveType?->name ?? '', 'سنوية')
                || str_contains($leave->leaveType?->name ?? '', 'اعتيادية');
        })->count();

        $sickLeaves = $leaves->filter(function ($leave) {
            return str_contains($leave->leaveType?->name ?? '', 'مرضية');
        })->count();

        // 📊 إحصائيات الإجازات النهائية
        $leaveStats = [
            'total_leaves' => $leaves->count(),
            'annual_leaves' => $annualLeaves,
            'sick_leaves' => $sickLeaves,

            'active_leaves' => $leaves->where('status', 'active')->count(),
            'completed_leaves' => $leaves->where('status', 'completed')->count(),
            'cancelled_leaves' => $leaves->where('status', 'cancelled')->count(),

            // 🚦 الانفكاك
            'pending_release' => $leaves->where('status', 'active')->whereNull('release_date')->count(),
            'released_not_returned' => $leaves->where('status', 'active')
                ->whereNotNull('release_date')
                ->whereNull('return_date')
                ->count(),
        ];

        // ✅ معلومات التسريع النشط
        $accelerationInfo = $this->accelerationService->getActiveAccelerationDetails($employee);
        $hasActiveAcceleration = $this->accelerationService->hasActiveAcceleration($employee);

        // ✅ جلب جميع مراحل التسريع للموظف
        $accelerationSteps = $this->accelerationService->getEmployeeAccelerationStatus($employee->id);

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
            'recentActivities',
            'accelerationInfo',
            'hasActiveAcceleration',
            'accelerationSteps'
        ));
    }

    /**
     * ✅ الحصول على آخر الحركات (Timeline) - محدّث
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

        // ✅ عقوبات (محدّث)
        $penalties = EmployeePenalty::with('penaltyType')
            ->where('employee_id', $employee->id)
            ->get()
            ->map(function ($item) {
                // ✅ استخدام status بدلاً من is_cancelled
                $statusText = match ($item->status) {
                    'active' => 'نافذة',
                    'expired' => 'منتهية',
                    'cancelled' => 'ملغاة',
                    default => 'غير معروف'
                };

                $statusColor = match ($item->status) {
                    'active' => 'red',
                    'expired' => 'yellow',
                    'cancelled' => 'gray',
                    default => 'gray'
                };

                return [
                    'type' => 'penalty',
                    'icon' => 'alert-circle',
                    'color' => $statusColor,
                    'title' => $item->status === 'cancelled' ? 'عقوبة (ملغاة)' : 'عقوبة',
                    'description' => $item->penaltyType?->penalty_name ?? 'عقوبة',
                    'date' => $item->penalty_date,
                    'details' => [
                        'التأخير' => "{$item->calculated_delay_months} شهر", // ✅ calculated_delay_months
                        'الحالة' => $statusText,
                    ],
                ];
            });

        // ✅ إجازات (محدّث - دعم الانفكاك)
        $leaves = EmployeeLeave::with('leaveType')
            ->where('employee_id', $employee->id)
            ->get()
            ->map(function ($leave) {
                $start = $leave->start_date ? $leave->start_date->format('Y-m-d') : 'غير محدد';
                $end = $leave->end_date ? $leave->end_date->format('Y-m-d') : 'غير محدد';

                // ✅ تحديد الوصف حسب حالة الانفكاك
                $description = $leave->leaveType?->name ?? 'إجازة';

                if ($leave->hasReleaseOrder()) {
                    $duration = $leave->getDurationInDays();
                    $description .= " ({$duration} يوم)";
                } else {
                    $description .= " (في انتظار الانفكاك)";
                }

                // ✅ تحديد اللون حسب الحالة
                $color = match ($leave->status) {
                    'active' => $leave->release_date ? 'purple' : 'orange',
                    'completed' => 'green',
                    'cancelled' => 'gray',
                    default => 'purple'
                };

                return [
                    'type' => 'leave',
                    'icon' => 'calendar',
                    'color' => $color,
                    'title' => 'إجازة',
                    'description' => $description,
                    'date' => $leave->start_date ?? $leave->end_date ?? now(),
                    'details' => [
                        'من' => $start,
                        'إلى' => $end,
                        'الانفكاك' => $leave->release_date ?
                            $leave->release_date->format('Y-m-d') : 'لم يصدر',
                        'المباشرة' => $leave->return_date ?
                            $leave->return_date->format('Y-m-d') : 'لم تتم',
                    ],
                ];
            });

        // ✅ مراحل التسريع
        $accelerations = \App\Models\HR\AcademicPlacementAcceleration::with([
                'fromJobGrade',
                'toJobGrade',
                'fromCareerStage',
                'toCareerStage'
            ])
            ->where('employee_id', $employee->id)
            ->get()
            ->map(function ($acceleration) {
                $statusText = match ($acceleration->status) {
                    'executed' => 'تم التنفيذ',
                    'eligible' => 'مستحق',
                    'pending' => 'قيد الانتظار',
                    'cancelled' => 'ملغي',
                    default => 'غير معروف'
                };

                $statusColor = match ($acceleration->status) {
                    'executed' => 'green',
                    'eligible' => 'blue',
                    'pending' => 'orange',
                    'cancelled' => 'gray',
                    default => 'gray'
                };

                return [
                    'type' => 'acceleration',
                    'icon' => 'zap',
                    'color' => $statusColor,
                    'title' => 'تسريع - الخطوة ' . $acceleration->acceleration_step,
                    'description' => "من الدرجة {$acceleration->from_job_grade} إلى الدرجة {$acceleration->to_job_grade}",
                    'date' => $acceleration->eligibility_date,
                    'details' => [
                        'الحالة' => $statusText,
                        'الدورة التدريبية' => $acceleration->training_course_completed ? '✓ مكتملة' : '✗ غير مكتملة',
                        'الراتب' => number_format($acceleration->to_salary ?? 0),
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
            ->merge($accelerations)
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

        // ✅ الإجازات مع معلومات الانفكاك
        $leaves = EmployeeLeave::with('leaveType')
            ->where('employee_id', $employee->id)
            ->orderBy('start_date', 'desc')
            ->get();

        // ✅ معلومات التسريع
        $accelerationInfo = $this->accelerationService->getActiveAccelerationDetails($employee);
        $hasActiveAcceleration = $this->accelerationService->hasActiveAcceleration($employee);
        $accelerationSteps = $this->accelerationService->getEmployeeAccelerationStatus($employee->id);

        return view('hr.employee_search.print', compact(
            'employee',
            'allowanceDetails',
            'promotionDetails',
            'allowanceHistory',
            'promotionHistory',
            'appreciationLetters',
            'penalties',
            'leaves', // ✅ إضافة الإجازات
            'accelerationInfo',
            'hasActiveAcceleration',
            'accelerationSteps'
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

        // ✅ جلب الإجازات مع معلومات الانفكاك
        $leaves = EmployeeLeave::with('leaveType')
            ->where('employee_id', $employee->id)
            ->get()
            ->map(function ($leave) {
                return [
                    'id' => $leave->id,
                    'leave_type' => $leave->leaveType?->name,
                    'start_date' => $leave->start_date?->format('Y-m-d'),
                    'end_date' => $leave->end_date?->format('Y-m-d'),
                    'release_date' => $leave->release_date?->format('Y-m-d'),
                    'return_date' => $leave->return_date?->format('Y-m-d'),
                    'duration_days' => $leave->hasReleaseOrder() ? $leave->getDurationInDays() : null,
                    'affects_allowance' => $leave->affects_allowance,
                    'status' => $leave->status,
                ];
            });

        // ✅ جلب معلومات التسريع
        $accelerationInfo = $this->accelerationService->getActiveAccelerationDetails($employee);
        $hasActiveAcceleration = $this->accelerationService->hasActiveAcceleration($employee);
        $accelerationSteps = $this->accelerationService->getEmployeeAccelerationStatus($employee->id);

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
            'leaves' => $leaves, // ✅ إضافة الإجازات
            'acceleration_info' => $accelerationInfo, // ✅ إضافة معلومات التسريع النشط
            'has_active_acceleration' => $hasActiveAcceleration, // ✅ إضافة حالة التسريع
            'acceleration_steps' => $accelerationSteps, // ✅ إضافة جميع خطوات التسريع
        ];

        return response()->json($data);
    }

    /**
     * تصدير بيانات الموظف إلى Excel
     */
    public function exportExcel($employeeId)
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
        $allowanceHistory = AllowanceHistory::where('employee_id', $employee->id)->orderBy('allowance_date', 'desc')->get();
        $promotionHistory = PromotionHistory::where('employee_id', $employee->id)->orderBy('promotion_date', 'desc')->get();
        $appreciationLetters = $this->appreciationService->getEmployeeAppreciationLetters($employee);
        $penalties = $this->penaltyService->getEmployeePenalties($employee);
        $leaves = EmployeeLeave::with('leaveType')->where('employee_id', $employee->id)->orderBy('start_date', 'desc')->get();
        $accelerationSteps = $this->accelerationService->getEmployeeAccelerationStatus($employee->id);

        // إنشاء ملف Excel
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // تنسيق العنوان
        $sheet->mergeCells('A1:E1');
        $sheet->setCellValue('A1', 'تقرير موظف - ' . $employee->full_name);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $row = 3;

        // المعلومات الأساسية
        $sheet->setCellValue('A' . $row, 'المعلومات الأساسية');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
        $sheet->setCellValue('A' . $row, 'الاسم الكامل:')->setCellValue('B' . $row, $employee->full_name);
        $row++;
        $sheet->setCellValue('A' . $row, 'الرقم الوظيفي:')->setCellValue('B' . $row, $employee->job_number);
        $row++;
        $sheet->setCellValue('A' . $row, 'الدرجة الحالية:')->setCellValue('B' . $row, $employee->get_job_grade?->job_grade ?? 'غير محدد');
        $row++;
        $sheet->setCellValue('A' . $row, 'المرحلة الحالية:')->setCellValue('B' . $row, $employee->get_career_stage?->career_stage ?? 'غير محدد');
        $row += 2;

        // سجل العلاوات
        if ($allowanceHistory->count() > 0) {
            $sheet->setCellValue('A' . $row, 'سجل العلاوات');
            $sheet->getStyle('A' . $row)->getFont()->setBold(true);
            $row++;
            $sheet->setCellValue('A' . $row, 'التاريخ')
                ->setCellValue('B' . $row, 'من مرحلة')
                ->setCellValue('C' . $row, 'إلى مرحلة')
                ->setCellValue('D' . $row, 'الراتب القديم')
                ->setCellValue('E' . $row, 'الراتب الجديد');
            $sheet->getStyle('A' . $row . ':E' . $row)->getFont()->setBold(true);
            $row++;

            foreach ($allowanceHistory as $record) {
                $sheet->setCellValue('A' . $row, $record->allowance_date)
                    ->setCellValue('B' . $row, $record->from_career_stage)
                    ->setCellValue('C' . $row, $record->to_career_stage)
                    ->setCellValue('D' . $row, number_format($record->old_salary))
                    ->setCellValue('E' . $row, number_format($record->new_salary));
                $row++;
            }
            $row++;
        }

        // سجل الترفيعات
        if ($promotionHistory->count() > 0) {
            $sheet->setCellValue('A' . $row, 'سجل الترفيعات');
            $sheet->getStyle('A' . $row)->getFont()->setBold(true);
            $row++;
            $sheet->setCellValue('A' . $row, 'التاريخ')
                ->setCellValue('B' . $row, 'من درجة')
                ->setCellValue('C' . $row, 'إلى درجة')
                ->setCellValue('D' . $row, 'رقم الأمر')
                ->setCellValue('E' . $row, 'الراتب الجديد');
            $sheet->getStyle('A' . $row . ':E' . $row)->getFont()->setBold(true);
            $row++;

            foreach ($promotionHistory as $record) {
                $sheet->setCellValue('A' . $row, $record->promotion_date)
                    ->setCellValue('B' . $row, $record->from_job_grade)
                    ->setCellValue('C' . $row, $record->to_job_grade)
                    ->setCellValue('D' . $row, $record->order_number ?? '-')
                    ->setCellValue('E' . $row, number_format($record->new_salary));
                $row++;
            }
            $row++;
        }

        // سجل التسريعات
        if (isset($accelerationSteps) && $accelerationSteps['has_acceleration'] && count($accelerationSteps['accelerations']) > 0) {
            $sheet->setCellValue('A' . $row, 'سجل التسريعات (القرار 103)');
            $sheet->getStyle('A' . $row)->getFont()->setBold(true);
            $row++;
            $sheet->setCellValue('A' . $row, 'رقم الخطوة')
                ->setCellValue('B' . $row, 'تاريخ الاستحقاق')
                ->setCellValue('C' . $row, 'من درجة')
                ->setCellValue('D' . $row, 'إلى درجة')
                ->setCellValue('E' . $row, 'الحالة');
            $sheet->getStyle('A' . $row . ':E' . $row)->getFont()->setBold(true);
            $row++;

            foreach ($accelerationSteps['accelerations'] as $record) {
                $statusText = match ($record->status) {
                    'executed' => 'تم التنفيذ',
                    'eligible' => 'مستحق',
                    'pending' => 'قيد الانتظار',
                    'cancelled' => 'ملغي',
                    default => 'غير معروف'
                };

                $sheet->setCellValue('A' . $row, 'الخطوة ' . $record->acceleration_step)
                    ->setCellValue('B' . $row, \Carbon\Carbon::parse($record->eligibility_date)->format('Y-m-d'))
                    ->setCellValue('C' . $row, $record->from_job_grade)
                    ->setCellValue('D' . $row, $record->to_job_grade)
                    ->setCellValue('E' . $row, $statusText);
                $row++;
            }
        }

        // ضبط عرض الأعمدة
        foreach (range('A', 'E') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // تصدير الملف
        $fileName = 'employee_report_' . $employee->job_number . '_' . date('Y-m-d') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    /**
     * تصدير بيانات الموظف إلى PDF
     */
    public function exportPdf($employeeId)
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
        $allowanceHistory = AllowanceHistory::where('employee_id', $employee->id)->orderBy('allowance_date', 'desc')->get();
        $promotionHistory = PromotionHistory::where('employee_id', $employee->id)->orderBy('promotion_date', 'desc')->get();
        $appreciationLetters = $this->appreciationService->getEmployeeAppreciationLetters($employee);
        $penalties = $this->penaltyService->getEmployeePenalties($employee);
        $leaves = EmployeeLeave::with('leaveType')->where('employee_id', $employee->id)->orderBy('start_date', 'desc')->get();
        $accelerationInfo = $this->accelerationService->getActiveAccelerationDetails($employee);
        $hasActiveAcceleration = $this->accelerationService->hasActiveAcceleration($employee);
        $accelerationSteps = $this->accelerationService->getEmployeeAccelerationStatus($employee->id);

        // استخدام نفس view الطباعة
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('hr.employee_search.print', compact(
            'employee',
            'allowanceDetails',
            'promotionDetails',
            'allowanceHistory',
            'promotionHistory',
            'appreciationLetters',
            'penalties',
            'leaves',
            'accelerationInfo',
            'hasActiveAcceleration',
            'accelerationSteps'
        ));

        $fileName = 'employee_report_' . $employee->job_number . '_' . date('Y-m-d') . '.pdf';

        return $pdf->download($fileName);
    }
}
