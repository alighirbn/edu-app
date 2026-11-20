<?php

namespace App\Http\Controllers\Ges;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Facility\Facility;
use App\Models\Ges\EmployeeMovement;
use App\Models\Ges\EmployeePositionAssignment;
use App\Services\Ges\StaffingService;
use DomainException;
use Illuminate\Http\Request;

/**
 * التعليم العام والملاك: أوامر النقل/التكليف/التنسيب (انفكاك + مباشرة)،
 * وتكليف الإدارة/المعاون، وملاك الجهة. المنطق كله بـ StaffingService.
 */
class StaffingController extends Controller
{
    protected StaffingService $service;

    public function __construct()
    {
        $this->service = new StaffingService();
    }

    // ======================= الرئيسية =======================

    public function index()
    {
        $counts = [
            'pending_release'      => EmployeeMovement::where('status', 'issued')->count(),
            'pending_commencement' => EmployeeMovement::where('status', 'released')->count(),
            'active_assignments'   => EmployeeMovement::commenced()->where('type', 'assignment')->count(),
            'active_placements'    => EmployeeMovement::commenced()->where('type', 'placement')->count(),
            'overdue'              => EmployeeMovement::commenced()->whereIn('type', ['assignment', 'placement'])
                ->whereNotNull('expected_end_date')->whereDate('expected_end_date', '<', today())->count(),
            'managers'             => EmployeePositionAssignment::active()->where('position', 'manager')->count(),
            'assistants'           => EmployeePositionAssignment::active()->where('position', 'assistant')->count(),
            'positions_pending'    => EmployeePositionAssignment::where('status', 'issued')->count(),
        ];

        $latest = EmployeeMovement::with(['employee', 'fromFacility', 'toFacility'])->latest()->limit(10)->get();

        return view('ges.index', compact('counts', 'latest'));
    }

    // ======================= النقل / التكليف / التنسيب =======================

    public function movementsIndex(Request $request)
    {
        $query = EmployeeMovement::with(['employee', 'fromFacility', 'toFacility']);

        if ($request->filled('type') && isset(EmployeeMovement::TYPES[$request->type])) {
            $query->where('type', $request->type);
        }
        if ($request->filled('status') && isset(EmployeeMovement::STATUSES[$request->status])) {
            $query->where('status', $request->status);
        }
        if ($request->boolean('overdue')) {
            $query->commenced()->whereNotNull('expected_end_date')->whereDate('expected_end_date', '<', today());
        }
        if ($request->filled('facility_id')) {
            $query->where(fn ($q) => $q->where('to_facility_id', $request->facility_id)
                ->orWhere('from_facility_id', $request->facility_id));
        }
        if ($request->filled('q')) {
            $term = $request->q;
            $query->where(fn ($q) => $q->where('order_number', 'like', "%{$term}%")
                ->orWhereHas('employee', fn ($e) => $e->where('full_name', 'like', "%{$term}%")
                    ->orWhere('job_number', 'like', "%{$term}%")));
        }

        $movements = $query->orderByDesc('order_date')->orderByDesc('id')->paginate(25)->withQueryString();
        $facilities = $this->facilities();

        return view('ges.movements.index', compact('movements', 'facilities'));
    }

    public function movementsCreate(Request $request)
    {
        $type = isset(EmployeeMovement::TYPES[$request->type]) ? $request->type : 'transfer';
        $employee = $request->filled('employee_id')
            ? Employee::with(['facility', 'assignmentFacility', 'placementFacility'])->find($request->employee_id)
            : null;
        $facilities = $this->facilities();

        return view('ges.movements.create', compact('type', 'employee', 'facilities'));
    }

    public function movementsStore(Request $request)
    {
        $data = $request->validate([
            'employee_id'       => 'required|exists:employees,id',
            'type'              => 'required|in:' . implode(',', array_keys(EmployeeMovement::TYPES)),
            'to_facility_id'    => 'required|exists:facilitys,id',
            'order_number'      => 'required|string|max:50',
            'order_date'        => 'required|date',
            'expected_end_date' => 'nullable|date|after:order_date',
            'notes'             => 'nullable|string|max:2000',
        ]);

        return $this->attempt(function () use ($data) {
            $movement = $this->service->createMovement($data, auth()->id());
            return redirect()->route('ges.movements.show', $movement->id)
                ->with('success', 'تم حفظ أمر ال' . $movement->type_label . '. الخطوة التالية: الانفكاك.');
        });
    }

    public function movementsShow($id)
    {
        $movement = EmployeeMovement::with([
            'employee.facility', 'employee.assignmentFacility', 'employee.placementFacility',
            'employee.get_job_title', 'fromFacility', 'toFacility', 'creator',
        ])->findOrFail($id);

        $history = EmployeeMovement::with(['fromFacility', 'toFacility'])
            ->where('employee_id', $movement->employee_id)->whereKeyNot($movement->id)
            ->orderByDesc('order_date')->get();

        return view('ges.movements.show', compact('movement', 'history'));
    }

    public function movementsRelease(Request $request, $id)
    {
        $data = $request->validate([
            'release_date'         => 'required|date',
            'release_order_number' => 'nullable|string|max:50',
        ]);

        return $this->attempt(function () use ($id, $data) {
            $this->service->release(EmployeeMovement::findOrFail($id), $data['release_date'], $data['release_order_number'] ?? null, auth()->id());
            return back()->with('success', 'تم تسجيل الانفكاك.');
        });
    }

    public function movementsCommence(Request $request, $id)
    {
        $data = $request->validate([
            'commencement_date'         => 'required|date',
            'commencement_order_number' => 'nullable|string|max:50',
        ]);

        return $this->attempt(function () use ($id, $data) {
            $movement = $this->service->commence(EmployeeMovement::findOrFail($id), $data['commencement_date'], $data['commencement_order_number'] ?? null, auth()->id());
            return back()->with('success', 'تم تسجيل المباشرة وتحديث ' . ($movement->type === 'transfer' ? 'ملاك' : 'مكان عمل') . ' الموظف.');
        });
    }

    public function movementsEnd(Request $request, $id)
    {
        $data = $request->validate([
            'end_date'         => 'required|date',
            'end_order_number' => 'nullable|string|max:50',
        ]);

        return $this->attempt(function () use ($id, $data) {
            $this->service->endMovement(EmployeeMovement::findOrFail($id), $data['end_date'], $data['end_order_number'] ?? null, auth()->id());
            return back()->with('success', 'تم إنهاء التكليف/التنسيب وإرجاع الموظف لملاكه.');
        });
    }

    public function movementsCancel(Request $request, $id)
    {
        $data = $request->validate(['cancellation_reason' => 'required|string|max:255']);

        return $this->attempt(function () use ($id, $data) {
            $this->service->cancelMovement(EmployeeMovement::findOrFail($id), $data['cancellation_reason'], auth()->id());
            return back()->with('success', 'تم إلغاء الأمر.');
        });
    }

    // ======================= تكليف الإدارة / المعاون =======================

    public function positionsIndex(Request $request)
    {
        $query = EmployeePositionAssignment::with(['employee', 'facility']);

        if ($request->filled('position') && isset(EmployeePositionAssignment::POSITIONS[$request->position])) {
            $query->where('position', $request->position);
        }
        if ($request->filled('status') && isset(EmployeePositionAssignment::STATUSES[$request->status])) {
            $query->where('status', $request->status);
        }
        if ($request->filled('facility_id')) {
            $query->where('facility_id', $request->facility_id);
        }

        $positions = $query->orderByDesc('order_date')->orderByDesc('id')->paginate(25)->withQueryString();
        $facilities = $this->facilities();

        return view('ges.positions.index', compact('positions', 'facilities'));
    }

    public function positionsCreate(Request $request)
    {
        $position = isset(EmployeePositionAssignment::POSITIONS[$request->position]) ? $request->position : 'manager';
        $employee = $request->filled('employee_id') ? Employee::find($request->employee_id) : null;
        $facilities = $this->facilities();

        return view('ges.positions.create', compact('position', 'employee', 'facilities'));
    }

    public function positionsStore(Request $request)
    {
        $data = $request->validate([
            'employee_id'     => 'required|exists:employees,id',
            'facility_id'     => 'required|exists:facilitys,id',
            'position'        => 'required|in:' . implode(',', array_keys(EmployeePositionAssignment::POSITIONS)),
            'assistant_title' => 'nullable|string|max:100',
            'order_number'    => 'required|string|max:50',
            'order_date'      => 'required|date',
            'notes'           => 'nullable|string|max:2000',
        ]);

        return $this->attempt(function () use ($data) {
            $this->service->createPosition($data, auth()->id());
            return redirect()->route('ges.positions.index')
                ->with('success', 'تم حفظ أمر التكليف. الخطوة التالية: المباشرة.');
        });
    }

    public function positionsCommence(Request $request, $id)
    {
        $data = $request->validate(['commencement_date' => 'required|date']);

        return $this->attempt(function () use ($id, $data) {
            $this->service->commencePosition(EmployeePositionAssignment::findOrFail($id), $data['commencement_date'], auth()->id());
            return back()->with('success', 'تم تسجيل المباشرة.');
        });
    }

    public function positionsEnd(Request $request, $id)
    {
        $data = $request->validate([
            'end_date'         => 'required|date',
            'end_order_number' => 'nullable|string|max:50',
            'end_reason'       => 'nullable|string|max:255',
        ]);

        return $this->attempt(function () use ($id, $data) {
            $this->service->endPosition(EmployeePositionAssignment::findOrFail($id), $data['end_date'], $data['end_order_number'] ?? null, $data['end_reason'] ?? null, auth()->id());
            return back()->with('success', 'تم إنهاء التكليف.');
        });
    }

    public function positionsCancel(Request $request, $id)
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);

        return $this->attempt(function () use ($id, $data) {
            $this->service->cancelPosition(EmployeePositionAssignment::findOrFail($id), $data['reason'], auth()->id());
            return back()->with('success', 'تم إلغاء الأمر.');
        });
    }

    // ======================= ملاك الجهة =======================

    public function facility(Request $request)
    {
        $facilities = $this->facilities();
        $facility = $request->filled('facility_id') ? Facility::find($request->facility_id) : null;
        $staff = $facility ? $this->service->facilityStaff($facility->id) : null;

        return view('ges.facility', compact('facilities', 'facility', 'staff'));
    }

    // ======================= تصحيح الملاك جماعياً =======================

    public function facilityCorrection(Request $request)
    {
        $query = Employee::with(['facility', 'get_job_title']);

        if ($request->filled('facility_id')) {
            $query->where('facility_id', $request->facility_id);
        }
        if ($request->filled('q')) {
            $term = $request->q;
            $query->where(fn ($q) => $q->where('full_name', 'like', "%{$term}%")->orWhere('job_number', 'like', "%{$term}%"));
        }

        $employees = $query->orderBy('full_name')->paginate(200)->withQueryString();
        $locked = $this->service->correctionLockedIds($employees->pluck('id')->all());
        $facilities = $this->facilities();

        return view('ges.facility-correction', compact('employees', 'locked', 'facilities'));
    }

    public function facilityCorrectionStore(Request $request)
    {
        // المفتاح employee_id والقيمة facility_id
        $data = $request->validate([
            'changes'   => ['required', 'array', 'min:1', function ($attribute, $value, $fail) {
                $ids = array_keys($value);
                if (Employee::whereIn('id', $ids)->count() !== \count($ids)) {
                    $fail('بعض الموظفين غير موجودين.');
                }
            }],
            'changes.*' => 'required|integer|exists:facilitys,id',
        ]);

        return $this->attempt(function () use ($data) {
            $count = $this->service->correctFacilities($data['changes'], auth()->id());
            return back()->with('success', "تم تصحيح ملاك {$count} موظف.");
        });
    }

    /** بحث select2 عن موظف (الاسم أو الرقم الوظيفي) مع مكان عمله، بدون الاعتماد على الـ HR */
    public function searchEmployees(Request $request)
    {
        $term = trim((string) $request->get('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        return response()->json(
            Employee::with('facility')
                ->where(fn ($q) => $q->where('full_name', 'like', "%{$term}%")->orWhere('job_number', 'like', "%{$term}%"))
                ->orderBy('full_name')
                ->limit(20)
                ->get()
                ->map(fn ($e) => [
                    'id'   => $e->id,
                    'text' => $e->full_name . ' (' . $e->job_number . ')' . ($e->facility ? ' — ' . $e->facility->name : ''),
                ])
        );
    }

    // ======================= مساعدات =======================

    private function facilities()
    {
        return Facility::select('id', 'name')->orderBy('name')->get();
    }

    private function attempt(callable $action)
    {
        try {
            return $action();
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
