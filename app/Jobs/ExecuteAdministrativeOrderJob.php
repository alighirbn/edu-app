<?php

namespace App\Jobs;

use App\Models\HR\AdministrativeOrder;
use App\Models\HR\AdministrativeOrderDetail;
use App\Models\Basic\Employee\Employee;
use App\Services\EmployeeCalculation\AdministrativeOrderService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ExecuteAdministrativeOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600; // ساعة واحدة
    public $tries = 1; // محاولة واحدة فقط

    protected int $orderId;
    protected Carbon $executionDate;

    /**
     * Create a new job instance.
     */
    public function __construct(int $orderId, Carbon $executionDate)
    {
        $this->orderId = $orderId;
        $this->executionDate = $executionDate;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $startTime = microtime(true);

        Log::info("🚀 بدء تنفيذ الأمر #{$this->orderId} في الخلفية");

        try {
            $service = new AdministrativeOrderService();
            $result = $service->executeOrder($this->orderId, $this->executionDate);

            $duration = round(microtime(true) - $startTime, 2);

            if ($result['success']) {
                Log::info("✅ تم تنفيذ الأمر #{$this->orderId} بنجاح في {$duration} ثانية");
                Log::info("📊 النتائج: {$result['executed']} نجح، {$result['failed']} فشل");
            } else {
                Log::error("❌ فشل تنفيذ الأمر #{$this->orderId}: {$result['message']}");
            }

        } catch (\Exception $e) {
            $duration = round(microtime(true) - $startTime, 2);
            Log::error("❌ خطأ في تنفيذ الأمر #{$this->orderId} بعد {$duration} ثانية: " . $e->getMessage());
            Log::error($e->getTraceAsString());

            throw $e; // إعادة رمي الخطأ ليسجله Queue
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("💥 فشل Job تنفيذ الأمر #{$this->orderId}: " . $exception->getMessage());

        // يمكنك إضافة إشعار للمستخدم هنا
    }
}
