<?php

namespace App\Http\Controllers\Financial;

use App\Http\Controllers\Controller;
use App\Models\Financial\Financial_Accountant;
use App\Models\Financial\Payroll;
use App\Models\Financial\Payroll_Date;

/** لوحة تحكم الحسابات والرواتب. */
class FinancialController extends Controller
{
    public function index()
    {
        $month = Payroll_Date::current();
        $accountant = Financial_Accountant::forUser(auth()->id());

        $stats = null;
        if ($accountant) {
            $stats = [
                'facilities' => $accountant->get_facility()->count(),
                'employees' => $accountant->employeesQuery()->count(),
                'done' => $month ? Payroll::where('financial_month_id', $month->id)->whereIn('employee_id', $accountant->employeesQuery()->select('id'))->count() : 0,
                'net' => $month ? (int) Payroll::where('financial_month_id', $month->id)->where('financial_accountent_id', $accountant->id)->sum('total_salary_amount') : 0,
            ];
        }

        return view('financial.index', compact('month', 'accountant', 'stats'));
    }
}
