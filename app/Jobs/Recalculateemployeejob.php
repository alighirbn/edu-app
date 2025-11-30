<?php

namespace App\Jobs;

use App\Services\EmployeeCalculation\EmployeeRecalculationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RecalculateEmployeeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $employeeId;

    /**
     * Create a new job instance.
     */
    public function __construct(int $employeeId)
    {
        $this->employeeId = $employeeId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $service = new EmployeeRecalculationService();
            $result = $service->recalculateSingleEmployee($this->employeeId);

            if (!$result['success']) {
                Log::warning("فشل إعادة حساب الموظف {$this->employeeId}: " . $result['message']);
            }
        } catch (\Exception $e) {
            Log::error("خطأ في Job إعادة حساب الموظف {$this->employeeId}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Job فشل للموظف {$this->employeeId}: " . $exception->getMessage());
    }
}
