<?php

namespace App\Jobs;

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
    public function __construct(array $employeeIds, string $reason = 'manual')
    {
        $this->employeeIds = $employeeIds;
        $this->reason = $reason;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $service = new EmployeeRecalculationService();
        $successCount = 0;
        $errorCount = 0;

        Log::info("بدء معالجة دفعة الموظفين", [
            'count' => count($this->employeeIds),
            'reason' => $this->reason,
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
                Log::error("خطأ في إعادة حساب الموظف {$employeeId}: " . $e->getMessage());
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
            'error' => $exception->getMessage(),
        ]);
    }
}
