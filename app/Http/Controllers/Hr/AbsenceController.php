<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use App\Models\HR\EmployeeAbsence;
use App\Services\EmployeeCalculation\AbsenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class AbsenceController extends Controller
{
    protected AbsenceService $service;

    public function __construct()
    {
        $this->service = new AbsenceService();
    }

    /**
     * عرض قائمة الغيابات
     */
    public function index(Request $request)
    {
        $query = EmployeeAbsence::with('employee');

        // الفلترة
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('start_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('end_date', '<=', $request->end_date);
        }

        $absences = $query->orderBy('start_date', 'desc')->paginate(20);

        // عدادات للإحصائيات
        $activeCount = EmployeeAbsence::active()->count();
        $completedCount = EmployeeAbsence::completed()->count();
        $cancelledCount = EmployeeAbsence::cancelled()->count();

        return view('hr.absences.index', compact(
            'absences',
            'activeCount',
            'completedCount',
            'cancelledCount'
        ));
    }

    /**
     * نموذج إضافة غياب
     */
    public function create(Request $request)
    {
        $employeeId = $request->get('employee_id');
        $employee = $employeeId ? Employee::find($employeeId) : null;

        return view('hr.absences.create', compact('employee'));
    }

    /**
     * حفظ غياب جديد
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:employees,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'excluded_dates' => 'nullable|json',
            'absence_order_number' => 'required|string|max:100',
            'absence_order_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $employee = Employee::findOrFail($request->employee_id);

        // معالجة الأيام المستثناة
        $excludedDates = [];
        if ($request->filled('excluded_dates')) {
            $excludedDates = json_decode($request->excluded_dates, true) ?? [];
        }

        $absence = $this->service->addAbsence(
            $employee,
            Carbon::parse($request->start_date),
            Carbon::parse($request->end_date),
            $excludedDates,
            $request->absence_order_number,
            Carbon::parse($request->absence_order_date),
            $request->notes
        );

        return redirect()->route('hr.absences.index')
            ->with('success', 'تم إضافة الغياب بنجاح وإعادة حساب تواريخ الاستحقاق');
    }

    /**
     * عرض تفاصيل غياب
     */
    public function show($id)
    {
        $absence = EmployeeAbsence::with('employee')->findOrFail($id);
        return view('hr.absences.show', compact('absence'));
    }

    /**
     * نموذج إنهاء غياب
     */
    public function completeForm($id)
    {
        $absence = EmployeeAbsence::with('employee')->findOrFail($id);

        if (!$absence->isActive()) {
            return redirect()->route('hr.absences.show', $id)
                ->with('error', 'الغياب منتهي بالفعل أو ملغي');
        }

        return view('hr.absences.complete', compact('absence'));
    }

    /**
     * إنهاء غياب
     */
    public function complete($id)
    {
        $absence = EmployeeAbsence::findOrFail($id);

        if (!$absence->isActive()) {
            return redirect()->route('hr.absences.show', $id)
                ->with('error', 'الغياب منتهي بالفعل أو ملغي');
        }

        $this->service->completeAbsence($id);

        return redirect()->route('hr.absences.index')
            ->with('success', 'تم إنهاء الغياب بنجاح وإعادة حساب تواريخ الاستحقاق');
    }

    /**
     * نموذج إلغاء غياب
     */
    public function cancelForm($id)
    {
        $absence = EmployeeAbsence::with('employee')->findOrFail($id);

        if ($absence->isCancelled()) {
            return redirect()->route('hr.absences.show', $id)
                ->with('error', 'الغياب ملغي بالفعل');
        }

        return view('hr.absences.cancel', compact('absence'));
    }

    /**
     * إلغاء غياب بأمر إداري
     */
    public function cancel(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'cancellation_order_number' => 'required|string|max:100',
            'cancellation_order_date' => 'required|date',
            'cancellation_reason' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $this->service->cancelAbsence(
            $id,
            $request->cancellation_order_number,
            Carbon::parse($request->cancellation_order_date),
            $request->cancellation_reason
        );

        return redirect()->route('hr.absences.index')
            ->with('success', 'تم إلغاء الغياب بنجاح وإعادة حساب تواريخ الاستحقاق');
    }

    /**
     * حذف غياب نهائياً
     */
    public function destroy($id)
    {
        $absence = EmployeeAbsence::findOrFail($id);
        $employeeId = $absence->employee_id;
        $absence->delete();

        // إعادة حساب بعد الحذف
        $recalculationService = new \App\Services\EmployeeCalculation\EmployeeRecalculationService();
        $recalculationService->recalculateSingleEmployee($employeeId);

        return redirect()->route('hr.absences.index')
            ->with('success', 'تم حذف الغياب بنجاح وإعادة حساب تواريخ الاستحقاق');
    }

    /**
     * عرض غيابات موظف محدد
     */
    public function employeeAbsences($employeeId)
    {
        $employee = Employee::findOrFail($employeeId);
        $absences = $this->service->getEmployeeAbsences($employee);
        $statistics = $this->service->getAbsenceStatistics($employee);

        return view('hr.absences.employee_absences', compact(
            'employee',
            'absences',
            'statistics'
        ));
    }

    /**
     * تقرير الغيابات لموظف في فترة محددة
     */
    public function absenceReport(Request $request, $employeeId)
    {
        $validator = Validator::make($request->all(), [
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $employee = Employee::findOrFail($employeeId);

        $report = $this->service->getAbsenceImpactDetails(
            $employee,
            Carbon::parse($request->from_date),
            Carbon::parse($request->to_date)
        );

        return view('hr.absences.report', compact('report', 'employee'));
    }
}
