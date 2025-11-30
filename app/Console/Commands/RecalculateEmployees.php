<?php

namespace App\Console\Commands;

use App\Models\Basic\Employee\Employee;
use Illuminate\Console\Command;

use App\Services\EmployeeCalculation\EmployeeRecalculationService;

class RecalculateEmployees extends Command
{
    /**
     * اسم ووصف الأمر
     *
     * @var string
     */
    protected $signature = 'employees:recalculate 
                            {--chunk=100 : عدد الموظفين في كل دفعة}
                            {--grade= : إعادة حساب درجة معينة فقط}
                            {--test=0 : اختبار على عدد محدود من الموظفين}';

    /**
     * وصف الأمر
     *
     * @var string
     */
    protected $description = 'إعادة حساب تواريخ الاستحقاق (العلاوات والترفيعات) لجميع الموظفين';

    /**
     * تنفيذ الأمر
     *
     * @return int
     */
    public function handle()
    {
        $service = new EmployeeRecalculationService();
        $chunkSize = (int) $this->option('chunk');
        $grade = $this->option('grade');
        $testLimit = (int) $this->option('test');

        // بناء الاستعلام
        $query = Employee::query();

        if ($grade) {
            $query->where('job_grade_id', $grade);
            $this->info("🎯 إعادة حساب الموظفين في الدرجة {$grade} فقط");
        }

        if ($testLimit > 0) {
            $query->limit($testLimit);
            $this->warn("⚠️ وضع الاختبار: سيتم معالجة {$testLimit} موظف فقط");
        }

        $total = $query->count();

        if ($total == 0) {
            $this->error('❌ لا يوجد موظفون للمعالجة!');
            return 1;
        }

        // تأكيد من المستخدم
        if (!$testLimit && !$this->confirm("هل تريد إعادة حساب {$total} موظف؟", true)) {
            $this->info('تم الإلغاء.');
            return 0;
        }

        $this->info("🚀 بدء معالجة {$total} موظف على دفعات ({$chunkSize} موظف/دفعة)...");
        $this->newLine();

        $processed = 0;
        $successful = 0;
        $errors = 0;
        $errorList = [];

        // Progress bar
        $bar = $this->output->createProgressBar($total);
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% - %message%');
        $bar->setMessage('جاري التحميل...');
        $bar->start();

        // معالجة على دفعات
        $query->chunk($chunkSize, function ($employees) use ($service, &$processed, &$successful, &$errors, &$errorList, $bar) {
            foreach ($employees as $employee) {
                try {
                    $result = $service->recalculateSingleEmployee($employee->id);

                    if ($result['success']) {
                        $successful++;
                    } else {
                        $errors++;
                        $errorList[] = [
                            'id' => $employee->id,
                            'name' => $employee->full_name,
                            'error' => $result['message'] ?? 'خطأ غير معروف'
                        ];
                    }

                    $processed++;
                    $bar->setMessage("معالجة: {$employee->full_name}");
                    $bar->advance();
                } catch (\Exception $e) {
                    $errors++;
                    $errorList[] = [
                        'id' => $employee->id,
                        'name' => $employee->full_name,
                        'error' => $e->getMessage()
                    ];
                    $processed++;
                    $bar->advance();
                }
            }
        });

        $bar->setMessage('تم!');
        $bar->finish();
        $this->newLine(2);

        // عرض النتائج
        $this->info('═══════════════════════════════════════════');
        $this->info('📊 ملخص العملية:');
        $this->info('═══════════════════════════════════════════');
        $this->info("✅ تمت المعالجة بنجاح: {$successful} موظف");

        if ($errors > 0) {
            $this->warn("⚠️  حدثت أخطاء: {$errors} موظف");
            $this->newLine();

            if ($this->confirm('هل تريد عرض تفاصيل الأخطاء؟', false)) {
                $this->newLine();
                $this->error('قائمة الأخطاء:');
                $this->table(
                    ['ID', 'الاسم', 'الخطأ'],
                    array_map(function ($item) {
                        return [
                            $item['id'],
                            $item['name'],
                            $item['error']
                        ];
                    }, $errorList)
                );
            }
        }

        $this->info('═══════════════════════════════════════════');
        $this->info('🎉 تمت العملية بنجاح!');

        return 0;
    }
}
