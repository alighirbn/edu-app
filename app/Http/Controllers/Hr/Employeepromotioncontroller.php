<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use App\Models\HR\AllowanceHistory;
use App\Models\HR\PromotionHistory;
use App\Services\EmployeeCalculation\AllowanceCalculationService;
use App\Services\EmployeeCalculation\PromotionCalculationService;
use App\Services\EmployeeCalculation\EmployeeRecalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EmployeePromotionController extends Controller
{
    protected AllowanceCalculationService $allowanceService;
    protected PromotionCalculationService $promotionService;
    protected EmployeeRecalculationService $recalculationService;

    public function __construct()
    {
        $this->allowanceService = new AllowanceCalculationService();
        $this->promotionService = new PromotionCalculationService();
        $this->recalculationService = new EmployeeRecalculationService();
    }

    /**
     * Dashboard الرئيسي
     */
    public function dashboard()
    {
        // تقرير المستحقين
        $report = $this->recalculationService->getEligibilityReport();

        // إحصائيات عامة
        $stats = [
            'total_employees' => Employee::count(),
            'total_allowances' => AllowanceHistory::count(),
            'total_promotions' => PromotionHistory::count(),
            'allowances_this_month' => AllowanceHistory::whereMonth('allowance_date', now()->month)
                ->whereYear('allowance_date', now()->year)
                ->count(),
            'promotions_this_month' => PromotionHistory::whereMonth('promotion_date', now()->month)
                ->whereYear('promotion_date', now()->year)
                ->count(),
        ];

        // آخر العلاوات
        $recentAllowances = AllowanceHistory::with('employee')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // آخر الترفيعات
        $recentPromotions = PromotionHistory::with('employee')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('hr.promotions.dashboard', compact(
            'report',
            'stats',
            'recentAllowances',
            'recentPromotions'
        ));
    }

    /**
     * ✅ صفحة تفاصيل استحقاق موظف - محدّثة
     */
    public function employeeEligibility($employeeId)
    {
        $employee = Employee::with([
            'get_job_grade',
            'get_career_stage',
            'get_academic_achievement'
        ])->findOrFail($employeeId);

        // ✅ استخدام الـ Methods الجديدة للحصول على التفاصيل
        $allowanceDetails = $this->allowanceService->getAllowanceCalculationDetails($employee);
        $promotionDetails = $this->promotionService->getPromotionCalculationDetails($employee);

        // حساب الأهلية البسيطة
        $eligibility = [
            'eligible_for_allowance' => $this->allowanceService->isEligibleForAllowance($employee),
            'eligible_for_promotion' => $this->promotionService->isEligibleForPromotion($employee),
            'allowance_details' => $allowanceDetails,
            'promotion_details' => $promotionDetails,
        ];

        // سجل العلاوات
        $allowanceHistory = AllowanceHistory::where('employee_id', $employeeId)
            ->orderBy('allowance_date', 'desc')
            ->get();

        // سجل الترفيعات
        $promotionHistory = PromotionHistory::where('employee_id', $employeeId)
            ->orderBy('promotion_date', 'desc')
            ->get();

        return view('hr.promotions.employee_eligibility', compact(
            'employee',
            'eligibility',
            'allowanceHistory',
            'promotionHistory'
        ));
    }

    /**
     * نموذج منح علاوة
     */
    public function showAllowanceForm($employeeId)
    {
        $employee = Employee::with(['get_job_grade', 'get_career_stage'])->findOrFail($employeeId);

        $isEligible = $this->allowanceService->isEligibleForAllowance($employee);

        // ✅ إضافة التفاصيل للعرض
        $details = $this->allowanceService->getAllowanceCalculationDetails($employee);

        return view('hr.promotions.allowance_form', compact('employee', 'isEligible', 'details'));
    }

    /**
     * منح علاوة - التنفيذ الفعلي
     */
    public function grantAllowance(Request $request, $employeeId)
    {
        try {
            $employee = Employee::findOrFail($employeeId);

            // التحقق من الأهلية
            if (!$this->allowanceService->isEligibleForAllowance($employee)) {
                return redirect()
                    ->back()
                    ->with('error', 'الموظف غير مستحق للعلاوة حالياً');
            }

            // تنفيذ العلاوة
            $result = $this->allowanceService->executeAllowance($employee);

            if ($result['success']) {
                // التحقق من أن السجل تم حفظه فعلاً
                $savedRecord = AllowanceHistory::where('employee_id', $employeeId)
                    ->orderBy('created_at', 'desc')
                    ->first();

                if (!$savedRecord) {
                    Log::error("CRITICAL: AllowanceHistory not saved for employee {$employeeId}");

                    return redirect()
                        ->back()
                        ->with('error', 'خطأ: تم تحديث بيانات الموظف لكن لم يتم حفظ السجل في allowance_history');
                }

                Log::info("Allowance granted successfully for employee {$employeeId}", [
                    'history_id' => $savedRecord->id,
                    'from_stage' => $result['old_stage'],
                    'to_stage' => $result['new_stage'],
                ]);

                return redirect()
                    ->route('hr.promotions.employee.eligibility', $employeeId)
                    ->with('success', "تم منح العلاوة بنجاح من المرحلة {$result['old_stage']} إلى {$result['new_stage']}");
            } else {
                return redirect()
                    ->back()
                    ->with('error', $result['message']);
            }
        } catch (\Exception $e) {
            Log::error('خطأ في منح العلاوة: ' . $e->getMessage(), [
                'employee_id' => $employeeId,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()
                ->back()
                ->with('error', 'حدث خطأ: ' . $e->getMessage());
        }
    }

    /**
     * نموذج ترفيع
     */
    public function showPromotionForm($employeeId)
    {
        $employee = Employee::with(['get_job_grade', 'get_career_stage'])->findOrFail($employeeId);

        $isEligible = $this->promotionService->isEligibleForPromotion($employee);

        // ✅ إضافة التفاصيل للعرض
        $details = $this->promotionService->getPromotionCalculationDetails($employee);

        return view('hr.promotions.promotion_form', compact('employee', 'isEligible', 'details'));
    }

    /**
     * ترفيع موظف - التنفيذ الفعلي
     */
    public function promoteEmployee(Request $request, $employeeId)
    {
        try {
            $employee = Employee::findOrFail($employeeId);

            $validated = $request->validate([
                'order_number' => 'nullable|string|max:255',
                'order_date' => 'nullable|date',
            ]);

            $orderNumber = $validated['order_number'] ?? null;
            $orderDate = isset($validated['order_date']) ? \Carbon\Carbon::parse($validated['order_date']) : null;

            // التحقق من الأهلية
            if (!$this->promotionService->isEligibleForPromotion($employee)) {
                return redirect()
                    ->back()
                    ->with('error', 'الموظف غير مستحق للترفيع حالياً');
            }

            // تنفيذ الترفيع
            $result = $this->promotionService->executePromotion($employee, $orderNumber, $orderDate);

            if ($result['success']) {
                // التحقق من أن السجل تم حفظه فعلاً
                $savedRecord = PromotionHistory::where('employee_id', $employeeId)
                    ->orderBy('created_at', 'desc')
                    ->first();

                if (!$savedRecord) {
                    Log::error("CRITICAL: PromotionHistory not saved for employee {$employeeId}");

                    return redirect()
                        ->back()
                        ->with('error', 'خطأ: تم تحديث بيانات الموظف لكن لم يتم حفظ السجل في promotion_history');
                }

                Log::info("Promotion executed successfully for employee {$employeeId}", [
                    'history_id' => $savedRecord->id,
                    'from_grade' => $result['old_grade'],
                    'to_grade' => $result['new_grade'],
                ]);

                return redirect()
                    ->route('hr.promotions.employee.eligibility', $employeeId)
                    ->with('success', "تم الترفيع بنجاح من الدرجة {$result['old_grade']} إلى {$result['new_grade']}");
            } else {
                return redirect()
                    ->back()
                    ->with('error', $result['message']);
            }
        } catch (\Exception $e) {
            Log::error('خطأ في الترفيع: ' . $e->getMessage(), [
                'employee_id' => $employeeId,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()
                ->back()
                ->with('error', 'حدث خطأ: ' . $e->getMessage());
        }
    }

    /**
     * معالجة جماعية للعلاوات المستحقة
     */
    public function processEligibleAllowances()
    {
        try {
            $results = $this->recalculationService->processAutomaticPromotionsAndAllowances();

            return redirect()
                ->back()
                ->with('success', "تمت معالجة {$results['allowances']['processed']} علاوة");
        } catch (\Exception $e) {
            Log::error('خطأ في المعالجة الجماعية للعلاوات: ' . $e->getMessage());

            return redirect()
                ->back()
                ->with('error', 'حدث خطأ في المعالجة');
        }
    }

    /**
     * معالجة جماعية للترفيعات المستحقة
     */
    public function processEligiblePromotions()
    {
        try {
            $results = $this->recalculationService->processAutomaticPromotionsAndAllowances();

            return redirect()
                ->back()
                ->with('success', "تمت معالجة {$results['promotions']['processed']} ترفيع");
        } catch (\Exception $e) {
            Log::error('خطأ في المعالجة الجماعية للترفيعات: ' . $e->getMessage());

            return redirect()
                ->back()
                ->with('error', 'حدث خطأ في المعالجة');
        }
    }

    public function processEligibleForm()
    {
        $report = $this->recalculationService->getEligibilityReport();

        return view('hr.promotions.process_eligible_form', compact('report'));
    }

    public function processEligible(Request $request)
    {
        try {
            $results = $this->recalculationService->processAutomaticPromotionsAndAllowances();

            return redirect()
                ->back()
                ->with(
                    'success',
                    "تمت معالجة {$results['allowances']['processed']} علاوة و {$results['promotions']['processed']} ترفيع"
                );
        } catch (\Exception $e) {
            Log::error('خطأ في المعالجة الجماعية: ' . $e->getMessage());

            return redirect()
                ->back()
                ->with('error', 'حدث خطأ في المعالجة');
        }
    }

    /**
     * إعادة حساب موظف واحد
     */
    public function recalculateEmployee($employeeId)
    {
        try {
            $result = $this->recalculationService->recalculateSingleEmployee($employeeId);

            if ($result['success']) {
                return redirect()
                    ->back()
                    ->with('success', 'تمت إعادة الحساب بنجاح');
            } else {
                return redirect()
                    ->back()
                    ->with('error', $result['message']);
            }
        } catch (\Exception $e) {
            Log::error('خطأ في إعادة الحساب: ' . $e->getMessage());

            return redirect()
                ->back()
                ->with('error', 'حدث خطأ في إعادة الحساب');
        }
    }

    /**
     * نموذج إعادة حساب جميع الموظفين
     */
    public function recalculateAllForm()
    {
        $report = $this->recalculationService->getEligibilityReport();

        $stats = [
            'total_employees' => Employee::count(),
            'with_next_allowance_date' => Employee::whereNotNull('next_allowance_date')->count(),
            'with_next_promotion_date' => Employee::whereNotNull('next_promotion_date')->count(),
        ];

        // 👈 هذا المطلوب
        $totalEmployees = $stats['total_employees'];

        return view('hr.promotions.recalculate_all_form', compact(
            'report',
            'stats',
            'totalEmployees'
        ));
    }


    /**
     * إعادة حساب جميع الموظفين (مباشرة أو بالخلفية حسب config('hr.use_queue'))
     */
    public function recalculateAll()
    {
        try {
            // ✅ نفس مسار إعادة الحساب الجماعية (دفعات + RecalculationLock + صفحة المراقبة)
            $result = $this->recalculationService->dispatchRecalculationJobs(null, 'manual');

            if (!$result['success']) {
                return redirect()
                    ->back()
                    ->with('error', $result['message']);
            }

            return redirect()
                ->back()
                ->with('success', $result['message']);
        } catch (\Exception $e) {
            Log::error('خطأ في إعادة حساب الكل: ' . $e->getMessage());

            return redirect()
                ->back()
                ->with('error', 'حدث خطأ');
        }
    }


    /**
     * ✅ عرض المستحقين للعلاوة - محدّث بطريقة فعّالة
     */
    public function eligibleForAllowance()
    {
        // ✅ استخدام التواريخ المحفوظة في قاعدة البيانات (أسرع بكثير!)
        $eligible = Employee::query()
            ->with(['get_job_grade', 'get_career_stage'])
            ->whereNotNull('next_allowance_date')
            ->whereDate('next_allowance_date', '<=', now())
            ->where('career_stage_id', '<', 11)
            ->orderBy('next_allowance_date', 'asc')
            ->paginate(50);

        return view('hr.promotions.eligible_for_allowance', [
            'employees' => $eligible
        ]);
    }

    /**
     * ✅ عرض المستحقين للترفيع - جديد
     */
    public function eligibleForPromotion()
    {
        // ✅ استخدام التواريخ المحفوظة في قاعدة البيانات
        $eligible = Employee::query()
            ->with(['get_job_grade', 'get_career_stage'])
            ->whereNotNull('next_promotion_date')
            ->whereDate('next_promotion_date', '<=', now())
            ->where('job_grade_id', '>', 1)
            ->orderBy('next_promotion_date', 'asc')
            ->paginate(50);

        return view('hr.promotions.eligible_for_promotion', [
            'employees' => $eligible
        ]);
    }

    /**
     * ✅ عرض تفاصيل حساب العلاوة/الترفيع - جديد
     */
    public function calculationDetails($employeeId)
    {
        $employee = Employee::with([
            'get_job_grade',
            'get_career_stage',
            'get_academic_achievement'
        ])->findOrFail($employeeId);

        $allowanceDetails = $this->allowanceService->getAllowanceCalculationDetails($employee);
        $promotionDetails = $this->promotionService->getPromotionCalculationDetails($employee);

        return view('hr.promotions.calculation_details', compact(
            'employee',
            'allowanceDetails',
            'promotionDetails'
        ));
    }
}
