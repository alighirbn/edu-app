<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use Illuminate\Http\Request;

class EmployeeSearchController extends Controller
{
    /**
     * بحث عن الموظفين - AJAX
     */
    public function search(Request $request)
    {
        $query = $request->get('q', '');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $employees = Employee::query()
            ->where(function ($q) use ($query) {
                $q->where('full_name', 'LIKE', "%{$query}%")
                    ->orWhere('job_number', 'LIKE', "%{$query}%");
            })
            ->with(['get_job_title', 'get_job_grade'])
            ->limit(20)
            ->get()
            ->map(function ($employee) {
                return [
                    'id' => $employee->id,
                    'full_name' => $employee->full_name,
                    'job_number' => $employee->job_number,
                    'text' => $employee->full_name . ' (' . $employee->job_number . ')',
                    'job_title' => $employee->get_job_title?->job_title,
                    'job_grade' => $employee->get_job_grade?->job_grade,
                ];
            });

        return response()->json($employees);
    }

    /**
     * جلب تفاصيل موظف محدد
     */
    public function getEmployee($id)
    {
        $employee = Employee::with([
            'get_job_title',
            'get_job_grade',
            'get_career_stage',
            'get_facility'
        ])->findOrFail($id);

        return response()->json([
            'id' => $employee->id,
            'full_name' => $employee->full_name,
            'job_number' => $employee->job_number,
            'job_title' => $employee->get_job_title?->job_title,
            'job_grade' => $employee->get_job_grade?->job_grade,
            'career_stage' => $employee->get_career_stage?->career_stage,
            'facility' => $employee->get_facility?->facility_name,
        ]);
    }
}
