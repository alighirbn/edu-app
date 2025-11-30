<?php

namespace App\Jobs;

use App\Services\EmployeeCalculation\EmployeeRecalculationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessDailyPromotionsAndAllowancesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $service = new EmployeeRecalculationService();
            $results = $service->processAutomaticPromotionsAndAllowances();

            Log::info('تمت معالجة العلاوات والترفيعات اليومية', $results);
        } catch (\Exception $e) {
            Log::error('خطأ في معالجة العلاوات والترفيعات اليومية: ' . $e->getMessage());
            throw $e;
        }
    }
}
