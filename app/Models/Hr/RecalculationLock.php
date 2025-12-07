<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class RecalculationLock extends Model
{
    use HasFactory;

    protected $fillable = [
        'lock_key',
        'lock_type',
        'status',
        'total_jobs',
        'completed_jobs',
        'failed_jobs',
        'total_employees',
        'description',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'total_jobs' => 'integer',
        'completed_jobs' => 'integer',
        'failed_jobs' => 'integer',
        'total_employees' => 'integer',
    ];

    /**
     * التحقق من وجود عملية قيد التنفيذ
     */
    public static function hasActiveRecalculation(): bool
    {
        return self::where('status', 'processing')->exists();
    }

    /**
     * الحصول على العملية النشطة الحالية
     */
    public static function getActiveRecalculation()
    {
        return self::where('status', 'processing')
            ->orderBy('started_at', 'desc')
            ->first();
    }

    /**
     * حساب نسبة الإنجاز
     */
    public function getProgressPercentageAttribute(): float
    {
        if ($this->total_jobs == 0) {
            return 0;
        }

        return round(($this->completed_jobs / $this->total_jobs) * 100, 2);
    }

    /**
     * حساب الوقت المتبقي التقريبي
     */
    public function getEstimatedTimeRemainingAttribute(): ?string
    {
        if ($this->status !== 'processing' || $this->completed_jobs == 0) {
            return null;
        }

        $elapsed = $this->started_at->diffInSeconds(now());
        $avgTimePerJob = $elapsed / $this->completed_jobs;
        $remainingJobs = $this->total_jobs - $this->completed_jobs;
        $remainingSeconds = (int)($avgTimePerJob * $remainingJobs);

        if ($remainingSeconds < 60) {
            return $remainingSeconds . ' ثانية';
        } elseif ($remainingSeconds < 3600) {
            return round($remainingSeconds / 60) . ' دقيقة';
        } else {
            return round($remainingSeconds / 3600, 1) . ' ساعة';
        }
    }

    /**
     * تحديث تقدم العملية (محدّث - مع refresh)
     */
    public function incrementProgress(bool $failed = false): void
    {
        if ($failed) {
            $this->increment('failed_jobs');
        }

        $this->increment('completed_jobs');

        // ✅ إعادة تحميل البيانات من قاعدة البيانات للحصول على القيم المحدثة
        $this->refresh();

        // التحقق من الانتهاء
        if ($this->completed_jobs >= $this->total_jobs) {
            $this->markAsCompleted();
        }
    }

    /**
     * وضع علامة على العملية كمنتهية
     */
    public function markAsCompleted(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    /**
     * وضع علامة على العملية كفاشلة
     */
    public function markAsFailed(): void
    {
        $this->update([
            'status' => 'failed',
            'completed_at' => now(),
        ]);
    }

    /**
     * التحقق من حالة العملية
     */
    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    public function isQueued(): bool
    {
        return $this->status === 'queued';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * تنظيف السجلات القديمة (أكثر من 7 أيام)
     */
    public static function cleanOldLocks(): int
    {
        return self::where('status', '!=', 'processing')
            ->where('created_at', '<', now()->subDays(7))
            ->delete();
    }
}
