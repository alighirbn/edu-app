<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use App\Models\HR\EmployeePenalty;
use App\Models\HR\PenaltyType;
use App\Services\EmployeeCalculation\PenaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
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

        if ($request->has('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->boolean('active_only')) {
            $query->where('is_cancelled', false)
                ->where(function ($q) {
                    $q->whereNull('end_date')
                        ->orWhere('end_date', '>=', now());
                });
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
        $penaltyTypes = PenaltyType::all();

        return view('hr.penalties.create', compact('employees', 'penaltyTypes', 'employee'));
    }

    /**
     * حفظ عقوبة جديدة
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:employees,id',
            'penalty_type_id' => 'required|exists:penalty_types,id',
            'penalty_date' => 'required|date',
            'penalty_order_number' => 'nullable|string|max:100',
            'delay_months' => 'nullable|integer|min:0',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $employee = Employee::findOrFail($request->employee_id);

        // ✅ إضافة العقوبة (PenaltyService يقوم بإعادة الحساب تلقائياً)
        $penalty = $this->service->addPenalty(
            $employee,
            $request->penalty_type_id,
            Carbon::parse($request->penalty_date),
            $request->delay_months,
            $request->penalty_order_number,
            $request->start_date ? Carbon::parse($request->start_date) : null,
            $request->end_date ? Carbon::parse($request->end_date) : null,
            $request->notes
        );

        return redirect()->route('hr.penalties.index')
            ->with('success', 'تم إضافة العقوبة بنجاح وإعادة حساب تواريخ الاستحقاق');
    }

    /**
     * عرض تفاصيل عقوبة
     */
    public function show($id)
    {
        $penalty = EmployeePenalty::with(['employee', 'penaltyType'])->findOrFail($id);
        return view('hr.penalties.show', compact('penalty'));
    }

    /**
     * صفحة إلغاء عقوبة
     */
    public function cancelForm($id)
    {
        $penalty = EmployeePenalty::with(['employee', 'penaltyType'])->findOrFail($id);

        if ($penalty->is_cancelled) {
            return redirect()->route('penalties.show', $id)
                ->with('error', 'هذه العقوبة ملغاة بالفعل');
        }

        return view('hr.penalties.cancel', compact('penalty'));
    }

    /**
     * إلغاء عقوبة
     */
    public function cancel(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'cancellation_order_number' => 'required|string|max:100',
            'cancellation_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // ✅ إلغاء العقوبة (PenaltyService يقوم بإعادة الحساب تلقائياً)
        $this->service->cancelPenalty(
            $id,
            $request->cancellation_order_number,
            $request->cancellation_date ? Carbon::parse($request->cancellation_date) : null
        );

        return redirect()->route('hr.penalties.index')
            ->with('success', 'تم إلغاء العقوبة بنجاح وإعادة حساب تواريخ الاستحقاق');
    }

    /**
     * حذف عقوبة
     */
    public function destroy($id)
    {
        $penalty = EmployeePenalty::findOrFail($id);
        $employeeId = $penalty->employee_id;
        $penalty->delete();

        // ✅ إعادة حساب تواريخ الموظف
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
}
