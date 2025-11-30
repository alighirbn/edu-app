<?php

namespace App\Console\Commands;

use App\Services\EmployeeCalculation\EmployeeRecalculationService;
use Illuminate\Console\Command;

class ProcessEligiblePromotionsCommand extends Command
{
    protected $signature = 'employees:process-eligible';
    protected $description = 'معالجة العلاوات والترفيعات المستحقة';

    public function handle(): int
    {
        $this->info('بدء معالجة العلاوات والترفيعات المستحقة...');

        $service = new EmployeeRecalculationService();
        $results = $service->processAutomaticPromotionsAndAllowances();

        $this->info('العلاوات المعالجة: ' . $results['allowances']['processed']);
        $this->info('الترفيعات المعالجة: ' . $results['promotions']['processed']);

        return Command::SUCCESS;
    }
}
