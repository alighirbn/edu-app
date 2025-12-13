<?php

namespace App\Http\Controllers\Basic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Basic\EmployeeRequest;
use App\Models\Basic\Employee\Academic_Achievement;
use App\Models\Basic\Employee\Assignment_Type;
use App\Models\Basic\Employee\Career_Stage;
use App\Models\Basic\Employee\Children_Count;
use App\Models\Basic\Employee\Contract_Type;
use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Employee\Employee_Status;
use App\Models\Basic\Employee\Employment_Type;
use App\Models\Basic\Employee\Gender;
use App\Models\Basic\Employee\Job_Grade;
use App\Models\Basic\Employee\Job_Title;
use App\Models\Basic\Employee\Marital_Status;
use App\Models\Basic\Employee\Mother_Language;
use App\Models\Basic\Employee\Nationality;
use App\Models\Basic\Employee\Political_Dismissal_Type;
use App\Models\Basic\Employee\Scientific_Title_Stage;
use App\Models\Basic\Employee\Teaching_Specialization;
use App\Models\User;
use App\Models\YesNo;
use App\Notifications\Employee\EmployeeCreatedNotify;
use App\Notifications\Employee\EmployeeUpdateNotify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class EmployeeController extends Controller
{

    public function search(Request $request)
    {
        $query = $request->input('query');
        $employees = Employee::where('full_name', 'like', "%{$query}%")
            ->orWhere('job_number', 'like', "%{$query}%")
            ->orWhere('mother_full_name', 'like', "%{$query}%")
            ->select('id', 'full_name', 'job_number', 'mother_full_name')
            ->get();
        return response()->json($employees);
    }
    public function cache()
    {

        $employees = Employee::select('id', 'full_name', 'job_number', 'mother_full_name')
            ->get();
        return response()->json($employees);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Employee::with(['get_job_title', 'get_facility', 'get_employee_status']);

        // Search functionality
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('job_number', 'like', "%{$search}%")
                  ->orWhere('mother_full_name', 'like', "%{$search}%")
                  ->orWhere('employee_phone_number', 'like', "%{$search}%")
                  ->orWhere('employee_email', 'like', "%{$search}%");
            });
        }

        // Pagination
        $employees = $query->orderBy('created_at', 'desc')->paginate(15);

        return view('basic.employee.index', compact('employees'));
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Get all required data for dropdowns
        $data = $this->getFormData();

        return view('basic.employee.create', $data);
    }

    /**
     * Get all form data for create/edit views
     */
    private function getFormData()
    {
        return [
            'contract_types' => Contract_Type::all(),
            'employee_statuss' => Employee_Status::all(),
            'employment_types' => Employment_Type::all(),
            'assignment_types' => Assignment_Type::all(),
            'nationalitys' => Nationality::all(),
            'mother_languages' => Mother_Language::all(),
            'genders' => Gender::all(),
            'scientific_title_stages' => Scientific_Title_Stage::all(),
            'job_titles' => Job_Title::all(),
            'job_grades' => Job_Grade::all(),
            'career_stages' => Career_Stage::all(),
            'teaching_specializations' => Teaching_Specialization::all(),
            'political_dismissal_types' => Political_Dismissal_Type::all(),
            'marital_statuss' => Marital_Status::all(),
            'academic_achievements' => Academic_Achievement::all(),
            'children_counts' => Children_Count::all(),
            'yesnos' => YesNo::all(),
            'facilities' => \App\Models\Basic\Facility\Facility::all(),
            'spouse_jobs' => \App\Models\Basic\Employee\Spouse_Job::all(),
            'driver_allowances' => \App\Models\Basic\Employee\Driver_Allowance::all(),
            'agricultural_risks' => \App\Models\Basic\Employee\Agricultural_Risk::all(),
            'electric_shocks' => \App\Models\Basic\Employee\Electric_Shock::all(),
            'university_services' => \App\Models\Basic\Employee\University_Service::all(),
            'night_watchmans' => \App\Models\Basic\Employee\Night_Watchman::all(),
            'security_guards' => \App\Models\Basic\Employee\Security_Guard::all(),
            'danager_provisions' => \App\Models\Basic\Employee\Danager_Provision::all(),
        ];
    }

    /**
     * Store a newly created employee in storage.
     */
    public function store(EmployeeRequest $request)
    {
        // insert the user input into model and lareval insert it into the database.
        Employee::create($request->validated());

        // Notify related users
        Notification::send(User::all(), new EmployeeCreatedNotify($request));

        //inform the user
        return redirect()->route('employee.index')
            ->with('success', 'تمت أضافة الموظف بنجاح ');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $url_address)
    {
        $employee = Employee::where('url_address', '=', $url_address)->first();
        if (isset($employee)) {
            return view('basic.employee.show', compact('employee'));
        } else {
            $ip = $this->getIPAddress();
            return view('basic.employee.accessdenied', ['ip' => $ip]);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $url_address)
    {
        $employee = Employee::where('url_address', $url_address)->first();

        if (!isset($employee)) {
            $ip = $this->getIPAddress();
            return view('basic.employee.accessdenied', ['ip' => $ip]);
        }

        $data = $this->getFormData();
        $data['employee'] = $employee;

        return view('basic.employee.edit', $data);
    }

    /**
     * Update the specified employee in storage.
     */
    public function update(EmployeeRequest $request, string $url_address)
    {

        // insert the user input into model and lareval insert it into the database.
        Employee::where('url_address', $url_address)->update($request->validated());
        // Notify related users
        Notification::send(User::all(), new EmployeeUpdateNotify($request));
        //inform the user
        return redirect()->route('employee.index')
            ->with('success', 'تمت تعديل بيانات الموظف بنجاح ');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $url_address)
    {
        $affected = Employee::where('url_address', $url_address)->delete();
        return redirect()->route('employee.index')
            ->with('success', 'تمت حذف بيانات الموظف بنجاح ');
    }
    /**
     * Download employees as CSV
     */
    public function download()
    {
        $employees = Employee::all();
        $filename = "employees_" . date('Y-m-d') . ".csv";

        $headers = [
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=' . $filename,
            'Expires' => '0',
            'Pragma' => 'public'
        ];

        $callback = function() use ($employees) {
            $handle = fopen('php://output', 'w');

            // Add CSV headers
            fputcsv($handle, [
                'ID',
                'Job Number',
                'Full Name',
                'Mother Full Name',
                'Date of Birth',
                'Phone',
                'Email',
                'Job Title',
                'Created At'
            ]);

            // Add data rows
            foreach ($employees as $employee) {
                fputcsv($handle, [
                    $employee->id,
                    $employee->job_number,
                    $employee->full_name,
                    $employee->mother_full_name,
                    $employee->date_of_birth,
                    $employee->employee_phone_number,
                    $employee->employee_email,
                    $employee->get_job_title->job_title ?? '',
                    $employee->created_at
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
    public function getIPAddress()
    {
        //whether ip is from the share internet
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        }
        //whether ip is from the proxy
        elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        }
        //whether ip is from the remote address
        else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        return $ip;
    }
}
