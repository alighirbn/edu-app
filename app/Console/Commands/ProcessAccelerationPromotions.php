<?php

namespace App\Console\Commands;

use App\Services\EmployeeCalculation\AccelerationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * معالجة الترقيات بالتسريع وفق قرار (103)
 *
 * هذا الأمر يقوم بـ:
 * 1. تحديث حالة الترقيات من pending إلى eligible عند حلول موعدها
 * 2. يمكن تشغيله يومياً عبر Scheduler
 */
class ProcessAccelerationPromotions extends Command
{
    /**
     * اسم الأمر وتوقيعه
     *
     * @var string
     */
    protected $signature = 'acceleration:process
                            {--auto-execute : تنفيذ الترقيات تلقائياً للموظفين الذين أكملوا الدورة التدريبية}';

    /**
     * وصف الأمر
     *
     * @var string
     */
    protected $description = 'معالجة الترقيات بالتسريع وفق قرار (103) - تحديث الحالة وتنفيذ الترقيات المستحقة';

    protected AccelerationService $accelerationService;

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        $this->accelerationService = new AccelerationService();
    }

    /**
     * تنفيذ الأمر
     *
     * @return int
     */
    public function handle()
    {
        $this->info('بدء معالجة الترقيات بالتسريع وفق قرار (103)...');
        $this->newLine();

        // 1. تحديث حالة الترقيات إلى eligible
        $this->updateEligibleStatus();

        // 2. عرض الترقيات المستحقة
        $this->displayEligiblePromotions();

        // 3. تنفيذ تلقائي إذا طُلب ذلك
        if ($this->option('auto-execute')) {
            $this->autoExecutePromotions();
        }

        $this->newLine();
        $this->info('تمت معالجة الترقيات بالتسريع بنجاح!');

        return Command::SUCCESS;
    }

    /**
     * تحديث حالة الترقيات المستحقة
     */
    protected function updateEligibleStatus(): void
    {
        $this->info('تحديث حالة الترقيات المستحقة...');

        $result = $this->accelerationService->updateEligibleStatus();

        if ($result['success']) {
            $this->line("  ✓ {$result['message']}");
        } else {
            $this->error("  ✗ {$result['message']}");
        }

        $this->newLine();
    }

    /**
     * عرض الترقيات المستحقة
     */
    protected function displayEligiblePromotions(): void
    {
        $this->info('الترقيات المستحقة للتنفيذ:');

        $accelerations = $this->accelerationService->getEligibleAccelerations();

        if ($accelerations->isEmpty()) {
            $this->line('  لا توجد ترقيات مستحقة حالياً.');
            return;
        }

        $this->table(
            ['الموظف', 'من درجة', 'إلى درجة', 'تاريخ الاستحقاق', 'دورة تدريبية', 'الحالة'],
            $accelerations->map(function ($acc) {
                return [
                    $acc->employee->full_name ?? 'غير معروف',
                    $acc->fromJobGrade->job_grade ?? '-',
                    $acc->toJobGrade->job_grade ?? '-',
                    $acc->eligibility_date->format('Y-m-d'),
                    $acc->training_course_completed ? '✓ مكتملة' : '✗ غير مكتملة',
                    $acc->getStatusLabel(),
                ];
            })->toArray()
        );

        $this->newLine();
        $this->line("  إجمالي الترقيات المستحقة: {$accelerations->count()}");
    }

    /**
     * تنفيذ الترقيات تلقائياً
     */
    protected function autoExecutePromotions(): void
    {
        $this->newLine();
        $this->info('تنفيذ الترقيات تلقائياً...');

        $accelerations = $this->accelerationService->getEligibleAccelerations();

        if ($accelerations->isEmpty()) {
            $this->line('  لا توجد ترقيات جاهزة للتنفيذ.');
            return;
        }

        $successCount = 0;
        $failedCount = 0;

        $progressBar = $this->output->createProgressBar($accelerations->count());
        $progressBar->start();

        foreach ($accelerations as $acceleration) {
            $result = $this->accelerationService->executeAcceleration($acceleration);

            if ($result['success']) {
                $successCount++;
                Log::info('تم تنفيذ ترقية بالتسريع', [
                    'employee_id' => $acceleration->employee_id,
                    'acceleration_id' => $acceleration->id,
                ]);
            } else {
                $failedCount++;
                Log::warning('فشل تنفيذ ترقية بالتسريع', [
                    'employee_id' => $acceleration->employee_id,
                    'acceleration_id' => $acceleration->id,
                    'error' => $result['message'],
                ]);
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        $this->line("  ✓ نجح: {$successCount}");
        if ($failedCount > 0) {
            $this->line("  ✗ فشل: {$failedCount}");
        }
    }
}
