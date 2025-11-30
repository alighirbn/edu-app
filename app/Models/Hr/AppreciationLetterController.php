<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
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
     * عرض جميع كتب الشكر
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

        return response()->json($letters);
    }

    /**
     * إضافة كتاب شكر فردي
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
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $letter = $this->service->createIndividualLetter(
            $request->only(['title', 'letter_number', 'letter_date', 'year', 'notes']),
            $request->employee_ids
        );

        return response()->json([
            'success' => true,
            'message' => 'تم إضافة كتاب الشكر الفردي بنجاح',
            'data' => $letter,
        ], 201);
    }

    /**
     * إضافة كتاب شكر جماعي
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
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $letter = $this->service->createCollectiveLetter(
            $request->only(['title', 'letter_number', 'letter_date', 'year', 'notes']),
            $request->criteria
        );

        return response()->json([
            'success' => true,
            'message' => 'تم إضافة كتاب الشكر الجماعي بنجاح',
            'data' => $letter,
        ], 201);
    }

    /**
     * عرض كتاب شكر محدد
     */
    public function show($id)
    {
        $letter = AppreciationLetter::with(['employees', 'criteria'])->findOrFail($id);

        return response()->json($letter);
    }

    /**
     * حذف كتاب شكر
     */
    public function destroy($id)
    {
        $letter = AppreciationLetter::findOrFail($id);
        $letter->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف كتاب الشكر بنجاح',
        ]);
    }

    /**
     * الحصول على كتب شكر موظف محدد
     */
    public function getEmployeeLetters($employeeId, Request $request)
    {
        $employee = \App\Models\Basic\Employee\Employee::findOrFail($employeeId);
        
        $year = $request->get('year');
        $letters = $this->service->getEmployeeAppreciationLetters($employee, $year);

        return response()->json([
            'employee_id' => $employeeId,
            'employee_name' => $employee->full_name,
            'year' => $year,
            'letters' => $letters,
            'total_count' => count($letters),
            'effective_months' => min(count($letters), 3),
        ]);
    }
}
