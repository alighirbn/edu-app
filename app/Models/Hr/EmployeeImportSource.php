<?php

namespace App\Models\HR;

use App\Models\Basic\Employee\Employee;
use Illuminate\Database\Eloquent\Model;

class EmployeeImportSource extends Model
{
    protected $fillable = [
        'employee_id',
        'import_log_id',
        'source_file',
        'row_number',
        'is_latest',
        'imported_at',
    ];

    protected $casts = [
        'is_latest' => 'boolean',
        'imported_at' => 'datetime',
    ];

    /**
     * Boot function
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->imported_at)) {
                $model->imported_at = now();
            }

            // عند إنشاء سجل جديد، نجعل السجلات القديمة غير أحدث
            if ($model->is_latest) {
                static::where('employee_id', $model->employee_id)
                    ->where('id', '!=', $model->id)
                    ->update(['is_latest' => false]);
            }
        });
    }

    /**
     * علاقة مع الموظف
     */
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * علاقة مع سجل الاستيراد
     */
    public function importLog()
    {
        return $this->belongsTo(EmployeeImportLog::class, 'import_log_id');
    }
}
