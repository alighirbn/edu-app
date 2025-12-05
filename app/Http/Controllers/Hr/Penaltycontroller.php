<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use App\Models\HR\EmployeePenalty;
use App\Models\HR\PenaltyType;
use App\Services\EmployeeCalculation\PenaltyService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PenaltyController extends Controller
{
    protected PenaltyService $service;

    public function __construct()
    {
        $this->service = new PenaltyService();
    }

    /**
     * عرض قائمة العقوبات
     */
    public function index(Request $request)
    {
        $query = EmployeePenalty::with(['employee', 'penaltyType']);

        // فلترة حسب الموظف
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        // فلترة حسب الحالة
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // ✅ فلترة النافذة فقط
        if ($request->boolean('active_only')) {
            $query->active();
        }

        $penalties = $query->orderBy('penalty_date', 'desc')->paginate(20);
        $employees = Employee::select('id', 'full_name', 'job_number')->get();

        return view('hr.penalties.index', compact('penalties', 'employees'));
    }

    /**
     * عرض صفحة إضافة عقوبة
     */
    public function create(Request $request)
    {
        $employeeId = $request->get('employee_id');
        $employee = $employeeId ? Employee::find($employeeId) : null;

        $employees = Employee::select('id', 'full_name', 'job_number')->get();

        // ✅ أنواع العقوبات النشطة فقط
        $penaltyTypes = PenaltyType::active()->orderBy('severity_level')->get();

        return view('hr.penalties.create', compact('employees', 'penaltyTypes', 'employee'));
    }

    /**
     * حفظ عقوبة جديدة
     */
    public function store(Request $request)
    {
        // ✅ Validation محسّن
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'penalty_type_id' => 'required|exists:penalty_types,id',
            'penalty_date' => 'required|date',
            'penalty_order_number' => 'required|string|max:100', // ✅ إلزامي
            'penalty_order_date' => 'nullable|date',

            // ✅ معاملات خاصة
            'salary_cut_days' => 'nullable|integer|min:1|max:10',
            'salary_reduction_percentage' => 'nullable|numeric|min:0|max:10',
            'salary_reduction_months' => 'nullable|integer|min:6|max:24',

            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
            'penalty_reason' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        try {
            $employee = Employee::findOrFail($request->employee_id);

            // ✅ تجهيز المعاملات
            $params = [
                'penalty_order_date' => $request->penalty_order_date ?
                    Carbon::parse($request->penalty_order_date) : null,
                'start_date' => $request->start_date ?
                    Carbon::parse($request->start_date) : null,
                'end_date' => $request->end_date ?
                    Carbon::parse($request->end_date) : null,
                'penalty_reason' => $request->penalty_reason,
                'notes' => $request->notes,
            ];

            // ✅ إضافة المعاملات الخاصة
            if ($request->filled('salary_cut_days')) {
                $params['salary_cut_days'] = $request->salary_cut_days;
            }

            if ($request->filled('salary_reduction_percentage')) {
                $params['salary_reduction_percentage'] = $request->salary_reduction_percentage;
                $params['salary_reduction_months'] = $request->salary_reduction_months;
            }

            // ✅ إضافة العقوبة باستخدام Service المحدّث
            $penalty = $this->service->addPenalty(
                employee: $employee,
                penaltyTypeId: $request->penalty_type_id,
                penaltyDate: Carbon::parse($request->penalty_date),
                orderNumber: $request->penalty_order_number,
                params: $params
            );

            return redirect()->route('hr.penalties.index')
                ->with('success', 'تم إضافة العقوبة بنجاح وإعادة حساب تواريخ الاستحقاق');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withErrors(['error' => $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * عرض تفاصيل عقوبة
     */
    public function show($id)
    {
        $penalty = EmployeePenalty::with(['employee', 'penaltyType'])->findOrFail($id);

        // ✅ حساب معلومات إضافية
        $canBeCancelledByAppreciation = $penalty->canBeCancelledByAppreciation();
        $appreciationsRequired = $penalty->getAppreciationsRequiredToCancel();

        return view('hr.penalties.show', compact(
            'penalty',
            'canBeCancelledByAppreciation',
            'appreciationsRequired'
        ));
    }

    /**
     * ✅ صفحة إلغاء عقوبة (عادي)
     */
    public function cancelForm($id)
    {
        $penalty = EmployeePenalty::with(['employee', 'penaltyType'])->findOrFail($id);

        // ✅ التحقق من الحالة
        if ($penalty->isCancelled()) {
            return redirect()->route('hr.penalties.show', $id)
                ->with('error', 'هذه العقوبة ملغاة بالفعل');
        }

        if (!$penalty->isActive()) {
            return redirect()->route('hr.penalties.show', $id)
                ->with('error', 'لا يمكن إلغاء عقوبة منتهية');
        }

        return view('hr.penalties.cancel', compact('penalty'));
    }

    /**
     * إلغاء عقوبة (عادي)
     */
    public function cancel(Request $request, $id)
    {
        $validated = $request->validate([
            'cancellation_order_number' => 'required|string|max:100',
            'cancellation_date' => 'nullable|date',
            'cancellation_reason' => 'required|in:administrative,judicial,other',
        ]);

        try {
            // ✅ إلغاء العقوبة
            $this->service->cancelPenalty(
                penaltyId: $id,
                cancellationOrderNumber: $request->cancellation_order_number,
                cancellationDate: $request->cancellation_date ?
                    Carbon::parse($request->cancellation_date) : null,
                reason: $request->cancellation_reason
            );

            return redirect()->route('hr.penalties.index')
                ->with('success', 'تم إلغاء العقوبة بنجاح وإعادة حساب تواريخ الاستحقاق');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withErrors(['error' => $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * ✅ صفحة إلغاء عقوبة بالشكر (جديد - مع اختيار الكتب)
     */
    public function cancelByAppreciationForm($id)
    {
        $penalty = EmployeePenalty::with(['employee', 'penaltyType'])->findOrFail($id);

        // التحقق من الحالة
        if ($penalty->isCancelled()) {
            return redirect()->route('hr.penalties.show', $id)
                ->with('error', 'هذه العقوبة ملغاة بالفعل');
        }

        if (!$penalty->isActive()) {
            return redirect()->route('hr.penalties.show', $id)
                ->with('error', 'لا يمكن إلغاء عقوبة منتهية');
        }

        // ✅ التحقق من إمكانية الإلغاء بالشكر
        if (!$penalty->canBeCancelledByAppreciation()) {
            return redirect()->route('hr.penalties.show', $id)
                ->with('error', 'هذا النوع من العقوبات لا يمكن إلغاؤه بالشكر حسب القانون (المادة 21)');
        }

        // ✅ الحصول على كتب الشكر المتاحة
        $appreciationInfo = $this->service->getAvailableAppreciationsForCancellation($id);

        return view('hr.penalties.cancel_by_appreciation', compact('penalty', 'appreciationInfo'));
    }

    /**
     * ✅ إلغاء عقوبة بالشكر (المادة 21) - مع الكتب المحددة
     */
    public function cancelByAppreciation(Request $request, $id)
    {
        $validated = $request->validate([
            'letter_ids' => 'required|array|min:1',
            'letter_ids.*' => 'exists:appreciation_letters,id',
            'cancellation_order_number' => 'required|string|max:100',
        ]);

        try {
            $this->service->cancelPenaltyByAppreciation(
                penaltyId: $id,
                letterIds: $request->letter_ids,
                orderNumber: $request->cancellation_order_number
            );

            return redirect()->route('hr.penalties.index')
                ->with('success', 'تم إلغاء العقوبة بالشكر بنجاح (المادة 21 ثانياً)');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withErrors(['error' => $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * حذف عقوبة
     */
    public function destroy($id)
    {
        $penalty = EmployeePenalty::findOrFail($id);
        $employeeId = $penalty->employee_id;
        $penalty->delete();

        // ✅ إعادة حساب
        $recalculationService = new \App\Services\EmployeeCalculation\EmployeeRecalculationService();
        $recalculationService->recalculateSingleEmployee($employeeId);

        return redirect()->route('hr.penalties.index')
            ->with('success', 'تم حذف العقوبة بنجاح وإعادة حساب تواريخ الاستحقاق');
    }

    /**
     * عرض عقوبات موظف محدد
     */
    public function employeePenalties($employeeId, Request $request)
    {
        $employee = Employee::findOrFail($employeeId);

        $activeOnly = $request->boolean('active_only', false);
        $penalties = $this->service->getEmployeePenalties($employee, $activeOnly);
        $statistics = $this->service->getPenaltyStatistics($employee);

        return view('hr.penalties.employee_penalties', compact(
            'employee',
            'penalties',
            'statistics',
            'activeOnly'
        ));
    }

    /**
     * ✅ الحصول على معلومات نوع العقوبة (AJAX)
     */
    public function getPenaltyTypeInfo($id)
    {
        $penaltyType = PenaltyType::findOrFail($id);

        return response()->json([
            'id' => $penaltyType->id,
            'name' => $penaltyType->penalty_name,
            'code' => $penaltyType->penalty_code,
            'base_delay_months' => $penaltyType->base_delay_months,
            'requires_custom_calculation' => $penaltyType->requires_custom_calculation,
            'can_be_cancelled_by_appreciation' => $penaltyType->can_be_cancelled_by_appreciation,
            'appreciations_required_to_cancel' => $penaltyType->appreciations_required_to_cancel,
            'legal_description' => $penaltyType->legal_description,
        ]);
    }
}
