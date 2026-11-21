<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use App\Models\Hr\CorrectionOrder;
use App\Services\EmployeeCalculation\CorrectionOrderService;
use App\Services\Export\CorrectionOrderExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * أوامر التصويب: تصويب تاريخ استحقاق علاوة/ترفيع منفّذ مع زحف اللي بعده، وطباعته وتصديره Excel.
 */
class CorrectionOrderController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $orders = CorrectionOrder::with(['employee', 'creator', 'lines'])
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('order_number', 'like', "%{$q}%")
                ->orWhereHas('employee', fn ($e) => $e->where('full_name', 'like', "%{$q}%")
                    // job_number رقمي: نص بالمقارنة يتحوّل 0 بـ MySQL ويطابق غلط
                    ->when(ctype_digit($q), fn ($n) => $n->orWhere('job_number', $q)))))
            ->when($request->query('employee_id'), fn ($query, $id) => $query->where('employee_id', $id))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('hr.correction_orders.index', compact('orders', 'q'));
    }

    /**
     * اختيار الموظف والاستحقاق المصوَّب، ومع ?preview=1 معاينة كاملة (تطبيق + إعادة حساب يتراجع).
     */
    public function create(Request $request)
    {
        $employee = $request->filled('employee_id') ? Employee::find($request->query('employee_id')) : null;
        $service = new CorrectionOrderService();
        $timeline = $employee ? $service->timeline($employee) : [];
        $letters = $employee ? $service->candidateLetters($employee) : [];
        $preview = null;
        $input = [];

        if ($employee && $request->has('preview')) {
            $validator = Validator::make($request->query(), $this->rules(), $this->messages(), $this->attributes());
            if ($validator->fails()) {
                $preview = ['success' => false, 'message' => $validator->errors()->first(), 'rows' => []];
            } else {
                $input = $validator->validated();
                // تواريخ الزحف اليدوية تنحسب بس إذا الاستحقاق المصوَّب وتاريخه ما تغيّروا من المعاينة السابقة
                if ((string) $request->query('planned_index') !== (string) $input['event_index']
                    || (string) $request->query('planned_date') !== (string) $input['new_date']) {
                    $input['overrides'] = [];
                }
                $preview = $service->create($employee, $input, (int) auth()->id(), false);
            }
        }

        return view('hr.correction_orders.create', [
            'employee' => $employee,
            'timeline' => $timeline,
            'letters' => $letters,
            'preview' => $preview,
            'input' => $input,
            'reasons' => CorrectionOrder::reasonOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), $this->messages(), $this->attributes());
        $employee = Employee::findOrFail($data['employee_id']);

        $result = (new CorrectionOrderService())->create($employee, $data, (int) auth()->id());
        if (!$result['success']) {
            return back()->withInput()->with('error', $result['message']);
        }

        return redirect()->route('hr.correction-orders.show', $result['order']->id)
            ->with('success', 'تم حفظ أمر التصويب وتحديث تواريخ الموظف');
    }

    public function show($id)
    {
        $order = CorrectionOrder::with(['employee.jobTitle', 'employee.get_academic_achievement', 'lines', 'creator', 'appreciationLetter'])
            ->findOrFail($id);

        return view('hr.correction_orders.show', compact('order'));
    }

    /** بيانات الأمر فقط (العدد والتاريخ والمستند والملاحظات). التواريخ تتصوّب بأمر جديد. */
    public function update(Request $request, $id)
    {
        $order = CorrectionOrder::findOrFail($id);
        $order->update($request->validate([
            'order_number' => 'nullable|string|max:100',
            'order_date' => 'nullable|date',
            'reason_text' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:2000',
        ]));

        return redirect()->route('hr.correction-orders.show', $order->id)->with('success', 'تم تحديث بيانات الأمر');
    }

    public function print($id)
    {
        $order = CorrectionOrder::with(['employee.jobTitle', 'employee.get_academic_achievement', 'lines', 'creator'])
            ->findOrFail($id);

        return view('hr.correction_orders.print', compact('order'));
    }

    public function excel($id)
    {
        $order = CorrectionOrder::with(['employee.jobTitle', 'employee.get_academic_achievement', 'lines'])->findOrFail($id);

        $path = tempnam(storage_path('app'), 'cor');
        (new CorrectionOrderExcel())->save($order, $path);

        return response()->download($path, "correction-order-{$order->id}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    protected function rules(): array
    {
        return [
            'employee_id' => 'required|integer|exists:employees,id',
            'event_index' => 'required|integer|min:0',
            'new_date' => 'required|date',
            'overrides' => 'nullable|array',
            'overrides.*' => 'nullable|date',
            'reason_type' => ['required', Rule::in(array_keys(CorrectionOrder::REASONS))],
            'reason_text' => 'nullable|required_if:reason_type,other|string|max:1000',
            'order_number' => 'nullable|string|max:100',
            'order_date' => 'nullable|date',
            'notes' => 'nullable|string|max:2000',
            'letter_ids' => 'nullable|array',
            'letter_ids.*' => 'integer',
            // فارغ = الافتراضي حسب السبب (CorrectionOrderService::shiftsGradeDateByDefault)
            'shift_grade_date' => 'nullable|boolean',
        ];
    }

    protected function messages(): array
    {
        return ['reason_text.required_if' => 'اكتب سبب التصويب (المستند) عند اختيار "أخرى"'];
    }

    protected function attributes(): array
    {
        return [
            'employee_id' => 'الموظف',
            'event_index' => 'الاستحقاق المصوَّب',
            'new_date' => 'تاريخ الاستحقاق الجديد',
            'overrides.*' => 'تاريخ الزحف',
            'reason_type' => 'سبب التصويب',
            'reason_text' => 'المستند',
            'order_number' => 'عدد الأمر',
            'order_date' => 'تاريخ الأمر',
            'notes' => 'الملاحظات',
        ];
    }
}
