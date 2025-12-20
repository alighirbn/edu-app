<?php

namespace App\Console\Commands;

use App\Services\Import\EmployeeImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class EmployeeImportCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'employees:import
                            {file : مسار ملف Excel أو مجلد يحتوي على ملفات}
                            {--strategy=create-or-update : استراتيجية الدمج (create-only, update-existing, create-or-update, merge-smart)}
                            {--batch : استيراد جميع ملفات Excel في المجلد}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'استيراد بيانات الموظفين من ملفات Excel';

    protected EmployeeImportService $importService;

    public function __construct()
    {
        parent::__construct();
        $this->importService = new EmployeeImportService();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $filePath = $this->argument('file');
        $strategy = $this->option('strategy');
        $batch = $this->option('batch');

        $this->info('═══════════════════════════════════════════════════════');
        $this->info('        نظام استيراد بيانات الموظفين من Excel');
        $this->info('═══════════════════════════════════════════════════════');
        $this->newLine();

        // التحقق من الاستراتيجية
        $validStrategies = ['create-only', 'update-existing', 'create-or-update', 'merge-smart'];
        if (!in_array($strategy, $validStrategies)) {
            $this->error('استراتيجية غير صحيحة. الخيارات المتاحة: ' . implode(', ', $validStrategies));
            return Command::FAILURE;
        }

        $this->line("📋 الاستراتيجية: <fg=cyan>{$strategy}</>");
        $this->line($this->getStrategyDescription($strategy));
        $this->newLine();

        // تحديد الملفات
        $files = $this->getFilesToImport($filePath, $batch);

        if (empty($files)) {
            $this->error('❌ لم يتم العثور على ملفات للاستيراد');
            return Command::FAILURE;
        }

        $this->info("📁 عدد الملفات: " . count($files));
        $this->newLine();

        // تأكيد المستخدم
        if (!$this->confirm('هل تريد المتابعة؟', true)) {
            $this->warn('تم الإلغاء.');
            return Command::FAILURE;
        }

        $this->newLine();

        // معالجة الملفات
        if (count($files) === 1) {
            return $this->importSingleFile($files[0], $strategy);
        } else {
            return $this->importMultipleFiles($files, $strategy);
        }
    }

    /**
     * استيراد ملف واحد
     */
    protected function importSingleFile(string $filePath, string $strategy): int
    {
        $this->info("⏳ جاري الاستيراد من: " . basename($filePath));
        $this->newLine();

        $progressBar = $this->output->createProgressBar();
        $progressBar->start();

        $result = $this->importService->importFile($filePath, $strategy);

        $progressBar->finish();
        $this->newLine(2);

        if ($result['success']) {
            $this->displayImportResults($result);
            return Command::SUCCESS;
        } else {
            $this->error('❌ فشل الاستيراد: ' . $result['message']);
            return Command::FAILURE;
        }
    }

    /**
     * استيراد ملفات متعددة
     */
    protected function importMultipleFiles(array $files, string $strategy): int
    {
        $this->info("⏳ جاري استيراد " . count($files) . " ملف...");
        $this->newLine();

        $results = $this->importService->importMultipleFiles($files, $strategy);

        $this->newLine();
        $this->info('═══════════════════════════════════════════════════════');
        $this->info('                   ملخص الاستيراد الجماعي');
        $this->info('═══════════════════════════════════════════════════════');
        $this->newLine();

        $this->line("📊 إجمالي الملفات: <fg=cyan>{$results['total_files']}</>");
        $this->line("✅ نجحت: <fg=green>{$results['successful']}</>");
        $this->line("❌ فشلت: <fg=red>{$results['failed']}</>");
        $this->newLine();

        // عرض تفاصيل كل ملف
        $this->table(
            ['الملف', 'الحالة', 'جديد', 'محدث', 'متخطى', 'فاشل'],
            collect($results['results'])->map(function ($result) {
                return [
                    basename($result['file_name'] ?? 'غير معروف'),
                    $result['success'] ? '✅ نجح' : '❌ فشل',
                    $result['stats']['new'] ?? 0,
                    $result['stats']['updated'] ?? 0,
                    $result['stats']['skipped'] ?? 0,
                    $result['stats']['failed'] ?? 0,
                ];
            })->toArray()
        );

        return $results['success'] ? Command::SUCCESS : Command::FAILURE;
    }

    /**
     * عرض نتائج الاستيراد
     */
    protected function displayImportResults(array $result): void
    {
        $this->info('═══════════════════════════════════════════════════════');
        $this->info('                   تقرير الاستيراد');
        $this->info('═══════════════════════════════════════════════════════');
        $this->newLine();

        $stats = $result['stats'];

        $this->line("✅ <fg=green>تم الاستيراد بنجاح!</>");
        $this->newLine();

        $this->line("📊 الإحصائيات:");
        $this->line("   • إجمالي الصفوف: <fg=cyan>{$stats['total']}</>");
        $this->line("   • موظفين جدد: <fg=green>{$stats['new']}</>");
        $this->line("   • محدّثين: <fg=yellow>{$stats['updated']}</>");
        $this->line("   • متخطّين: <fg=blue>{$stats['skipped']}</>");
        $this->line("   • فاشلين: <fg=red>{$stats['failed']}</>");
        $this->newLine();

        if (!empty($result['duration'])) {
            $this->line("⏱️ المدة: <fg=cyan>{$result['duration']}</>");
        }

        $this->line("🔑 Batch ID: <fg=cyan>{$result['batch_id']}</>");
        $this->newLine();

        if ($stats['failed'] > 0) {
            $this->warn("⚠️ يوجد {$stats['failed']} صف فشل في الاستيراد. راجع السجل للتفاصيل.");
        }

        $this->info('═══════════════════════════════════════════════════════');
    }

    /**
     * الحصول على الملفات للاستيراد
     */
    protected function getFilesToImport(string $path, bool $batch): array
    {
        // إذا كان مجلد
        if (is_dir($path)) {
            if (!$batch) {
                $this->error('المسار المحدد هو مجلد. استخدم --batch لاستيراد جميع الملفات في المجلد.');
                return [];
            }

            $files = File::glob($path . '/*.xlsx');
            return $files;
        }

        // إذا كان ملف
        if (file_exists($path)) {
            return [$path];
        }

        // محاولة البحث بـ wildcard
        $files = File::glob($path);
        return $files;
    }

    /**
     * وصف الاستراتيجية
     */
    protected function getStrategyDescription(string $strategy): string
    {
        return match ($strategy) {
            'create-only' => '   ➜ إضافة موظفين جدد فقط، تخطي الموجودين',
            'update-existing' => '   ➜ تحديث الموجودين فقط، تخطي الجدد',
            'create-or-update' => '   ➜ إضافة الجديد وتحديث الموجود (موصى به)',
            'merge-smart' => '   ➜ دمج ذكي - أخذ الأحدث والأكمل',
            default => '',
        };
    }
}
