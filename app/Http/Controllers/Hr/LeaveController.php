<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use App\Models\HR\EmployeeLeave;
use App\Models\HR\LeaveType;
use App\Services\EmployeeCalculation\LeaveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class LeaveController extends Controller
{
    protected LeaveService $service;

    public function __construct()
    {
        $this->service = new LeaveService();
    }

    // ========== إدارة أنواع الإجازات ==========

    /**
     * عرض قائمة أنواع الإجازات
     */
    public function typesIndex()
    {
        $types = LeaveType::orderBy('id', 'desc')->paginate(20);
        return view('hr.leaves.types.index', compact('types'));
    }

    /**
     * نموذج إضافة نوع إجازة
     */
    public function createType()
    {
        return view('hr.leaves.types.create');
    }

    /**
     * حفظ نوع إجازة جديد
     */
    public function storeType(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'            => 'required|string|max:255',
            'name_en'         => 'nullable|string|max:255',
            'affects_service' => 'required|in:none,allowance,promotion,both',
            'description'     => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        LeaveType::create([
            'name'            => $request->name,
            'name_en'         => $request->name_en,
            'affects_service' => $request->affects_service,
            'description'     => $request->description,
            'is_active'       => true,
        ]);

        return redirect()->route('hr.leaves.types.index')
            ->with('success', 'تم إضافة نوع الإجازة بنجاح');
    }

    /**
     * نموذج تعديل نوع إجازة
     */
    public function editType($id)
    {
        $type = LeaveType::findOrFail($id);
        return view('hr.leaves.types.edit', compact('type'));
    }

    /**
     * تحديث نوع إجازة
     */
    public function updateType(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name'            => 'required|string|max:255',
            'name_en'         => 'nullable|string|max:255',
            'affects_service' => 'required|in:none,allowance,promotion,both',
            'description'     => 'nullable|string',
            'is_active'       => 'boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $type = LeaveType::findOrFail($id);

        $type->update([
            'name'            => $request->name,
            'name_en'         => $request->name_en,
            'affects_service' => $request->affects_service,
            'description'     => $request->description,
            'is_active'       => $request->boolean('is_active'),
        ]);

        return redirect()->route('hr.leaves.types.index')
            ->with('success', 'تم تحديث نوع الإجازة بنجاح');
    }

    // ========== إدارة إجازات الموظفين ==========

    /**
     * عرض قائمة الإجازات
     */
    public function index(Request $request)
    {
        $query = EmployeeLeave::with(['employee', 'leaveType']);

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('leave_type_id')) {
            $query->where('leave_type_id', $request->leave_type_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $leaves = $query->orderBy('start_date', 'desc')->paginate(20);
        $employees = Employee::select('id', 'full_name', 'job_number')->get();
        $leaveTypes = LeaveType::active()->orderBy('name')->get();

        return view('hr.leaves.index', compact('leaves', 'employees', 'leaveTypes'));
    }

    /**
     * نموذج إضافة إجازة
     */
    public function create(Request $request)
    {
        $employeeId = $request->get('employee_id');
        $employee   = $employeeId ? Employee::find($employeeId) : null;

        $employees  = Employee::select('id', 'full_name', 'job_number')->get();
        $leaveTypes = LeaveType::active()->orderBy('name')->get();

        return view('hr.leaves.create', compact('employees', 'leaveTypes', 'employee'));
    }

    /**
     * حفظ إجازة جديدة
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'employee_id'       => 'required|exists:employees,id',
            'leave_type_id'     => 'required|exists:leave_types,id',
            'start_date'        => 'required|date',
            'end_date'          => 'nullable|date|after_or_equal:start_date',

            // ممكن تستخدم أسماء الحقول الجديدة في الفورم
            'leave_order_number' => 'nullable|string|max:100',
            'leave_order_date'   => 'nullable|date',

            // أو القديمة (للتوافق الخلفي إن وجدت)
            'order_number'       => 'nullable|string|max:100',
            'order_date'         => 'nullable|date',

            'notes'              => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $employee = Employee::findOrFail($request->employee_id);

        // دعم الاسمين: leave_order_number أو order_number
        $orderNumber = $request->leave_order_number ?? $request->order_number;
        $orderDateRaw = $request->leave_order_date ?? $request->order_date;

        $leave = $this->service->addLeave(
            $employee,
            (int)$request->leave_type_id,
            Carbon::parse($request->start_date),
            $request->end_date ? Carbon::parse($request->end_date) : null,
            $orderNumber,
            $orderDateRaw ? Carbon::parse($orderDateRaw) : null,
            $request->notes
        );

        return redirect()->route('hr.leaves.index')
            ->with('success', 'تم إضافة الإجازة بنجاح وإعادة حساب تواريخ الاستحقاق');
    }

    /**
     * عرض تفاصيل إجازة
     */
    public function show($id)
    {
        $leave = EmployeeLeave::with(['employee', 'leaveType'])->findOrFail($id);
        return view('hr.leaves.show', compact('leave'));
    }

    /**
     * نموذج إنهاء إجازة (المباشرة)
     */
    public function endForm($id)
    {
        $leave = EmployeeLeave::with(['employee', 'leaveType'])->findOrFail($id);

        if (!$leave->isActive()) {
            return redirect()->route('hr.leaves.show', $id)
                ->with('error', 'الإجازة منتهية بالفعل أو ملغاة');
        }

        return view('hr.leaves.end', compact('leave'));
    }

    /**
     * إنهاء إجازة (المباشرة)
     */
    public function end(Request $request, $id)
    {
        $leave = EmployeeLeave::findOrFail($id);

        if (!$leave->isActive()) {
            return redirect()->route('hr.leaves.show', $id)
                ->with('error', 'الإجازة منتهية بالفعل أو ملغاة');
        }

        $validator = Validator::make($request->all(), [
            'return_date'        => 'required|date|after_or_equal:' . $leave->start_date->format('Y-m-d'),
            'return_order_number' => 'required|string|max:100',
            'return_order_date'  => 'required|date',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $this->service->recordReturn(
            $leave->id,
            Carbon::parse($request->return_date),
            $request->return_order_number,
            Carbon::parse($request->return_order_date)
        );

        return redirect()->route('hr.leaves.index')
            ->with('success', 'تم إنهاء الإجازة بنجاح وإعادة حساب تواريخ الاستحقاق');
    }

    /**
     * إلغاء إجازة
     */
    public function cancel($id)
    {
        $this->service->cancelLeave($id);

        return redirect()->route('hr.leaves.index')
            ->with('success', 'تم إلغاء الإجازة بنجاح وإعادة حساب تواريخ الاستحقاق');
    }

    /**
     * حذف إجازة
     */
    public function destroy($id)
    {
        $leave = EmployeeLeave::findOrFail($id);
        $employeeId = $leave->employee_id;
        $leave->delete();

        // إعادة حساب تواريخ الموظف بعد الحذف
        $recalculationService = new \App\Services\EmployeeCalculation\EmployeeRecalculationService();
        $recalculationService->recalculateSingleEmployee($employeeId);

        return redirect()->route('hr.leaves.index')
            ->with('success', 'تم حذف الإجازة بنجاح وإعادة حساب تواريخ الاستحقاق');
    }

    /**
     * عرض إجازات موظف محدد
     */
    public function employeeLeaves($employeeId)
    {
        $employee   = Employee::findOrFail($employeeId);
        $leaves     = $this->service->getEmployeeLeaves($employee);
        $statistics = $this->service->getLeaveStatistics($employee);

        return view('hr.leaves.employee_leaves', compact(
            'employee',
            'leaves',
            'statistics'
        ));
    }

    /**
     * تقرير الإجازات لموظف في فترة محددة
     */
    public function leaveReport(Request $request, $employeeId)
    {
        $validator = Validator::make($request->all(), [
            'from_date' => 'required|date',
            'to_date'   => 'required|date|after_or_equal:from_date',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $employee = Employee::findOrFail($employeeId);

        $report = $this->service->getLeaveImpactDetails(
            $employee,
            Carbon::parse($request->from_date),
            Carbon::parse($request->to_date),
            'both' // تؤثر على العلاوة والترفيع معاً
        );

        return view('hr.leaves.report', compact('report', 'employee'));
    }
}
