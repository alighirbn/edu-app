<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\AdministrativeOrder;
use App\Services\EmployeeCalculation\AdministrativeOrderService;
use App\Services\EmployeeCalculation\AllowanceCalculationService;
use App\Services\EmployeeCalculation\PromotionCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AdministrativeOrderController extends Controller
{
    protected AdministrativeOrderService $service;

    public function __construct()
    {
        $this->service = new AdministrativeOrderService();
    }

    /**
     * عرض قائمة الأوامر الإدارية
     */
    public function index(Request $request)
    {
        $query = AdministrativeOrder::with(['details', 'creator']);

        // تصفية حسب النوع
        if ($request->has('type')) {
            if ($request->type === 'allowance') {
                $query->allowances();
            } elseif ($request->type === 'promotion') {
                $query->promotions();
            }
        }

        // تصفية حسب الحالة
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // تصفية حسب السنة
        if ($request->has('year')) {
            $query->whereYear('created_date', $request->year);
        }

        $orders = $query->orderBy('created_date', 'desc')->paginate(20);
        $statistics = $this->service->getOrdersStatistics();

        return view('hr.administrative_orders.index', compact('orders', 'statistics'));
    }

    /**
     * صفحة إنشاء قائمة علاوات جديدة
     */
    public function createAllowanceList()
    {
        return view('hr.administrative_orders.create_allowance');
    }

    /**
     * صفحة إنشاء قائمة ترفيعات جديدة
     */
    public function createPromotionList()
    {
        return view('hr.administrative_orders.create_promotion');
    }

    /**
     * ✅ إنشاء قائمة علاوات
     */
    public function storeAllowanceList(Request $request)
    {
        $employeeIds = $request->input('employee_ids');

        $result = $this->service->createAllowanceOrder($employeeIds);

        if ($result['success']) {
            return redirect()->route('hr.administrative-orders.show', $result['order_id'])
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }

    /**
     * ✅ إنشاء قائمة ترفيعات
     */
    public function storePromotionList(Request $request)
    {
        $employeeIds = $request->input('employee_ids');

        $result = $this->service->createPromotionOrder($employeeIds);

        if ($result['success']) {
            return redirect()->route('hr.administrative-orders.show', $result['order_id'])
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }

    /**
     * عرض تفاصيل الأمر الإداري
     */
    public function show($id)
    {
        $order = AdministrativeOrder::with([
            'details.employee',
            'creator',
            'issuer',
            'executor'
        ])->findOrFail($id);

        return view('hr.administrative_orders.show', compact('order'));
    }

    /**
     * ✅ طباعة قائمة الأمر (PDF)
     */
    public function printList($id)
    {
        $order = AdministrativeOrder::with([
            'details.employee.facility',
            'details.employee.jobTitle',
            'details.employee.jobGrade'
        ])->findOrFail($id);

        // يمكن استخدام DomPDF أو أي مكتبة PDF
        return view('hr.administrative_orders.print', compact('order'));
    }

    /**
     * ✅ صفحة إرسال للصادرة
     */
    public function sendToPendingForm($id)
    {
        $order = AdministrativeOrder::with('details')->findOrFail($id);

        if (!$order->isDraft()) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('error', 'الأمر ليس في حالة مسودة');
        }

        return view('hr.administrative_orders.send_pending', compact('order'));
    }

    /**
     * ✅ إرسال الأمر للصادرة
     */
    public function sendToPending($id)
    {
        $result = $this->service->sendToPending($id);

        if ($result['success']) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }

    /**
     * ✅ صفحة إصدار الأمر (إضافة رقم وتاريخ)
     */
    public function issueForm($id)
    {
        $order = AdministrativeOrder::with('details')->findOrFail($id);

        if (!$order->isPending()) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('error', 'الأمر ليس في حالة معلق');
        }

        return view('hr.administrative_orders.issue', compact('order'));
    }

    /**
     * ✅ إصدار الأمر (حفظ رقم وتاريخ)
     */
    public function issue(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'administrative_order_number' => 'required|string|max:100|unique:administrative_orders,administrative_order_number',
            'administrative_order_date' => 'required|date',
        ], [
            'administrative_order_number.unique' => 'رقم الأمر موجود مسبقاً',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->service->issueOrder(
            $id,
            $request->administrative_order_number,
            Carbon::parse($request->administrative_order_date)
        );

        if ($result['success']) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message'])
            ->withInput();
    }


    /**
     * ✅ صفحة تنفيذ الأمر
     */
    public function executeForm($id)
    {
        $order = AdministrativeOrder::with('details.employee')->findOrFail($id);

        if (!$order->isIssued()) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('error', 'لا يمكن تنفيذ الأمر، يجب أن يكون صادراً');
        }

        return view('hr.administrative_orders.execute', compact('order'));
    }

    /**
     * ✅ تنفيذ الأمر
     */
    public function execute(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'execution_date' => 'required|date',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->service->executeOrder(
            $id,
            Carbon::parse($request->execution_date)
        );

        if ($result['success']) {
            $message = $result['message'];

            if ($result['failed'] > 0) {
                $message .= ' - يوجد ' . $result['failed'] . ' موظف فشل تنفيذه';
            }

            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('success', $message)
                ->with('execution_details', $result);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }

    /**
     * حذف أمر (المسودات فقط)
     */
    public function destroy($id)
    {
        $result = $this->service->deleteOrder($id);

        if ($result['success']) {
            return redirect()->route('hr.administrative-orders.index')
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }


    public function getEligibleForAllowance(Request $request)
    {
        try {
            $employeeIds = $request->input('employee_ids');

            // 📌 Log أولي — IDs المستلمة
            Log::info('Allowance Check: Received employee IDs', [
                'employee_ids' => $employeeIds,
            ]);

            $eligibleEmployees = $this->service->getEligibleEmployeesForAllowance($employeeIds);

            // 📌 Log — عدد الموظفين المستحقين
            Log::info('Allowance Check: Eligible employees count', [
                'count' => $eligibleEmployees->count(),
            ]);

            $employees = $eligibleEmployees->map(function ($employee) {
                $calculationDetails = app(AllowanceCalculationService::class)
                    ->getAllowanceCalculationDetails($employee);

                // 📌 Log — تفاصيل الموظف قبل الإرجاع
                Log::info('Allowance Check: Processed employee', [
                    'employee_id'     => $employee->id,
                    'full_name'       => $employee->full_name,
                    'job_number'      => $employee->job_number,
                    'next_allowance'  => $calculationDetails['next_allowance_date'] ?? null,
                    'old_salary'      => $employee->nominal_salary,
                    'new_salary'      => $calculationDetails['new_salary'] ?? 0,
                ]);

                return [
                    'id' => $employee->id,
                    'full_name' => $employee->full_name,
                    'job_number' => $employee->job_number,
                    'job_grade_id' => $employee->job_grade_id,
                    'career_stage_id' => $employee->career_stage_id,
                    'next_allowance_date' => $calculationDetails['next_allowance_date'] ?? null,
                    'old_salary' => $employee->nominal_salary,
                    'new_salary' => $calculationDetails['new_salary'] ?? 0,
                ];
            });

            Log::info('Allowance Check: Final response sent', [
                'employees_count' => $employees->count()
            ]);

            return response()->json([
                'success' => true,
                'employees' => $employees,
                'employees_count' => $employees->count(),
            ]);
        } catch (\Exception $e) {

            // ❌ Log — الخطأ بالتفصيل
            Log::error('Allowance Check: Exception occurred', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'employees_count' => 0,
            ]);
        }
    }


    /**
     * ✅ API: الحصول على الموظفين المستحقين للترفيع (للعرض فقط - بدون حفظ)
     */
    public function getEligibleForPromotion(Request $request)
    {
        try {
            $employeeIds = $request->input('employee_ids');
            $eligibleEmployees = $this->service->getEligibleEmployeesForPromotion($employeeIds);

            $employees = $eligibleEmployees->map(function ($employee) {
                $calculationDetails = app(PromotionCalculationService::class)
                    ->getPromotionCalculationDetails($employee);

                return [
                    'id' => $employee->id,
                    'full_name' => $employee->full_name,
                    'job_number' => $employee->job_number,
                    'job_grade_id' => $employee->job_grade_id,
                    'career_stage_id' => $employee->career_stage_id,
                    'next_promotion_date' => $calculationDetails['next_promotion_date'] ?? null,
                    'old_salary' => $employee->nominal_salary,
                    'new_grade' => $employee->job_grade_id - 1,
                ];
            });

            return response()->json([
                'success' => true,
                'employees' => $employees,
                'employees_count' => $employees->count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'employees_count' => 0,
            ]);
        }
    }

    /**
     * ✅ البحث عن أوامر العلاوات
     */
    public function searchAllowances(Request $request)
    {
        $query = AdministrativeOrder::with(['details.employee', 'creator'])
            ->allowances();

        // البحث برقم الأمر
        if ($request->filled('order_number')) {
            $query->where('order_number', 'like', '%' . $request->order_number . '%');
        }

        // البحث بالتاريخ
        if ($request->filled('from_date')) {
            $query->whereDate('order_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('order_date', '<=', $request->to_date);
        }

        // البحث بالحالة
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->orderBy('created_date', 'desc')->paginate(20);

        return view('hr.administrative_orders.search_allowances', compact('orders'));
    }

    /**
     * ✅ البحث عن أوامر الترفيعات
     */
    public function searchPromotions(Request $request)
    {
        $query = AdministrativeOrder::with(['details.employee', 'creator'])
            ->promotions();

        // البحث برقم الأمر
        if ($request->filled('order_number')) {
            $query->where('order_number', 'like', '%' . $request->order_number . '%');
        }

        // البحث بالتاريخ
        if ($request->filled('from_date')) {
            $query->whereDate('order_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('order_date', '<=', $request->to_date);
        }

        // البحث بالحالة
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->orderBy('created_date', 'desc')->paginate(20);

        return view('hr.administrative_orders.search_promotions', compact('orders'));
    }
}
