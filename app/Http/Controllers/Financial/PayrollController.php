<?php

namespace App\Http\Controllers\Financial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Financial\FinancialEmployeeRequest;
use App\Http\Requests\Financial\PayrollRequest;
use App\Models\Basic\Employee\Academic_Achievement;
use App\Models\Basic\Employee\Agricultural_Risk;
use App\Models\Basic\Employee\Assignment_Type;
use App\Models\Basic\Employee\Bank_Name;
use App\Models\Basic\Employee\Career_Stage;
use App\Models\Basic\Employee\Children_Count;
use App\Models\Basic\Employee\Contract_Type;
use App\Models\Basic\Employee\Danager_Provision;
use App\Models\Basic\Employee\Driver_Allowance;
use App\Models\Basic\Employee\Electric_Shock;
use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Employee\Employee_Status;
use App\Models\Basic\Employee\Employment_Type;
use App\Models\Basic\Employee\Job_Grade;
use App\Models\Basic\Employee\Job_Title;
use App\Models\Basic\Employee\Marital_Status;
use App\Models\Basic\Employee\Night_Watchman;
use App\Models\Basic\Employee\Scientific_Title_Stage;
use App\Models\Basic\Employee\Security_Guard;
use App\Models\Basic\Employee\University_Service;
use App\Models\Basic\Facility\Facility;
use App\Models\Financial\Financial_Accountant;
use App\Models\Financial\Payroll;
use App\Models\Financial\Payroll_Date;
use App\Models\Financial\Salary_Scale;
use App\Services\Financial\Payroll_Services;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Yajra\DataTables\DataTables;

class PayrollController extends Controller
{

    public function index(Request $request)
    {
        // ajax response (DataTable DataSource)
        if ($request->ajax()) {
            $data = Payroll::select(['id', 'employee_id', 'url_address', 'payroll_month', 'net_salary', 'created_at'])
                ->with('get_employee:id,job_number,full_name,mother_full_name,bank_account,card_id')
                ->where('user_id_create', auth()->id());

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    return view('financial.payroll.action', compact(['row']));
                })
                ->rawColumns(['action'])
                ->make(true);
        }
        return view('financial.payroll.index');
    }

    public function employees_list(Request $request)
    {
        // Cache payroll date for 5 minutes
        $payroll_date = Cache::remember('latest_payroll_date', 300, function () {
            return Payroll_Date::latest()->first();
        });

        // Cache financial accountant for this user
        $financial_accountant = Cache::remember('financial_accountant_' . auth()->id(), 300, function () {
            return Financial_Accountant::where('user_id', auth()->id())->first();
        });

        if (!isset($financial_accountant)) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Access denied'], 403);
            }
            return view('financial.payroll.accessdenied', ['ip' => $request->ip()]);
        }

        // AJAX request for paginated data
        if ($request->ajax()) {
            if (isset($payroll_date) && $payroll_date->status == 'active') {
                $query = Employee::select([
                    'id',
                    'job_number',
                    'full_name',
                    'mother_full_name',
                    'salary_address_id',
                    'url_address',
                    'bank_account',
                    'children_count_id',
                    'marital_status_id',
                    'driver_allowance_id',
                    'agricultural_risk_id',
                    'electric_shock_id',
                    'University_service_id',
                    'danager_provision_id',
                    'night_watchman_id',
                    'security_guard_id',
                    'contract_type_id',
                    'assignment_type_id',
                    'job_grade_id',
                    'career_stage_id',
                    'academic_achievement_id',
                    'scientific_title_stage_id',
                    'nominal_salary',
                    'total_salary'
                ])
                ->with([
                    'get_payroll_facility:id,name,main_section_id',
                    'get_last_payroll:id,employee_id,financial_month_id,url_address,currency_difference_allowance_amount,Debit_increases_1_allowance_amount,Debit_increases_2_allowance_amount,Previous_salary_allowance_amount,Tuition_expenses_allowance_amount,Trustees_amount,implementation_mail_1_amount,implementation_mail_2_amount,implementation_mail_3_amount,implementation_mail_4_amount,implementation_mail_5_amount,implementation_mail_6_amount,implementation_mail_7_amount,implementation_mail_8_amount,implementation_mail_9_amount,implementation_mail_10_amount,implementation_mail_11_amount,implementation_mail_12_amount,implementation_mail_13_amount,implementation_mail_14_amount,implementation_mail_15_amount,implementation_mail_16_amount,implementation_mail_17_amount,implementation_mail_18_amount,implementation_mail_19_amount,implementation_mail_20_amount,implementation_mail_21_amount',
                    'get_payroll_last_values:id,employee_id,children_count_id,marital_status_id,driver_allowance_id,agricultural_risk_id,electric_shock_id,University_service_id,danager_provision_id,night_watchman_id,security_guard_id,contract_type_id,assignment_type_id,job_grade_id,career_stage_id,academic_achievement_id,scientific_title_stage_id,main_section_id'
                ])
                ->whereIn('salary_address_id', function ($query) use ($financial_accountant) {
                    $query->select('id')
                        ->from('facilitys')
                        ->where('facility_accountent_id', $financial_accountant->id);
                });

                // Apply facility filter
                if ($request->filled('facility_id')) {
                    $query->where('salary_address_id', $request->facility_id);
                }

                // Apply search filter
                if ($request->filled('search')) {
                    $search = $request->search;
                    $query->where(function ($q) use ($search) {
                        $q->where('full_name', 'like', "%{$search}%")
                          ->orWhere('job_number', 'like', "%{$search}%")
                          ->orWhere('bank_account', 'like', "%{$search}%");
                    });
                }

                // Apply sorting
                $sortField = $request->get('sort_field', 'full_name');
                $sortDirection = $request->get('sort_direction', 'asc');

                // Validate sort field to prevent SQL injection
                $allowedSortFields = ['job_number', 'full_name', 'bank_account'];
                if (in_array($sortField, $allowedSortFields)) {
                    $query->orderBy($sortField, $sortDirection);
                }

                $employees = $query->paginate($request->get('per_page', 25));

                return response()->json([
                    'data' => $employees->map(function ($employee) use ($payroll_date) {
                        // Generate color indicator
                        $hasPayroll = isset($employee->get_last_payroll->financial_month_id) &&
                                     $employee->get_last_payroll->financial_month_id == $payroll_date->id;
                        $color = $hasPayroll ? 'blue' : 'green';
                        $colorHtml = '<div class="flex"><svg width="40" height="40"><circle cx="20" cy="20" r="15" stroke="'.$color.'" stroke-width="4" fill="'.$color.'" /></svg></div>';

                        // Generate action buttons
                        $actionHtml = '<div class="flex">';
                        if (isset($employee->get_last_payroll->financial_month_id)) {
                            if ($payroll_date->id == $employee->get_last_payroll->financial_month_id) {
                                $actionHtml .= '<a href="'.route('payroll.edit', $employee->get_last_payroll->url_address).'" class="my-1 mx-1 view btn btn-warning">'.__('word.edit').'</a>';
                            } else {
                                $actionHtml .= '<a href="'.route('payroll.create', $employee->url_address).'" class="my-1 mx-1 view btn btn-success edit">'.__('word.recaclc').'</a>';
                                $actionHtml .= '<a href="'.route('payroll.auto_fill', $employee->get_last_payroll->url_address).'" class="my-1 mx-1 view btn btn-danger">'.__('word.auto_fill').'</a>';
                            }
                        } else {
                            $actionHtml .= '<a href="'.route('payroll.create', $employee->url_address).'" class="my-1 mx-1 view btn btn-success edit">'.__('word.recaclc').'</a>';
                        }
                        $actionHtml .= '</div>';

                        // Generate notes
                        $noteHtml = '';
                        if (isset($employee->get_last_payroll) && isset($employee->get_payroll_last_values)) {
                            $notes = [];
                            if ($employee->get_payroll_last_values->children_count_id != $employee->children_count_id) $notes[] = __('word.children_count_id');
                            if ($employee->get_payroll_last_values->main_section_id != $employee->get_payroll_facility->main_section_id) $notes[] = __('word.note_main_section_id');
                            if ($employee->get_payroll_last_values->marital_status_id != $employee->marital_status_id) $notes[] = __('word.marital_status_id');
                            if ($employee->get_payroll_last_values->driver_allowance_id != $employee->driver_allowance_id) $notes[] = __('word.driver_allowance_id');
                            if ($employee->get_payroll_last_values->agricultural_risk_id != $employee->agricultural_risk_id) $notes[] = __('word.agricultural_risk_id');
                            if ($employee->get_payroll_last_values->electric_shock_id != $employee->electric_shock_id) $notes[] = __('word.electric_shock_id');
                            if ($employee->get_payroll_last_values->University_service_id != $employee->University_service_id) $notes[] = __('word.University_service_id');
                            if ($employee->get_payroll_last_values->danager_provision_id != $employee->danager_provision_id) $notes[] = __('word.danager_provision_id');
                            if ($employee->get_payroll_last_values->night_watchman_id != $employee->night_watchman_id) $notes[] = __('word.night_watchman_id');
                            if ($employee->get_payroll_last_values->security_guard_id != $employee->security_guard_id) $notes[] = __('word.security_guard_id');
                            if ($employee->get_payroll_last_values->contract_type_id != $employee->contract_type_id) $notes[] = __('word.note_contract_type_id');
                            if ($employee->get_payroll_last_values->assignment_type_id != $employee->assignment_type_id) $notes[] = __('word.assignment_type_id');
                            if ($employee->get_payroll_last_values->job_grade_id != $employee->job_grade_id) $notes[] = __('word.note_job_grade_id');
                            if ($employee->get_payroll_last_values->career_stage_id != $employee->career_stage_id) $notes[] = __('word.note_career_stage_id');
                            if ($employee->get_payroll_last_values->academic_achievement_id != $employee->academic_achievement_id) $notes[] = __('word.academic_achievement_id');
                            if ($employee->get_payroll_last_values->scientific_title_stage_id != $employee->scientific_title_stage_id) $notes[] = __('word.scientific_title_stage_id');

                            $allowanceSum = $employee->get_last_payroll->currency_difference_allowance_amount +
                                          $employee->get_last_payroll->Debit_increases_1_allowance_amount +
                                          $employee->get_last_payroll->Debit_increases_2_allowance_amount +
                                          $employee->get_last_payroll->Previous_salary_allowance_amount +
                                          $employee->get_last_payroll->Tuition_expenses_allowance_amount +
                                          $employee->get_last_payroll->Trustees_amount;
                            if ($allowanceSum != 0) $notes[] = __('word.note_allowance');

                            $mailSum = $employee->get_last_payroll->implementation_mail_1_amount +
                                      $employee->get_last_payroll->implementation_mail_2_amount +
                                      $employee->get_last_payroll->implementation_mail_3_amount +
                                      $employee->get_last_payroll->implementation_mail_4_amount +
                                      $employee->get_last_payroll->implementation_mail_5_amount +
                                      $employee->get_last_payroll->implementation_mail_6_amount +
                                      $employee->get_last_payroll->implementation_mail_7_amount +
                                      $employee->get_last_payroll->implementation_mail_8_amount +
                                      $employee->get_last_payroll->implementation_mail_9_amount +
                                      $employee->get_last_payroll->implementation_mail_10_amount +
                                      $employee->get_last_payroll->implementation_mail_11_amount +
                                      $employee->get_last_payroll->implementation_mail_12_amount +
                                      $employee->get_last_payroll->implementation_mail_13_amount +
                                      $employee->get_last_payroll->implementation_mail_14_amount +
                                      $employee->get_last_payroll->implementation_mail_15_amount +
                                      $employee->get_last_payroll->implementation_mail_16_amount +
                                      $employee->get_last_payroll->implementation_mail_17_amount +
                                      $employee->get_last_payroll->implementation_mail_18_amount +
                                      $employee->get_last_payroll->implementation_mail_19_amount +
                                      $employee->get_last_payroll->implementation_mail_20_amount +
                                      $employee->get_last_payroll->implementation_mail_21_amount;
                            if ($mailSum != 0) $notes[] = __('word.implementation');

                            $noteHtml = implode('<br>', array_map(fn($n) => '<div>'.$n.'</div>', $notes));
                        }

                        return [
                            'id' => $employee->id,
                            'job_number' => $employee->job_number,
                            'full_name' => $employee->full_name,
                            'bank_account' => $employee->bank_account,
                            'facility_name' => $employee->get_payroll_facility->name ?? '',
                            'nominal_salary' => $employee->nominal_salary ?? 0,
                            'total_salary' => $employee->total_salary ?? 0,
                            'url_address' => $employee->url_address,
                            'color_html' => $colorHtml,
                            'action_html' => $actionHtml,
                            'note_html' => $noteHtml,
                        ];
                    }),
                    'pagination' => [
                        'total' => $employees->total(),
                        'per_page' => $employees->perPage(),
                        'current_page' => $employees->currentPage(),
                        'last_page' => $employees->lastPage(),
                        'from' => $employees->firstItem(),
                        'to' => $employees->lastItem(),
                    ]
                ]);
            }

            return response()->json(['data' => [], 'pagination' => ['total' => 0]]);
        }

        // Regular page load
        $facilitys = Cache::remember('facilities_' . $financial_accountant->id, 300, function () use ($financial_accountant) {
            return Facility::select('id', 'name')->where('facility_accountent_id', $financial_accountant->id)->get();
        });

        return view('financial.payroll.employees_list', compact('payroll_date', 'facilitys'));
    }

    public function create($url_address, Request $request)
    {
        // Use cached financial accountant
        $financial_accountant = Cache::remember('financial_accountant_' . auth()->id(), 300, function () {
            return Financial_Accountant::where('user_id', auth()->id())->first();
        });

        if (!isset($financial_accountant)) {
            return view('financial.payroll.accessdenied', ['ip' => $request->ip()]);
        }

        // get employee with relationships using subquery - avoid N+1
        $employee = Employee::with([
            'get_job_title',
            'get_contract_type',
            'get_electric_shock',
            'get_university_service',
            'get_academic_achievement',
            'get_assignment_type',
            'get_danager_provision',
            'get_payroll_facility',
            'get_payroll_facility.get_main_section_id',
            'get_scientific_title_stage',
            'get_marital_status',
            'get_children_count',
            'get_security_guard',
            'get_night_watchman',
            'get_agricultural_risk',
            'get_driver_allowance',
            'get_payroll_last_values',
        ])
            ->where('url_address', $url_address)
            ->whereIn('salary_address_id', function ($query) use ($financial_accountant) {
                $query->select('id')
                    ->from('facilitys')
                    ->where('facility_accountent_id', $financial_accountant->id);
            })
            ->first();

        // if employee related to facility[] exist show view else access denied.
        if (!isset($employee)) {
            return view('financial.payroll.accessdenied', ['ip' => $request->ip()]);
        }

        // get nominal salary value based on current job grade and career stage
        $salary_scale = Cache::remember(
            'salary_scale_' . $employee->job_grade_id . '_' . $employee->career_stage_id,
            3600,
            function () use ($employee) {
                return Salary_Scale::where('job_grade_id', $employee->job_grade_id)
                    ->where('career_stage_id', $employee->career_stage_id)
                    ->first();
            }
        );

        // get last financial month (cached)
        $payroll_date = Cache::remember('latest_payroll_date', 300, function () {
            return Payroll_Date::latest()->first();
        });

        return view('financial.payroll.create', compact(['employee', 'payroll_date', 'salary_scale', 'financial_accountant']));
    }

    public function store(PayrollRequest $request, Payroll_Services $service)
    {
        try {
            $service->store($request);
        } catch (\Exception $ex) {
            return redirect()->route('payroll.employees_list')
                ->with('failure', $ex->getMessage());
        }
        return redirect()->route('payroll.employees_list')
            ->with('success', 'تمت أضافة الراتب بنجاح ');
    }

    public function auto_fill($url_address, Payroll_Services $service)
    {
        $service->auto_fill($url_address);
        return redirect()->route('payroll.employees_list')
            ->with('success', 'تمت اضافة بيانات الراتب بنجاح  (راتب الشهر السابق) ');

    }

    public function add_all(Payroll_Services $service)
    {
        $service->add_all();
        return redirect()->route('payroll.employees_list')
            ->with('success', 'تم اضافة رواتب الشهر السابق لكل الموظفيين');

    }

    public function show($url_address, Request $request)
    {
        // get payroll for related user with necessary relationships
        $payroll = Payroll::with('get_employee:id,job_number,full_name,mother_full_name')
            ->where('url_address', $url_address)
            ->where('user_id_create', auth()->id())
            ->first();

        if (!isset($payroll)) {
            return view('financial.payroll.accessdenied', ['ip' => $request->ip()]);
        }

        return view('financial.payroll.show', compact('payroll'));
    }

    public function sum_payrolls(Payroll_Services $service, Request $request)
    {
        try {
            $payrolls = $service->sum_payrolls();
        } catch (\Exception $ex) {
            return view('financial.payroll.accessdenied', ['ip' => $request->ip()]);
        }
        return view('financial.payroll.sum', compact('payrolls'));
    }

    public function edit($url_address, Request $request)
    {
        // Use cached payroll date
        $payroll_date = Cache::remember('latest_payroll_date', 300, function () {
            return Payroll_Date::latest()->first();
        });

        $payroll = Payroll::where('url_address', $url_address)
            ->where('user_id_create', auth()->id())
            ->first();

        if (!isset($payroll) || $payroll_date->id != $payroll->financial_month_id) {
            return view('financial.payroll.accessdenied', ['ip' => $request->ip()]);
        }

        $employee = Employee::with([
            'get_job_title',
            'get_contract_type',
            'get_electric_shock',
            'get_university_service',
            'get_academic_achievement',
            'get_assignment_type',
            'get_danager_provision',
            'get_payroll_facility',
            'get_payroll_facility.get_main_section_id',
            'get_scientific_title_stage',
            'get_marital_status',
            'get_children_count',
            'get_security_guard',
            'get_night_watchman',
            'get_agricultural_risk',
            'get_driver_allowance',
        ])->where('id', $payroll->employee_id)->first();

        $salary_scale = Cache::remember(
            'salary_scale_' . $employee->job_grade_id . '_' . $employee->career_stage_id,
            3600,
            function () use ($employee) {
                return Salary_Scale::where('job_grade_id', $employee->job_grade_id)
                    ->where('career_stage_id', $employee->career_stage_id)
                    ->first();
            }
        );

        return view('financial.payroll.edit', compact(['payroll', 'employee', 'payroll_date', 'salary_scale']));
    }

    public function update(PayrollRequest $request, $url_address, Payroll_Services $service)
    {
        $service->update($request, $url_address);
        // Notify related users
        return redirect()->route('payroll.employees_list')
            ->with('success', 'تمت تعديل بيانات الراتب بنجاح ');
    }

    public function employee_edit(string $url_address, Request $request)
    {
        //get employee
        $employee = Employee::where('url_address', $url_address)->first();

        if (!isset($employee)) {
            return view('financial.payroll.accessdenied', ['ip' => $request->ip()]);
        }

        // Cache all reference data for 1 hour (3600 seconds) - these rarely change
        $contract_types = Cache::remember('contract_types', 3600, fn() => Contract_Type::all());
        $employee_statuss = Cache::remember('employee_statuss', 3600, fn() => Employee_Status::all());
        $employment_types = Cache::remember('employment_types', 3600, fn() => Employment_Type::all());
        $assignment_types = Cache::remember('assignment_types', 3600, fn() => Assignment_Type::all());
        $danager_provisions = Cache::remember('danager_provisions', 3600, fn() => Danager_Provision::all());
        $scientific_title_stages = Cache::remember('scientific_title_stages', 3600, fn() => Scientific_Title_Stage::all());
        $job_titles = Cache::remember('job_titles', 3600, fn() => Job_Title::all());
        $job_grades = Cache::remember('job_grades', 3600, fn() => Job_Grade::all());
        $career_stages = Cache::remember('career_stages', 3600, fn() => Career_Stage::all());
        $university_services = Cache::remember('university_services', 3600, fn() => University_Service::all());
        $electric_shocks = Cache::remember('electric_shocks', 3600, fn() => Electric_Shock::all());
        $security_guards = Cache::remember('security_guards', 3600, fn() => Security_Guard::all());
        $night_watchmans = Cache::remember('night_watchmans', 3600, fn() => Night_Watchman::all());
        $driver_allowances = Cache::remember('driver_allowances', 3600, fn() => Driver_Allowance::all());
        $agricultural_risks = Cache::remember('agricultural_risks', 3600, fn() => Agricultural_Risk::all());
        $marital_statuss = Cache::remember('marital_statuss', 3600, fn() => Marital_Status::all());
        $academic_achievements = Cache::remember('academic_achievements', 3600, fn() => Academic_Achievement::all());
        $children_counts = Cache::remember('children_counts', 3600, fn() => Children_Count::all());
        $bank_names = Cache::remember('bank_names', 3600, fn() => Bank_Name::where('is_active', true)->orderBy('name')->get());

        return view('financial.employee.edit', compact([
            'employee',
            'children_counts',
            'contract_types',
            'employee_statuss',
            'employment_types',
            'assignment_types',
            'scientific_title_stages',
            'job_titles',
            'job_grades',
            'career_stages',
            'marital_statuss',
            'academic_achievements',
            'danager_provisions',
            'university_services',
            'electric_shocks',
            'security_guards',
            'night_watchmans',
            'driver_allowances',
            'agricultural_risks',
            'bank_names',
        ]));
    }
    public function employee_update(FinancialEmployeeRequest $request, string $url_address)
    {
        // Update employee data
        Employee::where('url_address', $url_address)->update($request->validated());

        // get current financial month (cached)
        $payroll_date = Cache::remember('latest_payroll_date', 300, function () {
            return Payroll_Date::latest()->first();
        });

        $employee = Employee::where('url_address', $url_address)
            ->with('get_last_payroll:employee_id,payroll_month,url_address')
            ->first();

        if (isset($employee->get_last_payroll) && $employee->get_last_payroll->payroll_month == $payroll_date->payroll_month) {
            return to_route('payroll.edit', $employee->get_last_payroll->url_address);
        }

        return to_route('payroll.create', $url_address);
    }

    public function exportCsv(Request $request, Payroll_Services $service)
    {
        try {
            // Get financial month ID from request or use latest
            $financial_month_id = $request->input('financial_month_id');

            // Export payrolls by bank
            $exportedFiles = $service->exportPayrollsByBank($financial_month_id);

            if ($exportedFiles->isEmpty()) {
                return redirect()->back()
                    ->with('failure', 'لا توجد رواتب للتصدير');
            }

            // If only one file, download it directly
            if ($exportedFiles->count() === 1) {
                $file = $exportedFiles->first();
                return response()->download($file['path'], $file['filename'])->deleteFileAfterSend(true);
            }

            // If multiple files, create a ZIP archive
            $zipPath = storage_path('app/exports/payroll_' . date('Y_m_d_His') . '.zip');
            $zip = new \ZipArchive();

            if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
                foreach ($exportedFiles as $file) {
                    $zip->addFile($file['path'], $file['filename']);
                }
                $zip->close();

                // Delete individual CSV files
                foreach ($exportedFiles as $file) {
                    if (file_exists($file['path'])) {
                        unlink($file['path']);
                    }
                }

                return response()->download($zipPath, 'payroll_export_' . date('Y_m_d_His') . '.zip')
                    ->deleteFileAfterSend(true);
            }

            return redirect()->back()
                ->with('failure', 'فشل في إنشاء ملف ZIP');

        } catch (\Exception $ex) {
            return redirect()->back()
                ->with('failure', 'خطأ في التصدير: ' . $ex->getMessage());
        }
    }

}
