<?php

namespace App\Console\Commands;

use App\Models\HR\RecalculationLock;
use Illuminate\Console\Command;

class CleanOldRecalculationLocks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'recalculation:clean-old
                            {--days=7 : عدد الأيام للحفاظ على السجلات}
                            {--force : حذف بدون تأكيد}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'تنظيف سجلات Recalculation Locks القديمة (المكتملة والفاشلة فقط)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) $this->option('days');
        $force = $this->option('force');

        $this->info("🔍 جاري البحث عن سجلات أقدم من {$days} يوم...");

        // جلب السجلات المراد حذفها
        $oldLocks = RecalculationLock::where('status', '!=', 'processing')
            ->where('created_at', '<', now()->subDays($days))
            ->get();

        $count = $oldLocks->count();

        if ($count === 0) {
            $this->info('✅ لا توجد سجلات قديمة للحذف.');
            return Command::SUCCESS;
        }

        // عرض التفاصيل
        $this->table(
            ['#', 'الوصف', 'الحالة', 'تاريخ الإنشاء'],
            $oldLocks->map(function ($lock, $index) {
                return [
                    $index + 1,
                    \Illuminate\Support\Str::limit($lock->description, 50),
                    $lock->status,
                    $lock->created_at->format('Y-m-d H:i'),
                ];
            })
        );

        $this->warn("⚠️  سيتم حذف {$count} سجل.");

        // التأكيد
        if (!$force && !$this->confirm('هل أنت متأكد من المتابعة؟')) {
            $this->info('❌ تم الإلغاء.');
            return Command::FAILURE;
        }

        // الحذف
        $this->info('🗑️  جاري الحذف...');

        $progressBar = $this->output->createProgressBar($count);
        $progressBar->start();

        $deleted = 0;
        foreach ($oldLocks as $lock) {
            $lock->delete();
            $deleted++;
            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        $this->info("✅ تم حذف {$deleted} سجل بنجاح!");

        // إحصائيات
        $remaining = RecalculationLock::count();
        $this->info("📊 السجلات المتبقية: {$remaining}");

        return Command::SUCCESS;
    }
}
