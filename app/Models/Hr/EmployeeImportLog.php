<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class EmployeeImportLog extends Model
{
    protected $fillable = [
        'batch_id',
        'file_name',
        'file_path',
        'strategy',
        'total_rows',
        'new_employees',
        'updated_employees',
        'skipped_rows',
        'failed_rows',
        'errors',
        'status',
        'started_at',
        'completed_at',
        'user_id',
        'notes',
    ];

    protected $casts = [
        'errors' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Boot function to generate batch_id
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->batch_id)) {
                $model->batch_id = (string) Str::uuid();
            }
        });
    }

    /**
     * علاقة مع مصادر الاستيراد
     */
    public function sources(): HasMany
    {
        return $this->hasMany(EmployeeImportSource::class, 'import_log_id');
    }

    /**
     * علاقة مع المستخدم
     */
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /**
     * الحصول على نسبة الإنجاز
     */
    public function getProgressPercentageAttribute(): int
    {
        if ($this->total_rows == 0) {
            return 0;
        }

        $processed = $this->new_employees + $this->updated_employees + $this->skipped_rows + $this->failed_rows;
        return (int) (($processed / $this->total_rows) * 100);
    }

    /**
     * الحصول على نسبة النجاح
     */
    public function getSuccessRateAttribute(): float
    {
        if ($this->total_rows == 0) {
            return 0;
        }

        $successful = $this->new_employees + $this->updated_employees;
        return round(($successful / $this->total_rows) * 100, 2);
    }

    /**
     * الحصول على مدة العملية
     */
    public function getDurationAttribute(): ?string
    {
        if (!$this->started_at || !$this->completed_at) {
            return null;
        }

        $diff = $this->started_at->diff($this->completed_at);

        if ($diff->h > 0) {
            return sprintf('%d ساعة و %d دقيقة', $diff->h, $diff->i);
        } elseif ($diff->i > 0) {
            return sprintf('%d دقيقة و %d ثانية', $diff->i, $diff->s);
        } else {
            return sprintf('%d ثانية', $diff->s);
        }
    }

    /**
     * تحديث الإحصائيات
     */
    public function incrementStats(string $type)
    {
        switch ($type) {
            case 'new':
                $this->increment('new_employees');
                break;
            case 'updated':
                $this->increment('updated_employees');
                break;
            case 'skipped':
                $this->increment('skipped_rows');
                break;
            case 'failed':
                $this->increment('failed_rows');
                break;
        }
    }

    /**
     * إضافة خطأ للسجل
     */
    public function addError(int $rowNumber, string $error, array $rowData = [])
    {
        $errors = $this->errors ?? [];
        $errors[] = [
            'row' => $rowNumber,
            'error' => $error,
            'data' => $rowData,
            'timestamp' => now()->toDateTimeString(),
        ];
        $this->update(['errors' => $errors]);
    }

    /**
     * بدء العملية
     */
    public function markAsStarted()
    {
        $this->update([
            'status' => 'processing',
            'started_at' => now(),
        ]);
    }

    /**
     * إنهاء العملية بنجاح
     */
    public function markAsCompleted()
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    /**
     * إنهاء العملية بفشل
     */
    public function markAsFailed(string $reason = null)
    {
        $this->update([
            'status' => 'failed',
            'completed_at' => now(),
            'notes' => $reason,
        ]);
    }
}
