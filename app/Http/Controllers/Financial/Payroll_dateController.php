<?php

namespace App\Http\Controllers\Financial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Financial\Payroll_DateRequest;
use App\Models\Financial\Payroll;
use App\Models\Financial\Payroll_Date;

class Payroll_DateController extends Controller
{
    public function index()
    {
        $months = Payroll_Date::with(['get_user_create:id,name'])
            ->withCount(['payrolls'])
            ->orderByDesc('payroll_year')->orderByDesc('payroll_month')
            ->paginate(24);
        $current = Payroll_Date::current();

        return view('financial.payroll_date.index', compact('months', 'current'));
    }

    public function create()
    {
        $latest = Payroll_Date::current();
        $payroll_date = new Payroll_Date([
            'payroll_year' => $latest ? ($latest->payroll_month == 12 ? $latest->payroll_year + 1 : $latest->payroll_year) : (int) date('Y'),
            'payroll_month' => $latest ? ($latest->payroll_month % 12) + 1 : (int) date('n'),
            'status' => 'active',
        ]);

        return view('financial.payroll_date.form', compact('payroll_date'));
    }

    public function store(Payroll_DateRequest $request)
    {
        Payroll_Date::create($request->validated());

        return to_route('payroll_date.index')->with('success', 'تمت إضافة الشهر المالي.');
    }

    public function show(string $url_address)
    {
        return to_route('payroll_date.edit', $url_address);
    }

    public function edit(string $url_address)
    {
        $payroll_date = Payroll_Date::where('url_address', $url_address)->firstOrFail();

        return view('financial.payroll_date.form', compact('payroll_date'));
    }

    public function update(Payroll_DateRequest $request, string $url_address)
    {
        $payroll_date = Payroll_Date::where('url_address', $url_address)->firstOrFail();

        $changesPeriod = $payroll_date->payroll_year != $request->payroll_year || $payroll_date->payroll_month != $request->payroll_month;
        if ($changesPeriod && Payroll::where('financial_month_id', $payroll_date->id)->exists()) {
            return back()->withInput()->with('error', 'لا يمكن تغيير السنة/الشهر لأن عليه رواتب محفوظة. يمكنك تغيير الحالة فقط.');
        }

        $payroll_date->update($request->validated());

        return to_route('payroll_date.index')->with('success', 'تم تعديل الشهر المالي.');
    }

    public function destroy(string $url_address)
    {
        $payroll_date = Payroll_Date::where('url_address', $url_address)->firstOrFail();

        if (Payroll::where('financial_month_id', $payroll_date->id)->exists()) {
            return back()->with('error', 'لا يمكن حذف شهر عليه رواتب. أغلقه بدلاً من الحذف.');
        }

        $payroll_date->delete();

        return to_route('payroll_date.index')->with('success', 'تم حذف الشهر المالي.');
    }
}
