<?php

namespace App\Http\Controllers\Financial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Financial\FinancialEmployeeRequest;
use App\Http\Requests\Financial\PayrollRequest;
use App\Models\Basic\Employee\Agricultural_Risk;
use App\Models\Basic\Employee\Assignment_Type;
use App\Models\Basic\Employee\Bank_Name;
use App\Models\Basic\Employee\Children_Count;
use App\Models\Basic\Employee\Contract_Type;
use App\Models\Basic\Employee\Danager_Provision;
use App\Models\Basic\Employee\Driver_Allowance;
use App\Models\Basic\Employee\Electric_Shock;
use App\Models\Basic\Employee\Employee_Status;
use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Employee\Employment_Type;
use App\Models\Basic\Employee\Marital_Status;
use App\Models\Basic\Employee\Night_Watchman;
use App\Models\Basic\Employee\Scientific_Title_Stage;
use App\Models\Basic\Employee\Security_Guard;
use App\Models\Basic\Employee\University_Service;
use App\Models\Basic\Facility\Facility;
use App\Models\Financial\Financial_Accountant;
use App\Models\Financial\Payroll;
use App\Models\Financial\Payroll_Date;
use App\Services\Financial\Payroll_Services;
use App\Services\Financial\PayrollCalculator;
use DomainException;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function __construct(private Payroll_Services $service)
    {
    }

    /** المحاسب الفعّال للمستخدم الحالي، وإلا 403. */
    private function accountant(): Financial_Accountant
    {
        $accountant = Financial_Accountant::forUser(auth()->id());
        abort_unless($accountant, 403, 'حسابك غير مربوط بمحاسب فعّال. راجع إدارة المحاسبين.');

        return $accountant;
    }

    /** رواتب المحاسب لشهر معيّن (افتراضياً الشهر الحالي). */
    public function index(Request $request)
    {
        $accountant = $this->accountant();
        $months = Payroll_Date::orderByDesc('payroll_year')->orderByDesc('payroll_month')->get();
        $month = $request->filled('month_id') ? $months->firstWhere('id', (int) $request->month_id) : Payroll_Date::current();

        $payrolls = Payroll::query()
            ->where('financial_accountent_id', $accountant->id)
            ->where('financial_month_id', $month->id ?? 0)
            ->with(['get_employee:id,job_number,full_name,bank_account', 'get_facility:id,name'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->search;
                $q->whereHas('get_employee', fn ($e) => $e->where('full_name', 'like', "%{$search}%")->orWhere('job_number', 'like', "%{$search}%"));
            })
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('financial.payroll.index', compact('payrolls', 'months', 'month'));
    }

    /** موظفين المحاسب وحالة رواتبهم للشهر الحالي. */
    public function employees_list(Request $request)
    {
        $accountant = $this->accountant();
        $month = Payroll_Date::current();
        $facilitys = Facility::select('id', 'name')->where('facility_accountent_id', $accountant->id)->orderBy('name')->get();

        $sortable = ['job_number', 'full_name', 'bank_account'];
        $sort = in_array($request->sort, $sortable, true) ? $request->sort : 'full_name';
        $direction = $request->direction === 'desc' ? 'desc' : 'asc';

        $employees = $accountant->employeesQuery()
            ->select(['id', 'job_number', 'full_name', 'salary_address_id', 'facility_id', 'url_address', 'bank_account', 'nominal_salary', 'total_salary',
                'children_count_id', 'marital_status_id', 'driver_allowance_id', 'agricultural_risk_id', 'electric_shock_id',
                'university_service_id', 'danager_provision_id', 'night_watchman_id', 'security_guard_id', 'contract_type_id',
                'assignment_type_id', 'job_grade_id', 'career_stage_id', 'academic_achievement_id', 'scientific_title_stage_id'])
            ->with(['get_payroll_facility:id,name,main_section_id', 'get_facility:id,name,main_section_id', 'get_last_payroll', 'get_payroll_last_values'])
            ->when($request->filled('facility_id'), fn ($q) => $q->whereRaw(Employee::PAYROLL_FACILITY_SQL . ' = ?', [(int) $request->facility_id]))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->search;
                $q->where(fn ($w) => $w->where('full_name', 'like', "%{$search}%")
                    ->orWhere('job_number', 'like', "%{$search}%")
                    ->orWhere('bank_account', 'like', "%{$search}%"));
            })
            ->when($request->status === 'done' && $month, fn ($q) => $q->whereIn('id', Payroll::select('employee_id')->where('financial_month_id', $month->id)))
            ->when($request->status === 'pending' && $month, fn ($q) => $q->whereNotIn('id', Payroll::select('employee_id')->where('financial_month_id', $month->id)))
            ->orderBy($sort, $direction)
            ->paginate(in_array((int) $request->per_page, [25, 50, 100], true) ? (int) $request->per_page : 25)
            ->withQueryString();

        $calculator = $this->service->calculator();
        $notes = $employees->getCollection()->mapWithKeys(fn ($e) => [$e->id => $calculator->changeNotes($e)]);

        $stats = ['total' => 0, 'done' => 0];
        if ($month) {
            $stats['total'] = $accountant->employeesQuery()->count();
            $stats['done'] = Payroll::where('financial_month_id', $month->id)->whereIn('employee_id', $accountant->employeesQuery()->select('id'))->count();
        }

        return view('financial.payroll.employees_list', compact('employees', 'month', 'facilitys', 'notes', 'stats', 'sort', 'direction'));
    }

    public function create(string $url_address)
    {
        $accountant = $this->accountant();
        $employee = $this->service->employeeFor($accountant, $url_address);
        abort_unless($employee, 404, 'الموظف غير موجود أو غير تابع لجهاتك.');

        try {
            $month = $this->service->activeMonth();
            $nominal = $this->service->calculator()->nominalSalary($employee);
        } catch (DomainException $e) {
            return to_route('payroll.employees_list')->with('error', $e->getMessage());
        }

        if (Payroll::where('employee_id', $employee->id)->where('financial_month_id', $month->id)->exists()) {
            return to_route('payroll.employees_list')->with('error', 'الراتب مضاف بالفعل لهذا الشهر.');
        }

        $expected = $this->service->calculator()->expectedAmounts($employee, $nominal);
        $payroll = null;
        $last = $employee->get_payroll_last_values;

        return view('financial.payroll.form', compact('employee', 'month', 'nominal', 'expected', 'payroll', 'last'));
    }

    public function store(PayrollRequest $request, string $url_address)
    {
        $accountant = $this->accountant();
        $employee = $this->service->employeeFor($accountant, $url_address);
        abort_unless($employee, 404, 'الموظف غير موجود أو غير تابع لجهاتك.');

        try {
            $this->service->store($accountant, $employee, $request->validated(), $request->overrides(), auth()->id());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return to_route('payroll.employees_list')->with('success', "تم حفظ راتب {$employee->full_name}.");
    }

    public function edit(string $url_address)
    {
        $accountant = $this->accountant();
        $payroll = $this->service->payrollFor($accountant, $url_address);
        abort_unless($payroll, 404, 'الراتب غير موجود أو غير تابع لجهاتك.');

        $employee = $accountant->employeesQuery()
            ->with(array_merge(PayrollCalculator::EMPLOYEE_RELATIONS, ['get_job_title', 'get_job_grade', 'get_career_stage']))
            ->findOrFail($payroll->employee_id);

        try {
            $month = $this->service->activeMonth();
            abort_unless((int) $payroll->financial_month_id === (int) $month->id, 403, 'يمكن تعديل رواتب الشهر الحالي فقط.');
            $nominal = $this->service->calculator()->nominalSalary($employee);
        } catch (DomainException $e) {
            return to_route('payroll.employees_list')->with('error', $e->getMessage());
        }

        $expected = $this->service->calculator()->expectedAmounts($employee, $nominal);
        $last = null;

        return view('financial.payroll.form', compact('employee', 'month', 'nominal', 'expected', 'payroll', 'last'));
    }

    public function update(PayrollRequest $request, string $url_address)
    {
        $accountant = $this->accountant();
        $payroll = $this->service->payrollFor($accountant, $url_address);
        abort_unless($payroll, 404);

        try {
            $this->service->update($accountant, $payroll, $request->validated(), $request->overrides(), auth()->id());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return to_route('payroll.employees_list')->with('success', 'تم تعديل الراتب.');
    }

    public function auto_fill(string $url_address)
    {
        $accountant = $this->accountant();
        $last = $this->service->payrollFor($accountant, $url_address);
        abort_unless($last, 404);

        try {
            $payroll = $this->service->autoFill($accountant, $last, auth()->id());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تمت إضافة الراتب من الشهر السابق (الاسمي والمخصصات المحسوبة حسب وضع الموظف الحالي). الصافي: ' . number_format($payroll->total_salary_amount));
    }

    public function add_all()
    {
        $accountant = $this->accountant();

        try {
            $result = $this->service->addAll($accountant, auth()->id());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = "تمت إضافة {$result['created']} راتب من الشهر السابق.";
        if ($result['skipped']) {
            $message .= " {$result['skipped']} موظف بدون راتب سابق يحتاج حساب يدوي.";
        }
        $redirect = back()->with('success', $message);

        return $result['failed'] ? $redirect->with('error', 'تعذّر: ' . implode(' | ', array_slice($result['failed'], 0, 10))) : $redirect;
    }

    public function show(string $url_address)
    {
        $accountant = $this->accountant();
        $payroll = $this->service->payrollFor($accountant, $url_address);
        abort_unless($payroll, 404, 'الراتب غير موجود أو غير تابع لجهاتك.');

        $payroll->load(['get_employee.get_job_title', 'get_employee.get_job_grade', 'get_employee.get_career_stage', 'get_facility', 'get_financial_month', 'get_user_create', 'get_user_update']);
        $isCurrent = (int) $payroll->financial_month_id === (int) optional(Payroll_Date::current())->id;

        return view('financial.payroll.show', compact('payroll', 'isCurrent'));
    }

    public function destroy(string $url_address)
    {
        $accountant = $this->accountant();
        $payroll = $this->service->payrollFor($accountant, $url_address);
        abort_unless($payroll, 404);

        try {
            $this->service->destroy($payroll);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return to_route('payroll.employees_list')->with('success', 'تم حذف الراتب.');
    }

    public function sum_payrolls(Request $request)
    {
        $accountant = $this->accountant();
        $months = Payroll_Date::orderByDesc('payroll_year')->orderByDesc('payroll_month')->get();
        $month = $request->filled('month_id') ? $months->firstWhere('id', (int) $request->month_id) : Payroll_Date::current();

        if ($request->boolean('print')) {
            $sums = $month ? $this->service->facilitySums($accountant, $month) : collect();

            return view('financial.payroll.sum_print', compact('sums', 'month', 'accountant'));
        }

        $rows = $month ? $this->service->facilityReport($accountant, $month) : collect();
        $view = in_array($request->view, ['allowances', 'deductions'], true) ? $request->view : 'summary';

        // الشهر السابق للمقارنة
        $previous = $month ? $months->first(fn ($m) => [$m->payroll_year, $m->payroll_month] < [$month->payroll_year, $month->payroll_month]) : null;
        $previousNet = $previous
            ? (int) Payroll::where('financial_month_id', $previous->id)->where('financial_accountent_id', $accountant->id)->sum('total_salary_amount')
            : null;

        return view('financial.payroll.sum', compact('rows', 'months', 'month', 'accountant', 'view', 'previous', 'previousNet'));
    }

    /** الرواتب مفصّلة بالموظفين: لجهة وحدة (facility_id) أو لكل جهات المحاسب. */
    public function facility_detail(Request $request)
    {
        $accountant = $this->accountant();
        $months = Payroll_Date::orderByDesc('payroll_year')->orderByDesc('payroll_month')->get();
        $month = $request->filled('month_id') ? $months->firstWhere('id', (int) $request->month_id) : Payroll_Date::current();
        abort_unless($month, 404, 'لا يوجد شهر مالي.');

        $facilitys = Facility::select('id', 'name')->where('facility_accountent_id', $accountant->id)->orderBy('name')->get();
        $facility = $request->filled('facility_id') ? Facility::find((int) $request->facility_id) : null;
        $view = in_array($request->view, ['allowances', 'deductions'], true) ? $request->view : 'summary';

        $query = $this->service->detailQuery($accountant, $month, $facility?->id, $request->search);
        $totals = $this->service->aggregate($query);

        $with = ['get_employee:id,job_number,full_name,job_grade_id,career_stage_id', 'get_employee.get_job_grade', 'get_employee.get_career_stage', 'get_facility:id,name'];
        $order = fn ($q) => $q->join('employees', 'employees.id', '=', 'payroll.employee_id')
            ->orderBy('payroll.facility_id')->orderBy('employees.full_name')->select('payroll.*');

        if ($request->boolean('print')) {
            $payrolls = $order((clone $query)->with($with))->get();

            return view('financial.payroll.detail_print', compact('payrolls', 'totals', 'month', 'facility', 'accountant'));
        }

        $payrolls = $order((clone $query)->with($with))->paginate(50)->withQueryString();

        // موظفين ما انحسب لهم راتب هالشهر (بنفس الفلتر)
        $pending = $accountant->employeesQuery()
            ->when($facility, fn ($q) => $q->whereRaw(Employee::PAYROLL_FACILITY_SQL . ' = ?', [$facility->id]))
            ->whereNotIn('id', Payroll::select('employee_id')->where('financial_month_id', $month->id))
            ->count();

        return view('financial.payroll.detail', compact('payrolls', 'totals', 'months', 'month', 'facilitys', 'facility', 'view', 'pending'));
    }

    public function exportCsv(Request $request)
    {
        $accountant = $this->accountant();
        $month = $request->filled('month_id') ? Payroll_Date::find($request->month_id) : Payroll_Date::current();
        if (!$month) {
            return back()->with('error', 'لا يوجد شهر مالي.');
        }

        $files = $this->service->exportPayrollsByBank($accountant, $month);
        if ($files->isEmpty()) {
            return back()->with('error', 'لا توجد رواتب للتصدير لهذا الشهر.');
        }
        if ($files->count() === 1) {
            return response()->download($files[0]['path'], $files[0]['filename'])->deleteFileAfterSend(true);
        }

        $zipName = sprintf('payroll_%d_%02d.zip', $month->payroll_year, $month->payroll_month);
        $zipPath = storage_path('app/exports/' . $zipName);
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'فشل إنشاء ملف ZIP.');
        }
        foreach ($files as $file) {
            $zip->addFile($file['path'], $file['filename']);
        }
        $zip->close();
        $files->each(fn ($f) => @unlink($f['path']));

        return response()->download($zipPath, $zipName)->deleteFileAfterSend(true);
    }

    public function employee_edit(string $url_address)
    {
        $accountant = $this->accountant();
        $employee = $accountant->employeesQuery()
            ->with(['get_job_title', 'get_job_grade', 'get_career_stage', 'get_academic_achievement', 'get_payroll_facility', 'get_facility'])
            ->where('url_address', $url_address)->first();
        abort_unless($employee, 404, 'الموظف غير موجود أو غير تابع لجهاتك.');

        $lookups = [
            'employee_status_id' => [Employee_Status::all(), 'employee_status'],
            'contract_type_id' => [Contract_Type::all(), 'contract_type'],
            'employment_type_id' => [Employment_Type::all(), 'employment_type'],
            'assignment_type_id' => [Assignment_Type::all(), 'assignment_type'],
            'scientific_title_stage_id' => [Scientific_Title_Stage::all(), 'scientific_title_stage'],
            'danager_provision_id' => [Danager_Provision::all(), 'danager_provision'],
            'university_service_id' => [University_Service::all(), 'university_service'],
            'marital_status_id' => [Marital_Status::all(), 'marital_status'],
            'children_count_id' => [Children_Count::all(), 'children_count'],
            'electric_shock_id' => [Electric_Shock::all(), 'electric_shock'],
            'security_guard_id' => [Security_Guard::all(), 'security_guard'],
            'night_watchman_id' => [Night_Watchman::all(), 'night_watchman'],
            'driver_allowance_id' => [Driver_Allowance::all(), 'driver_allowance'],
            'agricultural_risk_id' => [Agricultural_Risk::all(), 'agricultural_risk'],
        ];
        $bank_names = Bank_Name::where('is_active', true)->orderBy('name')->get();

        return view('financial.employee.edit', compact('employee', 'lookups', 'bank_names'));
    }

    public function employee_update(FinancialEmployeeRequest $request, string $url_address)
    {
        $accountant = $this->accountant();
        $employee = $accountant->employeesQuery()->where('url_address', $url_address)->first();
        abort_unless($employee, 404, 'الموظف غير موجود أو غير تابع لجهاتك.');

        $employee->update($request->validated());

        $month = Payroll_Date::current();
        $current = $month ? Payroll::where('employee_id', $employee->id)->where('financial_month_id', $month->id)->first() : null;

        return $current
            ? to_route('payroll.edit', $current->url_address)->with('success', 'تم حفظ بيانات الموظف. راجع الراتب بالقيم الجديدة واحفظه.')
            : to_route('payroll.create', $url_address)->with('success', 'تم حفظ بيانات الموظف.');
    }
}
