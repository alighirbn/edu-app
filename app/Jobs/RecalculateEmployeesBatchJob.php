<?php

namespace App\Jobs;

use App\Models\HR\RecalculationLock;
use App\Services\EmployeeCalculation\EmployeeRecalculationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * ✅ Job لإعادة حساب دفعة من الموظفين في الخلفية
 * 
 * يستخدم عند:
 * - إضافة/حذف كتاب شكر جماعي
 * - إعادة حساب جميع الموظفين
 * 
 * المعالجة:
 * - كل Job يعالج 100 موظف
 * - يتم إرسال Jobs متعددة للـ Queue
 */
class RecalculateEmployeesBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * معرفات الموظفين للمعالجة
     */
    public array $employeeIds;

    /**
     * سبب إعادة الحساب (للتتبع)
     */
    public string $reason;

    /**
     * مفتاح الـ Lock (لتحديث التقدم)
     */
    public ?string $lockKey;

    /**
     * عدد محاولات التنفيذ
     */
    public int $tries = 3;

    /**
     * الوقت المسموح للتنفيذ (15 دقيقة)
     */
    public int $timeout = 900;

    /**
     * Create a new job instance.
     */
    public function __construct(array $employeeIds, string $reason = 'manual', ?string $lockKey = null)
    {
        $this->employeeIds = $employeeIds;
        $this->reason = $reason;
        $this->lockKey = $lockKey;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $service = new EmployeeRecalculationService();
        $successCount = 0;
        $errorCount = 0;
        $hasFailed = false;

        // ✅ تحديث الـ Lock من queued إلى processing عند بدء التنفيذ
        if ($this->lockKey) {
            $lock = RecalculationLock::where('lock_key', $this->lockKey)->first();
            if ($lock && $lock->isQueued()) {
                $lock->update([
                    'status' => 'processing',
                    'started_at' => now(),
                ]);
                Log::info("تم بدء معالجة عملية كانت في قائمة الانتظار", [
                    'lock_key' => $this->lockKey,
                ]);
            }
        }

        Log::info("بدء معالجة دفعة الموظفين", [
            'count' => count($this->employeeIds),
            'reason' => $this->reason,
            'lock_key' => $this->lockKey,
        ]);

        foreach ($this->employeeIds as $employeeId) {
            try {
                $result = $service->recalculateSingleEmployee($employeeId);

                if ($result['success']) {
                    $successCount++;
                } else {
                    $errorCount++;
                    Log::warning("فشل إعادة حساب الموظف {$employeeId}: " . $result['message']);
                }
            } catch (\Exception $e) {
                $errorCount++;
                $hasFailed = true;
                Log::error("خطأ في إعادة حساب الموظف {$employeeId}: " . $e->getMessage());
            }
        }

        // ✅ تحديث progress في الـ Lock
        if ($this->lockKey) {
            $lock = RecalculationLock::where('lock_key', $this->lockKey)->first();
            if ($lock) {
                $lock->incrementProgress($hasFailed);

                Log::info("تم تحديث تقدم إعادة الحساب", [
                    'lock_key' => $this->lockKey,
                    'progress' => $lock->progress_percentage . '%',
                    'completed_jobs' => $lock->completed_jobs,
                    'total_jobs' => $lock->total_jobs,
                ]);
            }
        }

        Log::info("انتهت معالجة دفعة الموظفين", [
            'success' => $successCount,
            'errors' => $errorCount,
            'reason' => $this->reason,
        ]);
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("فشل Job إعادة حساب الدفعة", [
            'employee_count' => count($this->employeeIds),
            'reason' => $this->reason,
            'lock_key' => $this->lockKey,
            'error' => $exception->getMessage(),
        ]);

        // ✅ تحديث Lock عند الفشل
        if ($this->lockKey) {
            $lock = RecalculationLock::where('lock_key', $this->lockKey)->first();
            if ($lock) {
                $lock->incrementProgress(true); // failed = true
            }
        }
    }
}
