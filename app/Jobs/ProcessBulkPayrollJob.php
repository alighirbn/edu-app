<?php

namespace App\Jobs;

use App\Models\Financial\Payroll_Date;
use App\Services\Financial\Payroll_Services;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessBulkPayrollJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $userId;
    protected $payrollDateId;

    // Set timeout to 30 minutes for large datasets
    public $timeout = 1800;

    // Number of times job should be retried
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct($userId, $payrollDateId)
    {
        $this->userId = $userId;
        $this->payrollDateId = $payrollDateId;
    }

    /**
     * Execute the job.
     */
    public function handle(Payroll_Services $service): void
    {
        try {
            Log::info("Starting bulk payroll processing for user {$this->userId}");

            // Temporarily set auth user for service
            auth()->loginUsingId($this->userId);

            // Process all employees
            $service->add_all();

            Log::info("Completed bulk payroll processing for user {$this->userId}");
        } catch (\Exception $e) {
            Log::error("Bulk payroll processing failed for user {$this->userId}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Bulk payroll job failed permanently for user {$this->userId}: " . $exception->getMessage());
    }
}
