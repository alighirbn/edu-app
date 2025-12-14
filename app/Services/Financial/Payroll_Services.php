<?php

namespace App\Services\Financial;

use App\Http\Requests\Financial\PayrollRequest;
use App\Jobs\ProcessBulkPayrollJob;
use App\Models\Basic\Employee\Employee;
use App\Models\Financial\Financial_Accountant;
use App\Models\Financial\Payroll;
use App\Models\Financial\Payroll_Date;
use App\Models\Financial\Payroll_Last_Values;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class Payroll_Services
{

    public function store(PayrollRequest $request): Payroll
    {
        // Check if payroll already exists
        $payroll_exists = Payroll::where('employee_id', $request->employee_id)
            ->where('financial_month_id', $request->financial_month_id)
            ->exists();

        if ($payroll_exists) {
            throw new \Exception('الراتب مضاف بالفعل');
        }

        // Use transaction to ensure data integrity
        return DB::transaction(function () use ($request) {
            // Create payroll record
            $payroll = Payroll::create($request->validated());

            // Update or create payroll last values using updateOrCreate
            $columns = $request->only(app(Payroll_Last_Values::class)->getFillable());
            Payroll_Last_Values::updateOrCreate(
                ['employee_id' => $request->employee_id],
                $columns
            );

            // Update employee salary information
            Employee::where('id', $request->employee_id)->update([
                'nominal_salary' => $request->nominal_salary_amount,
                'total_salary' => $request->total_salary_amount,
            ]);

            return $payroll;
        });
    }
    public function update(PayrollRequest $request, $url_address)
    {
        // Use transaction to ensure data integrity
        return DB::transaction(function () use ($request, $url_address) {
            // Update payroll record
            Payroll::where('url_address', $url_address)->update($request->validated());

            // Update or create payroll last values using updateOrCreate
            $columns = $request->only(app(Payroll_Last_Values::class)->getFillable());
            Payroll_Last_Values::updateOrCreate(
                ['employee_id' => $request->employee_id],
                $columns
            );

            // Update employee salary information
            Employee::where('id', $request->employee_id)->update([
                'nominal_salary' => $request->nominal_salary_amount,
                'total_salary' => $request->total_salary_amount,
            ]);

            return true;
        });
    }
    public function auto_fill($url_address): Payroll
    {
        // Get current financial month (cached)
        $payroll_date = Cache::remember('latest_payroll_date', 300, function () {
            return Payroll_Date::latest()->first();
        });

        // Use transaction for data integrity
        return DB::transaction(function () use ($url_address, $payroll_date) {
            // Get last payroll for related employee
            $last_payroll = Payroll::where('url_address', $url_address)->first();

            // Replicate last payroll and save it to storage
            $new_payroll = $last_payroll->replicate();
            $new_payroll->url_address = Str::random(60);
            $new_payroll->user_id_update = null;
            $new_payroll->payroll_month = $payroll_date->payroll_month;
            $new_payroll->payroll_year = $payroll_date->payroll_year;
            $new_payroll->financial_month_id = $payroll_date->id;
            $new_payroll->save();

            return $new_payroll;
        });
    }
    public function sum_payrolls()
    {
        // Get cached data
        $payroll_date = Cache::remember('latest_payroll_date', 300, function () {
            return Payroll_Date::latest()->first();
        });

        $financial_accountant = Cache::remember('financial_accountant_' . auth()->id(), 300, function () {
            return Financial_Accountant::where('user_id', auth()->id())->first();
        });

        if (!$financial_accountant) {
            throw new \Exception('Access Denied');
        }

        $payrolls = Payroll::where('financial_month_id', $payroll_date->id)
            ->where('financial_accountent_id', $financial_accountant->id)
            ->selectRaw('sum(nominal_salary_amount) as nominal_salary_total,
                sum(total_salary_amount) as total_salary_total,
                sum(transportation_allowances_amount) as transportation_allowances_total,
                facility_id')
            ->groupBy('facility_id')
            ->with('get_facility:id,name')
            ->get();

        return $payrolls;
    }
    public function add_all()
    {
        // Get cached data
        $payroll_date = Cache::remember('latest_payroll_date', 300, function () {
            return Payroll_Date::latest()->first();
        });

        $financial_accountant = Cache::remember('financial_accountant_' . auth()->id(), 300, function () {
            return Financial_Accountant::where('user_id', auth()->id())->first();
        });

        // Process in chunks of 100 to avoid memory issues with 33,000 employees
        Employee::select(['id', 'salary_address_id'])
            ->whereIn('salary_address_id', function ($query) use ($financial_accountant) {
                $query->select('id')
                    ->from('facilitys')
                    ->where('facility_accountent_id', $financial_accountant->id);
            })
            ->with([
                'get_last_payroll:id,employee_id,financial_month_id,url_address'
            ])
            ->chunkById(100, function ($employees) use ($payroll_date) {
                foreach ($employees as $employee) {
                    // Skip if already has payroll for current month
                    if (isset($employee->get_last_payroll) &&
                        $employee->get_last_payroll->financial_month_id == $payroll_date->id) {
                        continue;
                    }

                    // Auto-fill from last payroll if exists
                    if (isset($employee->get_last_payroll)) {
                        try {
                            $this->auto_fill($employee->get_last_payroll->url_address);
                        } catch (\Exception $e) {
                            // Log error but continue processing other employees
                            Log::error("Failed to auto-fill payroll for employee {$employee->id}: " . $e->getMessage());
                        }
                    }
                }
            }, 'id');
    }

    /**
     * Process all payrolls asynchronously using Queue (recommended for 33,000 employees)
     */
    public function add_all_async()
    {
        $payroll_date = Cache::remember('latest_payroll_date', 300, function () {
            return Payroll_Date::latest()->first();
        });

        // Dispatch job to queue for background processing
        ProcessBulkPayrollJob::dispatch(auth()->id(), $payroll_date->id);

        return true;
    }

    /**
     * Export payrolls by bank to CSV files
     * Each bank gets separate files with max 3000 employees per file
     *
     * @param int|null $financial_month_id The financial month ID (defaults to latest)
     * @return \Illuminate\Support\Collection Array of file paths created
     */
    public function exportPayrollsByBank($financial_month_id = null)
    {
        // Get financial month
        if (!$financial_month_id) {
            $payroll_date = Cache::remember('latest_payroll_date', 300, function () {
                return Payroll_Date::latest()->first();
            });
            $financial_month_id = $payroll_date->id;
        } else {
            $payroll_date = Payroll_Date::find($financial_month_id);
        }

        // Get financial accountant
        $financial_accountant = Cache::remember('financial_accountant_' . auth()->id(), 300, function () {
            return Financial_Accountant::where('user_id', auth()->id())->first();
        });

        if (!$financial_accountant) {
            throw new \Exception('Access Denied');
        }

        // Get payrolls grouped by bank
        $payrolls = Payroll::where('financial_month_id', $financial_month_id)
            ->where('financial_accountent_id', $financial_accountant->id)
            ->with([
                'get_employee:id,job_number,full_name,mother_full_name,bank_account,bank_name_id',
                'get_employee.get_bank_name:id,name'
            ])
            ->get()
            ->groupBy('get_employee.bank_name_id');

        $exportedFiles = [];
        $exportPath = storage_path('app/exports/payroll');

        // Create directory if it doesn't exist
        if (!file_exists($exportPath)) {
            mkdir($exportPath, 0755, true);
        }

        // Process each bank
        foreach ($payrolls as $bankId => $bankPayrolls) {
            // Get bank name (fallback if relation not loaded)
            $firstEmployee = $bankPayrolls->first()->get_employee;
            $bankName = 'bank_' . ($bankId ?? 'unknown');

            if ($firstEmployee && isset($firstEmployee->get_bank_name) && $firstEmployee->get_bank_name) {
                $bankName = $firstEmployee->get_bank_name->name;
            }

            $bankName = $this->sanitizeFilename($bankName);

            // Split into chunks of 3000
            $chunks = $bankPayrolls->chunk(3000);
            $partNumber = 1;

            foreach ($chunks as $chunk) {
                $filename = sprintf(
                    '%s_%s_%s_part%d.csv',
                    $bankName,
                    $payroll_date->payroll_year,
                    str_pad($payroll_date->payroll_month, 2, '0', STR_PAD_LEFT),
                    $partNumber
                );

                $filepath = $exportPath . '/' . $filename;

                // Create CSV file
                $file = fopen($filepath, 'w');

                // Add BOM for UTF-8 Excel compatibility
                fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

                // Write CSV header
                fputcsv($file, [
                    'الرقم الوظيفي',
                    'الاسم الكامل',
                    'اسم الأم',
                    'رقم الحساب',
                    'الراتب الاسمي',
                    'مجموع الراتب',
                    'المواصلات',
                    'الاستقطاعات',
                    'صافي الراتب',
                    'الشهر',
                    'السنة'
                ]);

                // Write data rows
                foreach ($chunk as $payroll) {
                    $totalDeductions = $this->calculateTotalDeductions($payroll);
                    $netSalary = $payroll->total_salary_amount - $totalDeductions;

                    fputcsv($file, [
                        $payroll->get_employee->job_number ?? '',
                        $payroll->get_employee->full_name ?? '',
                        $payroll->get_employee->mother_full_name ?? '',
                        $payroll->get_employee->bank_account ?? '',
                        number_format($payroll->nominal_salary_amount, 0),
                        number_format($payroll->total_salary_amount, 0),
                        number_format($payroll->transportation_allowances_amount, 0),
                        number_format($totalDeductions, 0),
                        number_format($netSalary, 0),
                        $payroll->payroll_month,
                        $payroll->payroll_year
                    ]);
                }

                fclose($file);

                $exportedFiles[] = [
                    'bank_name' => $bankName,
                    'part' => $partNumber,
                    'count' => $chunk->count(),
                    'path' => $filepath,
                    'filename' => $filename
                ];

                $partNumber++;
            }
        }

        return collect($exportedFiles);
    }

    /**
     * Calculate total deductions for a payroll
     */
    private function calculateTotalDeductions($payroll)
    {
        return ($payroll->retirement_contributions_amount ?? 0) +
               ($payroll->retirement_amount ?? 0) +
               ($payroll->tax_deduction_amount ?? 0) +
               ($payroll->Social_Welfare_Fund_amount ?? 0) +
               ($payroll->Medical_Insurance_amount ?? 0) +
               ($payroll->life_insurance_amount ?? 0) +
               ($payroll->stamp_fee_amount ?? 0) +
               ($payroll->support_fund_amount ?? 0) +
               ($payroll->central_Statistical_Organization_amount ?? 0);
    }

    /**
     * Sanitize filename to be filesystem-safe
     */
    private function sanitizeFilename($filename)
    {
        // Remove special characters that might cause issues
        $filename = preg_replace('/[^a-zA-Z0-9\p{Arabic}_-]/u', '_', $filename);
        $filename = preg_replace('/_+/', '_', $filename);
        return trim($filename, '_');
    }
}
