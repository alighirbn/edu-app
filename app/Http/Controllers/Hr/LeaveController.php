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
            'appreciation_credit' => 'boolean',
            'duration_months' => 'nullable|integer|min:1|max:120',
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
            'appreciation_credit' => $request->boolean('appreciation_credit'),
            'duration_months' => $request->duration_months,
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
            'appreciation_credit' => 'boolean',
            'duration_months' => 'nullable|integer|min:1|max:120',
            'description'     => 'nullable|string',
            'is_active'       => 'boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $type = LeaveType::findOrFail($id);
        $creditChanged = $type->appreciation_credit !== $request->boolean('appreciation_credit');

        $type->update([
            'name'            => $request->name,
            'name_en'         => $request->name_en,
            'affects_service' => $request->affects_service,
            'appreciation_credit' => $request->boolean('appreciation_credit'),
            'duration_months' => $request->duration_months,
            'description'     => $request->description,
            'is_active'       => $request->boolean('is_active'),
        ]);

        // تغيّر حكم كتب الشكر = إعادة حساب أصحاب الإجازات المنفكّة من هذا النوع
        $message = 'تم تحديث نوع الإجازة بنجاح';
        if ($creditChanged) {
            $employeeIds = $type->leaves()->whereNotNull('release_date')->where('status', '!=', 'cancelled')
                ->distinct()->pluck('employee_id')->all();
            if ($employeeIds) {
                $result = (new \App\Services\EmployeeCalculation\EmployeeRecalculationService())
                    ->dispatchRecalculationJobs($employeeIds, 'leave_type_appreciation_credit');
                $message .= ' — ' . $result['message'];
            }
        }

        return redirect()->route('hr.leaves.types.index')
            ->with('success', $message);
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

        // ✅ فلترة حسب حالة الانفكاك
        if ($request->filled('release_status')) {
            if ($request->release_status === 'pending_release') {
                $query->active()->whereNull('release_date');
            } elseif ($request->release_status === 'released') {
                $query->whereNotNull('release_date');
            }
        }

        $leaves = $query->orderBy('start_date', 'desc')->paginate(20);

        // ✅ تحميل الموظف المحدد فقط إذا كان موجوداً في الطلب
        $selectedEmployee = null;
        if ($request->filled('employee_id')) {
            $selectedEmployee = Employee::select('id', 'full_name', 'job_number')
                ->find($request->employee_id);
        }

        $leaveTypes = LeaveType::active()->orderBy('name')->get();

        // ✅ العدادات للأزرار السريعة
        $pendingReleaseCount = EmployeeLeave::where('status', 'active')
            ->whereNull('release_date')
            ->count();

        $releasedNotReturnedCount = EmployeeLeave::where('status', 'active')
            ->whereNotNull('release_date')
            ->whereNull('return_date')
            ->count();

        return view('hr.leaves.index', compact(
            'leaves',
            'selectedEmployee',
            'leaveTypes',
            'pendingReleaseCount',        // ✅ جديد
            'releasedNotReturnedCount'    // ✅ جديد
        ));
    }

    /**
     * نموذج إضافة إجازة
     */
    public function create(Request $request)
    {
        $employeeId = $request->get('employee_id');
        $employee   = $employeeId ? Employee::find($employeeId) : null;

        $leaveTypes = LeaveType::active()->orderBy('name')->get();

        return view('hr.leaves.create', compact('leaveTypes', 'employee'));
    }

    /**
     * حفظ إجازة جديدة
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'employee_id'        => 'required|exists:employees,id',
            'leave_type_id'      => 'required|exists:leave_types,id',
            'start_date'         => 'required|date',
            'end_date'           => 'nullable|date|after_or_equal:start_date',
            'leave_order_number' => 'nullable|string|max:100',
            'leave_order_date'   => 'nullable|date',
            'notes'              => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $employee = Employee::findOrFail($request->employee_id);

        $leave = $this->service->addLeave(
            $employee,
            (int)$request->leave_type_id,
            Carbon::parse($request->start_date),
            $request->end_date ? Carbon::parse($request->end_date) : null,
            $request->leave_order_number,
            $request->leave_order_date ? Carbon::parse($request->leave_order_date) : null,
            $request->notes
        );

        return redirect()->route('hr.leaves.index')
            ->with('success', 'تم إضافة الإجازة بنجاح. يمكنك الآن إصدار أمر الانفكاك.');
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
     * ✅ نموذج إصدار أمر الانفكاك
     */
    public function releaseForm($id)
    {
        $leave = EmployeeLeave::with(['employee', 'leaveType'])->findOrFail($id);

        if (!$leave->isActive()) {
            return redirect()->route('hr.leaves.show', $id)
                ->with('error', 'الإجازة منتهية أو ملغاة');
        }

        if ($leave->hasReleaseOrder()) {
            return redirect()->route('hr.leaves.show', $id)
                ->with('error', 'تم إصدار أمر الانفكاك بالفعل');
        }

        return view('hr.leaves.release', compact('leave'));
    }

    /**
     * ✅ إصدار أمر الانفكاك
     */
    public function release(Request $request, $id)
    {
        $leave = EmployeeLeave::findOrFail($id);

        if (!$leave->isActive() || $leave->hasReleaseOrder()) {
            return redirect()->route('hr.leaves.show', $id)
                ->with('error', 'لا يمكن إصدار أمر انفكاك لهذه الإجازة');
        }

        $validator = Validator::make($request->all(), [
            'release_date'         => 'required|date|after_or_equal:' . $leave->start_date->format('Y-m-d'),
            'release_order_number' => 'required|string|max:100',
            'release_order_date'   => 'required|date',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $this->service->recordRelease(
            $leave->id,
            Carbon::parse($request->release_date),
            $request->release_order_number,
            Carbon::parse($request->release_order_date)
        );

        return redirect()->route('hr.leaves.show', $id)
            ->with('success', 'تم إصدار أمر الانفكاك بنجاح وإعادة حساب تواريخ الاستحقاق');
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

        if (!$leave->hasReleaseOrder()) {
            return redirect()->route('hr.leaves.show', $id)
                ->with('error', 'يجب إصدار أمر الانفكاك أولاً قبل المباشرة');
        }

        return view('hr.leaves.end_form', compact('leave'));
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

        if (!$leave->hasReleaseOrder()) {
            return redirect()->route('hr.leaves.show', $id)
                ->with('error', 'يجب إصدار أمر الانفكاك أولاً');
        }

        $validator = Validator::make($request->all(), [
            'return_date'         => 'required|date|after_or_equal:' . $leave->release_date->format('Y-m-d'),
            'return_order_number' => 'required|string|max:100',
            'return_order_date'   => 'required|date',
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
            'both'
        );

        return view('hr.leaves.report', compact('report', 'employee'));
    }

    /**
     * ✅ عرض الإجازات في انتظار الانفكاك
     */
    public function pendingRelease()
    {
        $leaves = $this->service->getLeavesPendingRelease();
        return view('hr.leaves.pending_release', compact('leaves'));
    }

    /**
     * ✅ عرض الإجازات المنفكة وفي انتظار المباشرة
     */
    public function releasedNotReturned()
    {
        $leaves = $this->service->getLeavesReleasedNotReturned();
        return view('hr.leaves.released_not_returned', compact('leaves'));
    }
}
