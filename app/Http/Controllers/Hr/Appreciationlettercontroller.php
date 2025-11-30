<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use App\Models\HR\AppreciationLetter;
use App\Services\EmployeeCalculation\AppreciationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AppreciationLetterController extends Controller
{
    protected AppreciationService $service;

    public function __construct()
    {
        $this->service = new AppreciationService();
    }

    /**
     * عرض قائمة كتب الشكر
     */
    public function index(Request $request)
    {
        $query = AppreciationLetter::with(['employees', 'criteria']);

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('year')) {
            $query->where('year', $request->year);
        }

        $letters = $query->orderBy('letter_date', 'desc')->paginate(20);

        return view('hr.appreciation_letters.index', compact('letters'));
    }

    /**
     * عرض صفحة إضافة كتاب شكر فردي
     */
    public function createIndividual()
    {
        $employees = Employee::select('id', 'full_name', 'job_number')->get();
        return view('hr.appreciation_letters.create_individual', compact('employees'));
    }

    /**
     * حفظ كتاب شكر فردي
     */
    public function storeIndividual(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'letter_number' => 'required|string|max:100',
            'letter_date' => 'required|date',
            'year' => 'required|integer',
            'employee_ids' => 'required|array|min:1',
            'employee_ids.*' => 'exists:employees,id',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $letter = $this->service->createIndividualLetter(
            $request->only(['title', 'letter_number', 'letter_date', 'year', 'notes']),
            $request->employee_ids
        );

        return redirect()->route('appreciation-letters.index')
            ->with('success', 'تم إضافة كتاب الشكر الفردي بنجاح');
    }

    /**
     * عرض صفحة إضافة كتاب شكر جماعي
     */
    public function createCollective()
    {
        $job_titles = \App\Models\Basic\Employee\Job_Title::all();
        $facilities = \App\Models\Basic\Facility\Facility::all();
        $employment_types = \App\Models\Basic\Employee\Employment_Type::all();
        $job_grades = \App\Models\Basic\Employee\Job_Grade::all();
        $genders = \App\Models\Basic\Employee\Gender::all();
        $contract_types = \App\Models\Basic\Employee\Contract_Type::all();

        return view('hr.appreciation_letters.create_collective', compact(
            'job_titles',
            'facilities',
            'employment_types',
            'job_grades',
            'genders',
            'contract_types'
        ));
    }

    /**
     * حفظ كتاب شكر جماعي
     */
    public function storeCollective(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'letter_number' => 'required|string|max:100',
            'letter_date' => 'required|date',
            'year' => 'required|integer',
            'criteria' => 'required|array|min:1',
            'criteria.*.type' => 'required|in:all,job_title,facility,employment_type,job_grade,gender,contract_type',
            'criteria.*.value' => 'nullable',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $letter = $this->service->createCollectiveLetter(
            $request->only(['title', 'letter_number', 'letter_date', 'year', 'notes']),
            $request->criteria
        );

        return redirect()->route('appreciation-letters.index')
            ->with('success', 'تم إضافة كتاب الشكر الجماعي بنجاح');
    }

    /**
     * عرض تفاصيل كتاب شكر
     */
    public function show($id)
    {
        $letter = AppreciationLetter::with(['employees', 'criteria'])->findOrFail($id);
        return view('hr.appreciation_letters.show', compact('letter'));
    }

    /**
     * حذف كتاب شكر
     */
    public function destroy($id)
    {
        $letter = AppreciationLetter::findOrFail($id);
        $letter->delete();

        return redirect()->route('appreciation-letters.index')
            ->with('success', 'تم حذف كتاب الشكر بنجاح');
    }

    /**
     * عرض كتب شكر موظف محدد
     */
    public function employeeLetters($employeeId, Request $request)
    {
        $employee = Employee::findOrFail($employeeId);
        
        $year = $request->get('year', now()->year);
        $letters = $this->service->getEmployeeAppreciationLetters($employee, $year);

        $effectiveMonths = min(count($letters), 3);

        return view('hr.appreciation_letters.employee_letters', compact(
            'employee',
            'letters',
            'year',
            'effectiveMonths'
        ));
    }
}
