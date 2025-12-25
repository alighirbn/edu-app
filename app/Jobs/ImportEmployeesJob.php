<?php

namespace App\Jobs;

use App\Models\HR\EmployeeImportLog;
use App\Services\Import\EmployeeImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImportEmployeesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * وقت الانتظار الأقصى للمهمة (بالثواني)
     */
    public int $timeout = 3600; // ساعة واحدة

    /**
     * عدد المحاولات
     */
    public int $tries = 3;

    protected string $filePath;
    protected string $strategy;
    protected ?int $userId;
    protected int $importLogId;

    /**
     * إنشاء مهمة جديدة
     */
    public function __construct(string $filePath, string $strategy, ?int $userId, int $importLogId)
    {
        $this->filePath = $filePath;
        $this->strategy = $strategy;
        $this->userId = $userId;
        $this->importLogId = $importLogId;
    }

    /**
     * تنفيذ المهمة
     */
    public function handle(EmployeeImportService $importService): void
    {
        // إزالة حد وقت التنفيذ لمعالجة ملفات كبيرة
        set_time_limit(0);

        // زيادة حد الذاكرة المسموح به
        ini_set('memory_limit', '512M');

        try {
            // تحديث حالة السجل إلى "قيد المعالجة"
            $importLog = EmployeeImportLog::find($this->importLogId);
            if ($importLog) {
                $importLog->markAsStarted();
            }

            // قراءة ملف Excel
            $data = $importService->readExcelFile($this->filePath);

            if (empty($data)) {
                $importLog->markAsFailed('الملف فارغ أو لا يحتوي على بيانات');
                return;
            }

            // تحديث عدد الصفوف
            $importLog->update(['total_rows' => count($data)]);

            // معالجة البيانات
            $importService->processData($data, $importLog, $this->strategy);

            // إنهاء العملية
            $importLog->markAsCompleted();

            // حذف الملف بعد المعالجة
            $this->deleteImportFile();
        } catch (\Exception $e) {
            Log::error('خطأ في مهمة استيراد الموظفين', [
                'import_log_id' => $this->importLogId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $importLog = EmployeeImportLog::find($this->importLogId);
            if ($importLog) {
                $importLog->markAsFailed($e->getMessage());
            }

            throw $e;
        }
    }

    /**
     * معالجة فشل المهمة
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('فشلت مهمة استيراد الموظفين نهائياً', [
            'import_log_id' => $this->importLogId,
            'error' => $exception->getMessage(),
        ]);

        $importLog = EmployeeImportLog::find($this->importLogId);
        if ($importLog) {
            $importLog->markAsFailed('فشل الاستيراد بعد عدة محاولات: ' . $exception->getMessage());
        }

        // حذف الملف حتى في حالة الفشل
        $this->deleteImportFile();
    }

    /**
     * حذف ملف الاستيراد
     */
    protected function deleteImportFile(): void
    {
        try {
            if (file_exists($this->filePath)) {
                // تحويل المسار الكامل إلى مسار نسبي لـ Storage
                $relativePath = str_replace(storage_path('app/'), '', $this->filePath);
                Storage::delete($relativePath);
            }
        } catch (\Exception $e) {
            Log::warning('فشل حذف ملف الاستيراد', [
                'file_path' => $this->filePath,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
