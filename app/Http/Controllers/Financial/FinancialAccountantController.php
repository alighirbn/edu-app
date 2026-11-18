<?php

namespace App\Http\Controllers\Financial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Financial\FinancialAccountantRequest;
use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Facility\Facility;
use App\Models\Department;
use App\Models\Financial\Financial_Accountant;
use App\Models\Financial\Payroll;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinancialAccountantController extends Controller
{
    public function index(Request $request)
    {
        $accountants = Financial_Accountant::with(['get_user:id,name', 'get_department'])
            ->withCount('get_facility')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', "%{$request->search}%"))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('financial.financial_accountant.index', compact('accountants'));
    }

    public function create()
    {
        return $this->form(new Financial_Accountant(['status' => 'active']));
    }

    public function store(FinancialAccountantRequest $request)
    {
        DB::transaction(function () use ($request) {
            $accountant = Financial_Accountant::create($request->safe()->except('facility'));
            $this->syncFacilities($accountant, $request->validated('facility', []));
        });

        return to_route('financial_accountant.index')->with('success', 'تمت إضافة المحاسب.');
    }

    public function show(string $url_address)
    {
        $financial_accountant = Financial_Accountant::with(['get_user', 'get_department', 'get_user_create', 'get_user_update'])
            ->where('url_address', $url_address)->firstOrFail();
        $facilitys = Facility::with(['get_facility_type_id', 'get_facility_parent_id'])
            ->where('facility_accountent_id', $financial_accountant->id)
            ->orderBy('name')->get();
        // عدد الموظفين لكل جهة حسب جهة الراتب (عنوان الراتب، وإلا جهة الملاك)
        $employeeCounts = $financial_accountant->employeesQuery()
            ->selectRaw(Employee::PAYROLL_FACILITY_SQL . ' as payroll_facility_id, COUNT(*) as total')
            ->groupBy('payroll_facility_id')
            ->pluck('total', 'payroll_facility_id');

        return view('financial.financial_accountant.show', compact('financial_accountant', 'facilitys', 'employeeCounts'));
    }

    public function edit(string $url_address)
    {
        return $this->form(Financial_Accountant::where('url_address', $url_address)->firstOrFail());
    }

    public function update(FinancialAccountantRequest $request, string $url_address)
    {
        $accountant = Financial_Accountant::where('url_address', $url_address)->firstOrFail();

        DB::transaction(function () use ($request, $accountant) {
            $accountant->update($request->safe()->except('facility'));
            $this->syncFacilities($accountant, $request->validated('facility', []));
        });

        return to_route('financial_accountant.index')->with('success', 'تم تعديل بيانات المحاسب.');
    }

    public function destroy(string $url_address)
    {
        $accountant = Financial_Accountant::where('url_address', $url_address)->firstOrFail();

        if (Payroll::where('financial_accountent_id', $accountant->id)->exists()) {
            return back()->with('error', 'لا يمكن حذف محاسب عليه رواتب محفوظة. عطّله بدلاً من الحذف.');
        }

        DB::transaction(function () use ($accountant) {
            Facility::where('facility_accountent_id', $accountant->id)->update(['facility_accountent_id' => null]);
            $accountant->delete();
        });

        return to_route('financial_accountant.index')->with('success', 'تم حذف المحاسب وتحرير جهاته.');
    }

    private function form(Financial_Accountant $financial_accountant)
    {
        $users = User::role('accountant')->orderBy('name')->get(['id', 'name']);
        $departments = Department::all();
        // الجهات الحرّة + جهات هذا المحاسب
        $facilitys = Facility::with(['get_facility_type_id', 'get_facility_parent_id:id,name'])
            ->where(fn ($q) => $q->whereNull('facility_accountent_id')
                ->when($financial_accountant->exists, fn ($w) => $w->orWhere('facility_accountent_id', $financial_accountant->id)))
            ->orderBy('name')
            ->get(['id', 'name', 'facility_type_id', 'facility_parent_id', 'department_id', 'facility_accountent_id']);

        return view('financial.financial_accountant.form', compact('financial_accountant', 'users', 'departments', 'facilitys'));
    }

    /** جهات المحاسب = المؤشّرة فقط، وما ياخذ جهة مربوطة بمحاسب آخر. */
    private function syncFacilities(Financial_Accountant $accountant, array $facilityIds): void
    {
        Facility::where('facility_accountent_id', $accountant->id)
            ->whereNotIn('id', $facilityIds)
            ->update(['facility_accountent_id' => null]);

        Facility::whereIn('id', $facilityIds)
            ->where(fn ($q) => $q->whereNull('facility_accountent_id')->orWhere('facility_accountent_id', $accountant->id))
            ->update(['facility_accountent_id' => $accountant->id]);
    }
}
