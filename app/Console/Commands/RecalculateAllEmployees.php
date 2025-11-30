<?php

namespace App\Console\Commands;

use App\Services\EmployeeCalculation\EmployeeRecalculationService;
use Illuminate\Console\Command;

/**
 * Command لإعادة حساب تواريخ استحقاق العلاوات والترفيعات لجميع الموظفين
 * 
 * الاستخدام:
 * php artisan employees:recalculate-all
 * php artisan employees:recalculate-all --chunk=100
 * php artisan employees:recalculate-all --facility=5
 */
class RecalculateAllEmployees extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'employees:recalculate-all 
                            {--chunk=500 : Number of employees to process at a time}
                            {--facility= : Recalculate only employees from specific facility}
                            {--force : Force recalculation even if recently calculated}';

    /**
     * The console command description.
     */
    protected $description = 'إعادة حساب تواريخ استحقاق العلاوات والترفيعات لجميع الموظفين';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 بدء إعادة حساب الموظفين...');
        $this->newLine();

        $recalculationService = new EmployeeRecalculationService();

        $startTime = microtime(true);

        // إذا محدد facility معينة
        if ($facilityId = $this->option('facility')) {
            $this->info("📍 إعادة حساب موظفي المنشأة رقم: {$facilityId}");
            $result = $recalculationService->recalculateEmployeesByFacility($facilityId);
        } else {
            $this->info('📊 إعادة حساب جميع الموظفين...');
            $result = $recalculationService->recalculateAllEmployees();
        }

        $endTime = microtime(true);
        $duration = round($endTime - $startTime, 2);

        // عرض النتائج
        $this->newLine();
        $this->info('✅ اكتمل الحساب!');
        $this->newLine();

        $this->table(
            ['المؤشر', 'القيمة'],
            [
                ['إجمالي الموظفين', $result['total']],
                ['نجح', $result['success']],
                ['فشل', $result['errors']],
                ['الوقت المستغرق', "{$duration} ثانية"],
                ['معدل المعالجة', round($result['total'] / $duration, 2) . ' موظف/ثانية'],
            ]
        );

        // إذا كان هناك أخطاء
        if ($result['errors'] > 0 && isset($result['error_details'])) {
            $this->newLine();
            $this->error('⚠️ الأخطاء:');

            foreach ($result['error_details'] as $error) {
                $this->line("  - موظف #{$error['employee_id']}: {$error['message']}");
            }
        }

        $this->newLine();
        $this->info('💡 نصيحة: يمكنك الآن الاستعلام عن الموظفين المستحقين باستخدام:');
        $this->line('   Employee::whereDate("next_allowance_date", "<=", now())->get()');

        return 0;
    }
}
