<?php

namespace App\Services\Financial;

use App\Models\Basic\Employee\Employee;
use App\Models\Financial\Financial_Accountant;
use App\Models\Financial\Payroll;
use App\Models\Financial\Payroll_Date;
use App\Models\Financial\Payroll_Last_Values;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class Payroll_Services
{
    public function __construct(private PayrollCalculator $calculator)
    {
    }

    public function calculator(): PayrollCalculator
    {
        return $this->calculator;
    }

    /** الشهر الحالي ولازم يكون مفتوح للإضافة/التعديل. */
    public function activeMonth(): Payroll_Date
    {
        $month = Payroll_Date::current();

        if (!$month) {
            throw new DomainException('لا يوجد شهر مالي. أضف الشهر من "الأشهر المالية" أولاً.');
        }
        if (!$month->isActive()) {
            throw new DomainException("الشهر المالي {$month->label} مغلق.");
        }

        return $month;
    }

    /** موظف تابع للمحاسب مع العلاقات اللازمة للحساب. */
    public function employeeFor(Financial_Accountant $accountant, string $urlAddress): ?Employee
    {
        return $accountant->employeesQuery()
            ->with(array_merge(PayrollCalculator::EMPLOYEE_RELATIONS, ['get_job_title', 'get_job_grade', 'get_career_stage', 'get_payroll_last_values']))
            ->where('url_address', $urlAddress)
            ->first();
    }

    /** راتب ضمن موظفي المحاسب الحاليين. */
    public function payrollFor(Financial_Accountant $accountant, string $urlAddress): ?Payroll
    {
        return Payroll::where('url_address', $urlAddress)
            ->whereIn('employee_id', $accountant->employeesQuery()->select('id'))
            ->first();
    }

    public function store(Financial_Accountant $accountant, Employee $employee, array $input, array $overrides, int $userId): Payroll
    {
        $month = $this->activeMonth();

        if (Payroll::where('employee_id', $employee->id)->where('financial_month_id', $month->id)->exists()) {
            throw new DomainException('الراتب مضاف بالفعل لهذا الشهر.');
        }

        return DB::transaction(function () use ($accountant, $employee, $input, $overrides, $userId, $month) {
            $attributes = $this->calculator->calculate($employee, $input, $overrides);

            $payroll = Payroll::create(array_merge($attributes, [
                'employee_id' => $employee->id,
                'financial_month_id' => $month->id,
                'financial_accountent_id' => $accountant->id,
                'facility_id' => $employee->payroll_facility_id,
                'payroll_year' => $month->payroll_year,
                'payroll_month' => $month->payroll_month,
                'url_address' => Str::random(60),
                'user_id_create' => $userId,
            ]));

            $this->afterSave($employee, $payroll);

            return $payroll;
        });
    }

    public function update(Financial_Accountant $accountant, Payroll $payroll, array $input, array $overrides, int $userId): Payroll
    {
        $month = $this->activeMonth();

        if ((int) $payroll->financial_month_id !== (int) $month->id) {
            throw new DomainException('يمكن تعديل رواتب الشهر الحالي فقط.');
        }

        $employee = $accountant->employeesQuery()->with(PayrollCalculator::EMPLOYEE_RELATIONS)->findOrFail($payroll->employee_id);

        return DB::transaction(function () use ($accountant, $payroll, $employee, $input, $overrides, $userId) {
            $payroll->update(array_merge($this->calculator->calculate($employee, $input, $overrides), [
                'financial_accountent_id' => $accountant->id,
                'facility_id' => $employee->payroll_facility_id,
                'user_id_update' => $userId,
            ]));

            $this->afterSave($employee, $payroll);

            return $payroll;
        });
    }

    /**
     * راتب الشهر الحالي من آخر راتب: نفس القيم اليدوية وكتب التنفيذ والتجاوزات،
     * والحقول المحسوبة والاسمي يُعاد حسابها حسب وضع الموظف الحالي.
     */
    public function autoFill(Financial_Accountant $accountant, Payroll $last, int $userId): Payroll
    {
        $employee = $accountant->employeesQuery()->with(PayrollCalculator::EMPLOYEE_RELATIONS)->find($last->employee_id);
        if (!$employee) {
            throw new DomainException('الموظف غير تابع لجهاتك.');
        }

        $overrides = $last->overridden_fields ?? [];
        $input = $last->only(array_merge(
            Payroll::MANUAL_ALLOWANCES,
            Payroll::MANUAL_DEDUCTIONS,
            Payroll::mailAmountFields(),
            Payroll::mailIdFields(),
            $overrides,
            ['payroll_days', 'payroll_missing_days', 'Debit_increases_1_allowance_note', 'Debit_increases_2_allowance_note'],
        ));

        return $this->store($accountant, $employee, $input, $overrides, $userId);
    }

    /** ملء تلقائي لكل موظفي المحاسب اللي عدهم راتب سابق وما عدهم راتب هالشهر. */
    public function addAll(Financial_Accountant $accountant, int $userId): array
    {
        $month = $this->activeMonth();
        $result = ['created' => 0, 'skipped' => 0, 'failed' => []];

        $accountant->employeesQuery()
            ->select(['id', 'full_name'])
            ->whereNotIn('id', Payroll::select('employee_id')->where('financial_month_id', $month->id))
            ->with('get_last_payroll')
            ->chunkById(100, function ($employees) use ($accountant, $userId, &$result) {
                foreach ($employees as $employee) {
                    if (!$employee->get_last_payroll) {
                        $result['skipped']++;
                        continue;
                    }
                    try {
                        $this->autoFill($accountant, $employee->get_last_payroll, $userId);
                        $result['created']++;
                    } catch (\Throwable $e) {
                        Log::warning("payroll add_all failed for employee {$employee->id}: {$e->getMessage()}");
                        $result['failed'][] = "{$employee->full_name}: {$e->getMessage()}";
                    }
                }
            });

        return $result;
    }

    public function destroy(Payroll $payroll): void
    {
        $month = $this->activeMonth();

        if ((int) $payroll->financial_month_id !== (int) $month->id) {
            throw new DomainException('يمكن حذف رواتب الشهر الحالي فقط.');
        }

        $payroll->delete();
    }

    /** مجاميع كل الحقول لكل جهة، لشهر معيّن. */
    public function facilitySums(Financial_Accountant $accountant, Payroll_Date $month): Collection
    {
        $fields = array_merge(
            ['nominal_salary_amount'],
            Payroll::allowanceFields(),
            Payroll::deductionFields(),
            Payroll::mailAmountFields(),
            ['total_salary_amount'],
        );

        $select = collect($fields)->map(fn ($f) => "SUM(`{$f}`) as `{$f}`")->implode(', ');

        return Payroll::where('financial_month_id', $month->id)
            ->where('financial_accountent_id', $accountant->id)
            ->selectRaw("facility_id, COUNT(*) as employees_count, {$select}")
            ->groupBy('facility_id')
            ->with('get_facility:id,name')
            ->get();
    }

    /** رواتب المحاسب لشهر، اختيارياً لجهة وحدة وبحث بالاسم/الرقم الوظيفي. */
    public function detailQuery(Financial_Accountant $accountant, Payroll_Date $month, ?int $facilityId = null, ?string $search = null)
    {
        return Payroll::query()
            ->where('payroll.financial_month_id', $month->id)
            ->where('payroll.financial_accountent_id', $accountant->id)
            ->when($facilityId, fn ($q) => $q->where('payroll.facility_id', $facilityId))
            ->when(filled($search), fn ($q) => $q->whereHas('get_employee', fn ($e) => $e
                ->where('full_name', 'like', "%{$search}%")->orWhere('job_number', 'like', "%{$search}%")));
    }

    /** مجموع كل الحقول المالية لاستعلام رواتب (سطر واحد، + employees_count). */
    public function aggregate($query): Payroll
    {
        $fields = array_merge(['nominal_salary_amount'], Payroll::allowanceFields(), Payroll::deductionFields(), Payroll::mailAmountFields(), ['total_salary_amount']);
        $select = collect($fields)->map(fn ($f) => "COALESCE(SUM(`payroll`.`{$f}`), 0) as `{$f}`")->implode(', ');

        return (clone $query)->toBase()->reorder()->selectRaw("COUNT(*) as employees_count, {$select}")->get()
            ->map(fn ($row) => (new Payroll())->forceFill((array) $row))
            ->first();
    }

    /**
     * تقرير الجهات: كل جهة فيها موظفين للمحاسب أو رواتب بالشهر، مع عدد الموظفين والمحسوب ومجاميع الحقول.
     * كل سطر: facility (Facility|null)، employees، paid، sums (Payroll مجمّع|null).
     */
    public function facilityReport(Financial_Accountant $accountant, Payroll_Date $month): Collection
    {
        $sums = $this->facilitySums($accountant, $month)->keyBy('facility_id');

        $employees = $accountant->employeesQuery()
            ->selectRaw(Employee::PAYROLL_FACILITY_SQL . ' as payroll_facility_id, COUNT(*) as total')
            ->groupBy('payroll_facility_id')
            ->pluck('total', 'payroll_facility_id');

        $ids = $sums->keys()->merge($employees->keys())->unique()->filter()->values();
        $facilities = \App\Models\Basic\Facility\Facility::whereIn('id', $ids)->get(['id', 'name'])->keyBy('id');

        return $ids->map(fn ($id) => (object) [
            'facility' => $facilities->get($id),
            'employees' => (int) ($employees[$id] ?? 0),
            'paid' => (int) ($sums->get($id)->employees_count ?? 0),
            'sums' => $sums->get($id),
        ])->sortBy(fn ($row) => $row->facility->name ?? '')->values();
    }

    /**
     * ملفات CSV لكل مصرف، 3000 موظف لكل ملف.
     * الصافي = total_salary_amount (محسوب بعد كل الاستقطاعات)، ما يُطرح منه شي مرة ثانية.
     */
    public function exportPayrollsByBank(Financial_Accountant $accountant, Payroll_Date $month): Collection
    {
        $payrolls = Payroll::where('financial_month_id', $month->id)
            ->where('financial_accountent_id', $accountant->id)
            ->with([
                'get_employee:id,job_number,full_name,mother_full_name,bank_account,bank_name_id',
                'get_employee.get_bank_name:id,name',
            ])
            ->get()
            ->groupBy(fn ($p) => $p->get_employee->bank_name_id ?? 0);

        $exportPath = storage_path('app/exports/payroll');
        if (!is_dir($exportPath)) {
            mkdir($exportPath, 0755, true);
        }

        $files = [];
        foreach ($payrolls as $bankId => $bankPayrolls) {
            $bankName = $this->sanitizeFilename($bankPayrolls->first()->get_employee->get_bank_name->name ?? "bank_{$bankId}");

            foreach ($bankPayrolls->chunk(3000)->values() as $index => $chunk) {
                $filename = sprintf('%s_%d_%02d_part%d.csv', $bankName, $month->payroll_year, $month->payroll_month, $index + 1);
                $filepath = $exportPath . '/' . $filename;

                $file = fopen($filepath, 'w');
                fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
                fputcsv($file, ['الرقم الوظيفي', 'الاسم الكامل', 'اسم الأم', 'رقم الحساب', 'الراتب الاسمي', 'الراتب الكلي', 'المواصلات', 'الاستقطاعات', 'صافي الراتب', 'الشهر', 'السنة']);

                foreach ($chunk as $payroll) {
                    fputcsv($file, [
                        $payroll->get_employee->job_number ?? '',
                        $payroll->get_employee->full_name ?? '',
                        $payroll->get_employee->mother_full_name ?? '',
                        $payroll->get_employee->bank_account ?? '',
                        $payroll->nominal_salary_amount,
                        $payroll->gross_amount,
                        $payroll->transportation_allowances_amount,
                        $payroll->deductions_total,
                        $payroll->total_salary_amount,
                        $payroll->payroll_month,
                        $payroll->payroll_year,
                    ]);
                }
                fclose($file);

                $files[] = ['path' => $filepath, 'filename' => $filename];
            }
        }

        return collect($files);
    }

    private function afterSave(Employee $employee, Payroll $payroll): void
    {
        $lastValues = array_merge(
            $this->calculator->lastValueIds($employee, $payroll->overridden_fields ?? []),
            $payroll->only(array_merge(Payroll::mailIdFields(), Payroll::mailAmountFields())),
        );
        Payroll_Last_Values::updateOrCreate(['employee_id' => $employee->id], $lastValues);

        Employee::where('id', $employee->id)->update([
            'nominal_salary' => $payroll->nominal_salary_amount,
            'total_salary' => $payroll->total_salary_amount,
        ]);
    }

    private function sanitizeFilename(string $filename): string
    {
        $filename = preg_replace('/[^a-zA-Z0-9\p{Arabic}_-]/u', '_', $filename);

        return trim(preg_replace('/_+/', '_', $filename), '_') ?: 'bank';
    }
}
